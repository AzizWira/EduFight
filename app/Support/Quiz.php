<?php
declare(strict_types=1);

namespace App\Support;

use PDO;
use RuntimeException;
use Throwable;
use Illuminate\Support\Facades\Log;

/** The same normalization applies to stored and newly generated questions. */
function normalized_question(string $text): string {
    $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?: $text);
}
function quiz_length(string $text): int {
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}
function normalize_question_list(array $questions): array {
    return array_map(static fn($question): string => normalized_question((string)$question), $questions);
}

/**
 * Decode the text from a Gemini generateContent result. A single invalid question
 * must not invalidate unrelated valid questions in the same response.
 */
function quiz_extract_items(array $response): array {
    $parts = $response['candidates'][0]['content']['parts'] ?? [];
    $raw = '';
    foreach ($parts as $part) $raw .= is_array($part) ? (string)($part['text'] ?? '') : '';
    $raw = trim($raw);
    if ($raw === '') {
        $reason = (string)($response['candidates'][0]['finishReason'] ?? 'empty_response');
        throw new RuntimeException('Respons Gemini kosong ('.$reason.').');
    }
    // Markdown code fences occasionally appear despite requesting JSON mode.
    if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $raw, $matches)) $raw = trim($matches[1]);
    try {
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (\JsonException $e) {
        throw new RuntimeException('Format JSON respons Gemini tidak dapat dibaca.', 0, $e);
    }
    if (is_array($decoded) && !array_is_list($decoded)) {
        foreach (['questions', 'items', 'quiz'] as $field) {
            if (isset($decoded[$field]) && is_array($decoded[$field])) {
                $decoded = $decoded[$field];
                break;
            }
        }
    }
    if (is_array($decoded) && isset($decoded['question'])) $decoded = [$decoded];
    if (!is_array($decoded) || !array_is_list($decoded)) {
        throw new RuntimeException('Gemini tidak mengirim daftar pertanyaan JSON.');
    }
    return $decoded;
}

/**
 * Normalize minor JSON formatting differences without guessing an answer.
 * Returns null when the question cannot be trusted for gameplay/scoring.
 */
function quiz_clean_item(mixed $item, string $type, ?string &$reason = null): ?array {
    $reason = null;
    if (!is_array($item)) { $reason = 'item_not_object'; return null; }
    if (!is_string($item['question'] ?? null) || !is_string($item['explanation'] ?? null)) {
        $reason = 'missing_question_or_explanation'; return null;
    }
    $question = clip($item['question'], 1200);
    $explanation = clip($item['explanation'], 2000);
    $hint = is_string($item['hint'] ?? null) ? clip($item['hint'], 800) : '';
    if (quiz_length($question) < 7 || quiz_length($explanation) < 5) {
        $reason = 'missing_question_or_explanation'; return null;
    }
    if ($hint === '') $hint = 'Coba perhatikan informasi penting dalam soal.';
    $expected = $type === 'Benar / Salah' ? 2 : 4;
    $options = $item['options'] ?? null;
    if (!is_array($options) || !array_is_list($options) || count($options) !== $expected) {
        $reason = 'option_count'; return null;
    }
    foreach ($options as $option) {
        if (!is_string($option) && !is_numeric($option)) { $reason = 'invalid_option'; return null; }
    }
    $options = array_map(static fn($option): string => clip((string)$option, 500), $options);
    $normalized = normalize_question_list($options);
    if (in_array('', $normalized, true) || count(array_unique($normalized)) !== $expected) {
        $reason = 'duplicate_or_empty_options'; return null;
    }

    // Prefer explicit zero-based correctIndex. Accept "0" / "B" from models,
    // or an unambiguous answer text; never invent a missing correct answer.
    $rawIndex = $item['correctIndex'] ?? null;
    $index = null;
    if (is_int($rawIndex)) $index = $rawIndex;
    elseif (is_string($rawIndex)) {
        $value = trim($rawIndex);
        if (preg_match('/^[0-9]$/', $value)) $index = (int)$value;
        elseif (preg_match('/^[A-D]$/i', $value)) $index = ord(strtoupper($value)) - 65;
    }
    if ($index === null) {
        $answer = $item['correctAnswer'] ?? $item['answer'] ?? null;
        if (is_string($answer)) {
            $answer = trim($answer);
            if (preg_match('/^[A-D]$/i', $answer)) $index = ord(strtoupper($answer)) - 65;
            else {
                $matches = array_keys(array_filter($normalized, static fn($opt): bool => $opt === normalized_question($answer)));
                if (count($matches) === 1) $index = (int)$matches[0];
            }
        }
    }
    if (!is_int($index) || $index < 0 || $index >= $expected) {
        $reason = 'missing_or_invalid_correct_index'; return null;
    }

    if ($expected === 2) {
        // Permit the model to reverse the order or use True/False, but preserve
        // the actual correct index when canonicalising [Benar, Salah].
        $mapping = ['benar' => 'Benar', 'salah' => 'Salah', 'true' => 'Benar', 'false' => 'Salah'];
        $mapped = array_map(static fn($value) => $mapping[$value] ?? null, $normalized);
        if (count(array_unique($mapped)) !== 2 || in_array(null, $mapped, true)) {
            $reason = 'invalid_true_false_options'; return null;
        }
        $correctLabel = $mapped[$index];
        $options = ['Benar', 'Salah'];
        $index = $correctLabel === 'Benar' ? 0 : 1;
    }
    return compact('question', 'options') + ['correctIndex' => $index, 'explanation' => $explanation, 'hint' => $hint];
}

