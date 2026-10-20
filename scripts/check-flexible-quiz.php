<?php
/**
 * Offline QA for free-form topics, partial response recovery, repeated questions,
 * JSON wrappers, optional hints and correct index normalization.
 * No Laravel bootstrap, Google API, Composer or MySQL is required.
 */
namespace App\Support;

class FakeFlexibleDB {
    public int $id = 0;
    public function beginTransaction(): bool { return true; }
    public function commit(): bool { return true; }
    public function rollBack(): bool { return true; }
    public function inTransaction(): bool { return true; }
    public function lastInsertId(): string { return (string)$this->id; }
}
class FakeFlexibleStmt {
    public function __construct(private array $records = []) {}
    public function fetchAll(int $mode = 0): array { return $this->records; }
}
$GLOBALS['db'] = new FakeFlexibleDB();
$GLOBALS['question_history'] = [];
$GLOBALS['http_calls'] = 0;
function db(): FakeFlexibleDB { return $GLOBALS['db']; }
function clip(mixed $value, int $limit = 255): string { return substr(trim((string)$value), 0, $limit); }
function envv(string $key, string $default = ''): string {
    return match ($key) {
        'GEMINI_API_KEY' => 'fake-test-key',
        'GEMINI_MODEL' => 'gemini-3.5-flash-lite',
        'APP_DEBUG' => 'true',
        default => $default,
    };
}
function fail(string $message, int $status = 400): never { throw new \RuntimeException($message, $status); }
function sql(string $query, array $params = []): FakeFlexibleStmt {
    if (str_starts_with($query, 'SELECT q.question')) return new FakeFlexibleStmt(array_reverse($GLOBALS['question_history']));
    if (str_starts_with($query, 'INSERT INTO quizzes')) { $GLOBALS['db']->id++; return new FakeFlexibleStmt(); }
    if (str_starts_with($query, 'INSERT INTO questions')) $GLOBALS['question_history'][] = $params[2];
    return new FakeFlexibleStmt();
}
function http_json(string $url, ?array $payload = null, array $headers = []): array {
    $call = ++$GLOBALS['http_calls'];
    $questions = [];
    // First attempt: one bad entry, three usable, plus repeat to prove recovery.
    if ($call === 1) {
        $questions[] = [
            'question' => 'Berapa hasil penjumlahan 15 dan 7?',
            'options' => ['22', '23', '21', '20'],
            'correctIndex' => 'A',
            'explanation' => '15 ditambah 7 sama dengan 22.',
            // No hint; should be repaired with a generic non-answer hint.
        ];
        $questions[] = [
            'question' => 'Berapa hasil pengurangan 30 oleh 8?',
            'options' => ['20', '21', '22', '23'],
            'correctIndex' => 2,
            'explanation' => '30 dikurangi 8 sama dengan 22.',
            'hint' => 'Hitung mundur sebanyak delapan langkah.',
        ];
        $questions[] = [
            'question' => 'Berapa hasil pembagian 24 oleh 6?',
            'options' => ['2', '3', '4', '5'],
            'correctIndex' => '2',
            'explanation' => '24 dibagi 6 adalah 4.',
            'hint' => 'Enam dikalikan berapa agar menjadi 24?',
        ];
        $questions[] = ['question' => 'Salah format', 'options' => [], 'correctIndex' => 0, 'explanation' => 'Ini salah'];
        $questions[] = $questions[0];
    } else {
        // Every later batch contains one past duplicate and 4 novel valid items.
        $questions[] = [
            'question' => 'Berapa hasil penjumlahan 15 dan 7?',
            'options' => ['22', '23', '21', '20'],
            'correctIndex' => 0,
            'explanation' => '15 ditambah 7 sama dengan 22.',
        ];
        for ($i = 1; $i <= 4; $i++) {
            $a = $call * 20 + $i;
            $questions[] = [
                'question' => "Berapakah hasil penjumlahan {$a} dengan 2?",
                'options' => [(string)($a + 1), (string)($a + 2), (string)($a + 3), (string)($a + 4)],
                'correctIndex' => 'B',
                'explanation' => "Nilai {$a} ditambah 2 menghasilkan ".($a + 2).'.',
                'hint' => 'Gunakan penjumlahan biasa.',
            ];
        }
    }
    // Return wrapper to ensure structured responses are processed too.
    return ['candidates' => [['content' => ['parts' => [['text' => json_encode(['questions' => $questions], JSON_THROW_ON_ERROR)]]]]]];
}
require dirname(__DIR__).'/app/Support/Quiz.php';

function check(bool $condition, string $name): void {
    if (!$condition) { fwrite(STDERR, "FAIL: {$name}\n"); exit(1); }
    echo "PASS: {$name}\n";
}

$reason = null;
$tf = quiz_clean_item([
    'question' => 'Apakah 2 + 2 sama dengan 5?',
    'options' => ['Salah', 'Benar'],
    'correctIndex' => 0,
    'explanation' => 'Hasil 2 + 2 adalah 4.',
], 'Benar / Salah', $reason);
check($tf !== null && $tf['options'] === ['Benar','Salah'] && $tf['correctIndex'] === 1, 'Benar/Salah correctly remaps reversed options');
$noKey = quiz_clean_item([
    'question' => 'Berapakah hasil dua ditambah tiga?',
    'options' => ['5', '6', '7', '8'],
    'explanation' => 'Hasil penjumlahannya adalah lima.',
], 'Pilihan Ganda', $reason);
check($noKey === null && $reason === 'missing_or_invalid_correct_index', 'No invented correct answers');
$one = quiz_generate(1, 'matematika tingkat SD', 'MUDAH', 'Pilihan Ganda', 5);
check(count($one['questions']) === 5 && $GLOBALS['http_calls'] === 2, 'Free-form topic recovers after malformed/duplicate questions');
check(count(array_unique(normalize_question_list(array_column($one['questions'], 'question')))) === 5, 'First quiz contains five distinct questions');
check($one['questions'][0]['correctIndex'] === 0 && $one['questions'][0]['hint'] !== '', 'String answer label and missing hint normalized');
$two = quiz_generate(1, 'matematika tingkat SD', 'MUDAH', 'Pilihan Ganda', 5);
check(count($two['questions']) === 5, 'Regenerate creates complete set');
check(count(array_unique(normalize_question_list($GLOBALS['question_history']))) === 10, 'Regenerate avoids previously saved questions');
check($GLOBALS['db']->id === 2, 'Two complete quizzes saved; no partial quiz');
echo "PASS: flexible-topic generation suite complete (mock API/DB only).\n";