function quiz_generate(int $uid, string $topic, string $difficulty, string $type, int $count): array {
    $topic = clip($topic, 160);
    if (quiz_length($topic) < 3) fail('Topik minimal 3 karakter.', 422);
    if (!in_array($difficulty, ['MUDAH','SEDANG','SULIT'], true)) fail('Tingkat kesulitan tidak valid.', 422);
    if (!in_array($type, ['Pilihan Ganda','Benar / Salah'], true)) fail('Tipe soal tidak valid.', 422);
    if (!in_array($count, [5,10,15,20], true)) fail('Jumlah soal tidak valid.', 422);
    $key = envv('GEMINI_API_KEY');
    if ($key === '') fail('Gemini API belum dikonfigurasi oleh pengelola.', 503);
    $model = envv('GEMINI_MODEL', 'gemini-3.5-flash-lite');
    if (!preg_match('/^[a-zA-Z0-9._-]+$/', $model)) fail('Nama model Gemini tidak valid.', 503);

    $previous = sql('SELECT q.question FROM questions q JOIN quizzes s ON s.id=q.quiz_id WHERE s.owner_user_id=? AND s.topic=? ORDER BY q.id DESC LIMIT 70', [$uid, $topic])->fetchAll(PDO::FETCH_COLUMN);
    $prior = array_fill_keys(normalize_question_list($previous), true);
    $seen = []; $valid = []; $last = ''; $rejected = [];
    $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent';
    $maxAttempts = min(9, max(4, (int)ceil($count / 5) * 2 + 1));

    for ($attempt = 0; $attempt < $maxAttempts && count($valid) < $count; $attempt++) {
        $needed = $count - count($valid);
        // Small batches prevent response truncation on shared hosting and make
        // partial salvage/replenishment possible, including for 20-question quizzes.
        $ask = min(5, $needed);
        $exclude = array_slice(array_merge($previous, array_column($valid, 'question')), -45);
        $excludeText = implode("\n", array_map(static fn($q): string => '- '.clip($q, 220), $exclude));
        $prompt = "Buat {$ask} soal pelajaran yang BENAR dan relevan dalam Bahasa Indonesia.\n".
            "TOPIK: {$topic}\nKESULITAN: {$difficulty}\nTIPE: {$type}\n".
            "Topik bebas: pahami topik umum maupun spesifik (contoh: matematika tingkat SD) secara alami. ".
            "Bila tingkat sekolah disebutkan, sesuaikan usia, kosa kata, dan materi kurikulumnya. ".
            "Untuk matematika, gunakan soal dengan angka, operasi, dan jawaban yang dapat diperiksa.\n".
            "Jawab hanya array JSON berisi {$ask} object. Setiap object WAJIB memiliki: ".
            '"question" (string), "options" (array '.($type === 'Benar / Salah' ? '2' : '4').' string), '.
            '"correctIndex" (INTEGER 0-based, 0 untuk opsi pertama), "explanation" (kalimat alasan jawaban benar), '.
            '"hint" (petunjuk pendek tanpa membocorkan jawaban). '.
            "Satu soal hanya punya satu jawaban benar. Opsi tidak boleh duplikat; urutkan jawaban benar bervariasi. ".
            ($type === 'Benar / Salah' ? "Gunakan options persis [\"Benar\",\"Salah\"], pertanyaan berupa pernyataan yang bisa dinilai benar atau salah. " : '').
            "Hindari soal yang sama atau hanya beda tanda baca/urutan kata.\n".
            "JANGAN ULANGI PERTANYAAN BERIKUT:\n{$excludeText}\n".
            'VARIASI: '.bin2hex(random_bytes(8));
        $generationConfig = ['responseMimeType' => 'application/json', 'maxOutputTokens' => 8192];
        if (!preg_match('/^gemini-[34](?:[.-]|$)/', $model)) $generationConfig['temperature'] = 0.9;
        try {
            $response = http_json($endpoint, [
                'systemInstruction' => ['parts' => [['text' => 'Anda penyusun kuis edukasi; hasil harus faktual, dapat dinilai, dan berupa JSON tanpa markdown.']]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                'generationConfig' => $generationConfig,
            ], ['Content-Type: application/json', 'x-goog-api-key: '.$key]);
            $items = quiz_extract_items($response);
            $added = 0;
            foreach ($items as $item) {
                $reason = null;
                $q = quiz_clean_item($item, $type, $reason);
                if (!$q) { $rejected[$reason ?? 'invalid'] = ($rejected[$reason ?? 'invalid'] ?? 0) + 1; continue; }
                $norm = normalized_question($q['question']);
                if (isset($prior[$norm]) || isset($seen[$norm])) {
                    $rejected['duplicate'] = ($rejected['duplicate'] ?? 0) + 1;
                    continue;
                }
                $seen[$norm] = true;
                $valid[] = $q;
                $added++;
                if (count($valid) === $count) break;
            }
            if (!$added) $last = 'Gemini mengembalikan soal yang tidak valid atau berulang.';
        } catch (Throwable $e) {
            $last = $e->getMessage();
            Log::warning('EduFight Gemini batch gagal', [
                'attempt' => $attempt + 1, 'model' => $model, 'received_valid' => count($valid),
                'error' => $last,
            ]);
            if (str_starts_with($last, 'Gemini API:')) break;
        }
    }

    if (count($valid) < $count) {
        Log::warning('EduFight Gemini soal tidak lengkap', [
            'model' => $model, 'topic_length' => quiz_length($topic),
            'requested' => $count, 'valid' => count($valid), 'rejection_counts' => $rejected,
        ]);
        if (str_starts_with($last, 'Gemini API:')) fail($last, 502);
        $message = "Gemini baru menghasilkan ".count($valid)." dari {$count} soal yang lolos validasi. " .
            'Silakan coba lagi. Hasil yang belum lengkap tidak disimpan.';
        if (envv('APP_DEBUG') === 'true' && $last !== '') $message .= ' Detail: '.$last;
        fail($message, 502);
    }

    // Persist only complete, validated quizzes: a half-finished game is never offered to players.
    db()->beginTransaction();
    try {
        sql('INSERT INTO quizzes (owner_user_id,topic,difficulty,question_type) VALUES (?,?,?,?)', [$uid,$topic,$difficulty,$type]);
        $quizId = (int)db()->lastInsertId();
        foreach ($valid as $i => $q) {
            sql('INSERT INTO questions (quiz_id,seq,question,options_json,correct_index,explanation,hint) VALUES (?,?,?,?,?,?,?)', [
                $quizId, $i + 1, $q['question'], json_encode($q['options'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                $q['correctIndex'], $q['explanation'], $q['hint'],
            ]);
        }
        db()->commit();
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        throw $e;
    }
    return ['quizId' => $quizId, 'topic' => $topic, 'questions' => $valid];
}
