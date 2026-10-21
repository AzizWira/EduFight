<?php
declare(strict_types=1);
namespace App\Support;
use PDO;
use Throwable;
use RuntimeException;



function member_row(int $roomId, int $userId): array {
    $member = sql('SELECT * FROM room_players WHERE room_id = ? AND user_id = ?', [$roomId, $userId])->fetch();
    if (!$member) fail('Kamu tidak tergabung di room ini.', 403);
    return $member;
}
function room_row(int $roomId): array {
    $room = sql('SELECT * FROM rooms WHERE id = ?', [$roomId])->fetch();
    if (!$room) fail('Room tidak ditemukan.', 404);
    return $room;
}
function room_by_code(string $code): ?array {
    return sql('SELECT * FROM rooms WHERE code = ?', [$code])->fetch() ?: null;
}
function game_question(int $roomId, int $sequence): ?array {
    return sql('SELECT q.* FROM rooms r JOIN questions q ON q.quiz_id = r.quiz_id WHERE r.id = ? AND q.seq = ?', [$roomId, $sequence + 1])->fetch() ?: null;
}
function room_create(int $uid, int $quizId): array {
    $quiz = sql('SELECT id FROM quizzes WHERE id = ? AND owner_user_id = ?', [$quizId, $uid])->fetch();
    if (!$quiz) fail('Pilih kuis yang sudah dibuat terlebih dahulu.', 422);
    $roomCode = '';
    for ($attempt = 0; $attempt < 8; $attempt++) {
        $candidate = '';
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($i = 0; $i < 6; $i++) $candidate .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        if (!room_by_code($candidate)) { $roomCode = $candidate; break; }
    }
    if (!$roomCode) fail('Kode room tidak tersedia, silakan ulangi.', 503);
    db()->beginTransaction();
    try {
        sql('INSERT INTO rooms (code,host_user_id,quiz_id) VALUES (?,?,?)', [$roomCode, $uid, $quizId]);
        $id = (int) db()->lastInsertId();
        sql('INSERT INTO room_players (room_id,user_id) VALUES (?,?)', [$id, $uid]);
        db()->commit();
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
    return ['id' => $id, 'code' => $roomCode];
}
function room_join(int $uid, string $code): array {
    $code = strtoupper(clip($code, 6));
    if (!preg_match('/^[A-Z0-9]{6}$/', $code)) fail('Masukkan kode room 6 karakter.', 422);
    db()->beginTransaction();
    try {
        $stmt = sql('SELECT * FROM rooms WHERE code = ? FOR UPDATE', [$code]);
        $room = $stmt->fetch();
        if (!$room) { db()->rollBack(); fail('Kode room tidak ditemukan.', 404); }
        $id = (int) $room['id'];
        $existing = sql('SELECT id FROM room_players WHERE room_id=? AND user_id=?', [$id, $uid])->fetch();
        if (!$existing) {
            if ($room['status'] !== 'lobby') { db()->rollBack(); fail('Permainan sudah dimulai. Hanya peserta sebelumnya yang dapat masuk kembali.', 409); }
            $count = (int) sql('SELECT COUNT(*) FROM room_players WHERE room_id=?', [$id])->fetchColumn();
            if ($count >= 20) { db()->rollBack(); fail('Room penuh (maksimal 20 pemain).', 409); }
            sql('INSERT INTO room_players (room_id,user_id) VALUES (?,?)', [$id, $uid]);
        }
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    pusher_event($id);
    return ['id' => $id, 'code' => $code];
}
/** Only an existing room member may recover a game. */
function room_resume(int $uid, int $preferredRoomId = 0): ?array {
    $preferred = null;
    if ($preferredRoomId > 0) {
        $preferred = sql('SELECT r.id, r.status FROM rooms r JOIN room_players rp ON rp.room_id=r.id WHERE r.id=? AND rp.user_id=? LIMIT 1', [$preferredRoomId, $uid])->fetch() ?: null;
        if ($preferred && in_array($preferred['status'], ['lobby', 'playing'], true)) {
            return ['id' => (int) $preferred['id'], 'status' => $preferred['status']];
        }
    }
    // Fallback also works if a player refreshes on another device/browser.
    $active = sql("SELECT r.id, r.status FROM rooms r JOIN room_players rp ON rp.room_id=r.id WHERE rp.user_id=? AND r.status IN ('playing','lobby') ORDER BY CASE WHEN r.status='playing' THEN 0 ELSE 1 END, r.id DESC LIMIT 1", [$uid])->fetch();
    if ($active) return ['id' => (int) $active['id'], 'status' => $active['status']];
    // Refresh during a transition to final results should still recover the result.
    return $preferred ? ['id' => (int) $preferred['id'], 'status' => $preferred['status']] : null;
}

function room_start(int $uid, int $roomId): void {
    db()->beginTransaction();
    try {
        $room = sql('SELECT * FROM rooms WHERE id=? FOR UPDATE', [$roomId])->fetch();
        if (!$room || (int)$room['host_user_id'] !== $uid) { db()->rollBack(); fail('Hanya host yang dapat memulai permainan.', 403); }
        if ($room['status'] !== 'lobby') { db()->rollBack(); fail('Permainan sudah dimulai.', 409); }
        sql("UPDATE rooms SET status='playing', current_question=0, question_started_at=UTC_TIMESTAMP(), question_deadline=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 SECOND) WHERE id=?", [$roomId]);
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    pusher_event($roomId);
}
function finish_room_locked(int $roomId): void {
    $members = sql('SELECT rp.*, u.xp, u.total_quizzes FROM room_players rp JOIN users u ON u.id=rp.user_id WHERE rp.room_id=? ORDER BY rp.score DESC, rp.correct_count DESC, rp.id ASC', [$roomId])->fetchAll();
    if (!$members) return;
    $topScore = (int)$members[0]['score'];
    $questionCount = (int) sql('SELECT COUNT(*) FROM rooms r JOIN questions q ON q.quiz_id=r.quiz_id WHERE r.id=?', [$roomId])->fetchColumn();
    foreach ($members as $player) {
        if ((int)$player['xp_awarded'] > 0) continue;
        $uid = (int)$player['user_id'];
        $score = (int)$player['score'];
        $correct = (int)$player['correct_count'];
        $wrong = (int)$player['wrong_count'];
        $win = $score === $topScore && $score > 0;
        $earned = max(20, intdiv($score, 5)) + ($win ? 100 : 0);
        $rows = sql('SELECT a.correct, a.time_ms FROM answers a JOIN questions q ON q.id=a.question_id WHERE a.room_id=? AND a.user_id=? ORDER BY q.seq', [$roomId, $uid])->fetchAll();
        $streak = 0; $speed = false;
        foreach ($rows as $a) {
            $streak = (int)$a['correct'] && (int)$a['time_ms'] < 3000 ? $streak + 1 : 0;
            if ($streak >= 3) $speed = true;
        }
        $eligible = [];
        if ($score >= 500) $eligible[] = 'master';
        if ($speed) $eligible[] = 'speed';
        if ($questionCount >= 5 && $correct === $questionCount && $wrong === 0) $eligible[] = 'perfect';
        if ($win && (int)$player['lives'] === 1) $eligible[] = 'comeback';
        foreach ($eligible as $badgeId) {
            $badge = sql('SELECT xp_reward FROM badges WHERE id=?', [$badgeId])->fetch();
            $already = sql('SELECT 1 FROM user_badges WHERE user_id=? AND badge_id=?', [$uid, $badgeId])->fetchColumn();
            if (!$badge || $already) continue;
            sql('INSERT INTO user_badges (user_id,badge_id,room_id) VALUES (?,?,?)', [$uid, $badgeId, $roomId]);
            $earned += (int)$badge['xp_reward'];
        }
        if ((int)$player['xp'] + $earned >= 5000) {
            $hero = sql('SELECT xp_reward FROM badges WHERE id=?', ['hero'])->fetch();
            $hasHero = sql('SELECT 1 FROM user_badges WHERE user_id=? AND badge_id=?', [$uid,'hero'])->fetchColumn();
            if ($hero && !$hasHero) {
                sql('INSERT INTO user_badges (user_id,badge_id,room_id) VALUES (?,?,?)', [$uid,'hero',$roomId]);
                $earned += (int)$hero['xp_reward'];
            }
        }
        sql('UPDATE room_players SET xp_awarded=? WHERE room_id=? AND user_id=?', [$earned, $roomId, $uid]);
        sql('UPDATE users SET xp=xp+?, total_quizzes=total_quizzes+1, wins=wins+?, correct_answers=correct_answers+?, total_answers=total_answers+? WHERE id=?', [$earned, $win ? 1 : 0, $correct, $questionCount, $uid]);
    }
    sql("UPDATE rooms SET status='finished', ended_at=UTC_TIMESTAMP(), question_deadline=NULL WHERE id=?", [$roomId]);
}
function auto_advance_room(int $roomId): void {
    // Every connected user can advance an expired round; row lock prevents duplicate transitions.
    $changed = false;
    db()->beginTransaction();
    try {
        $room = sql('SELECT * FROM rooms WHERE id=? FOR UPDATE', [$roomId])->fetch();
        if ($room && $room['status'] === 'playing' && $room['question_deadline'] !== null && strtotime($room['question_deadline'] . ' UTC') <= time()) {
            // Missing answers count as timeouts, and each costs one life.
            // Executed under a room row lock so repeated polling cannot double-count.
            $expiring = game_question($roomId, (int)$room['current_question']);
            if ($expiring) {
                $missed = sql('SELECT rp.user_id FROM room_players rp LEFT JOIN answers a ON a.room_id=rp.room_id AND a.user_id=rp.user_id AND a.question_id=? WHERE rp.room_id=? AND rp.lives>0 AND a.id IS NULL', [(int)$expiring['id'], $roomId])->fetchAll();
                $timeMs = max(15000, (int)((strtotime($room['question_deadline'].' UTC')-strtotime($room['question_started_at'].' UTC'))*1000));
                foreach ($missed as $player) {
                    sql('INSERT INTO answers (room_id,user_id,question_id,selected_index,correct,time_ms,points) VALUES (?,?,?,NULL,0,?,0)', [$roomId,(int)$player['user_id'],(int)$expiring['id'],$timeMs]);
                    sql('UPDATE room_players SET lives=GREATEST(lives-1,0),wrong_count=wrong_count+1 WHERE room_id=? AND user_id=?', [$roomId,(int)$player['user_id']]);
                }
            }
            $total = (int)sql('SELECT COUNT(*) FROM questions WHERE quiz_id=?', [(int)$room['quiz_id']])->fetchColumn();
            $next = (int)$room['current_question'] + 1;
            if ($next >= $total) finish_room_locked($roomId);
            else sql('UPDATE rooms SET current_question=?, question_started_at=UTC_TIMESTAMP(), question_deadline=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 SECOND) WHERE id=?', [$next, $roomId]);
            $changed = true;
        }
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    if ($changed) pusher_event($roomId);
}
function room_state(int $uid, int $roomId): array {
    member_row($roomId, $uid);
    auto_advance_room($roomId);
    $room = sql('SELECT r.*,q.topic,q.difficulty,q.question_type FROM rooms r JOIN quizzes q ON q.id=r.quiz_id WHERE r.id=?', [$roomId])->fetch();
    if (!$room) fail('Room tidak ditemukan.', 404);
    $players = sql('SELECT rp.user_id, u.name, u.avatar, u.xp, rp.score, rp.lives, rp.correct_count, rp.wrong_count, rp.xp_awarded FROM room_players rp JOIN users u ON u.id=rp.user_id WHERE rp.room_id=? ORDER BY rp.score DESC, rp.correct_count DESC, rp.joined_at ASC', [$roomId])->fetchAll();
    $players = array_map(static fn($p) => [
        'id'=>(int)$p['user_id'], 'name'=>$p['name'], 'avatar'=>$p['avatar'], 'level'=>1+intdiv((int)$p['xp'],500),
        'score'=>(int)$p['score'], 'lives'=>(int)$p['lives'], 'correct'=>(int)$p['correct_count'],
        'wrong'=>(int)$p['wrong_count'], 'xpAwarded'=>(int)$p['xp_awarded'], 'isHost'=>(int)$p['user_id']===(int)$room['host_user_id']
    ], $players);
    $total = (int)sql('SELECT COUNT(*) FROM questions WHERE quiz_id=?', [$room['quiz_id']])->fetchColumn();
    $question = null; $answer = null; $questionDbId = null; $questionHint = null;
    if ($room['status'] === 'playing') {
        $q = game_question($roomId, (int)$room['current_question']);
        if ($q) {
            $questionDbId = (int) $q['id'];
            $questionHint = $q['hint'];
            $question = ['id'=>(int)$q['id'], 'question'=>$q['question'], 'options'=>json_decode($q['options_json'],true), 'index'=>(int)$room['current_question'], 'total'=>$total];
            $a = sql('SELECT * FROM answers WHERE room_id=? AND user_id=? AND question_id=?', [$roomId,$uid,$q['id']])->fetch();
            if ($a) $answer = ['selectedIndex'=>$a['selected_index'] === null ? null : (int)$a['selected_index'], 'correct'=>(bool)$a['correct'], 'points'=>(int)$a['points'], 'explanation'=>$q['explanation'], 'correctIndex'=>(int)$q['correct_index']];
        }
    }
    $me = sql('SELECT used_5050,used_hint,used_time,hint_question_id,fifty_question_id,fifty_hidden_options FROM room_players WHERE room_id=? AND user_id=?', [$roomId,$uid])->fetch();
    $resumeHint = $questionDbId && (int) ($me['hint_question_id'] ?? 0) === $questionDbId ? $questionHint : null;
    $resumeHidden = $questionDbId && (int) ($me['fifty_question_id'] ?? 0) === $questionDbId
        ? (json_decode((string) ($me['fifty_hidden_options'] ?? '[]'), true) ?: []) : [];
    $badges = sql('SELECT b.*,ub.awarded_at,ub.room_id FROM badges b LEFT JOIN user_badges ub ON ub.badge_id=b.id AND ub.user_id=? ORDER BY b.id', [$uid])->fetchAll();
    $badges = array_map(static fn($b)=>['id'=>$b['id'],'name'=>$b['name'],'description'=>$b['description'],'icon'=>$b['icon'],'unlocked'=>$b['awarded_at']!==null,'new'=>(int)($b['room_id']??0)===$roomId,'xpReward'=>(int)$b['xp_reward']],$badges);
    return ['id'=>(int)$room['id'], 'code'=>$room['code'], 'status'=>$room['status'], 'hostId'=>(int)$room['host_user_id'],
        'topic'=>$room['topic'], 'difficulty'=>$room['difficulty'], 'questionType'=>$room['question_type'], 'players'=>$players,
        'question'=>$question,'answer'=>$answer, 'currentQuestion'=>(int)$room['current_question'], 'total'=>$total,
        'deadline'=>$room['question_deadline'] ? gmdate('c', strtotime($room['question_deadline'].' UTC')) : null,
        'serverTime'=>gmdate('c'), 'usedPowerups'=>['5050'=>(bool)$me['used_5050'], 'hint'=>(bool)$me['used_hint'], 'time'=>(bool)$me['used_time']],
        'resumePowerups'=>['hint'=>$resumeHint, 'hiddenOptions'=>$resumeHidden],
        'badges'=>$badges];
}
function submit_answer(int $uid, int $roomId, int $questionId, int $option): array {
    db()->beginTransaction();
    try {
        $room = sql('SELECT * FROM rooms WHERE id=? FOR UPDATE', [$roomId])->fetch();
        if (!$room || $room['status'] !== 'playing') { db()->rollBack(); fail('Permainan tidak sedang berlangsung.', 409); }
        $member = member_row($roomId, $uid);
        if ((int)$member['lives'] <= 0) { db()->rollBack(); fail('Nyawa habis. Tunggu hasil akhir.', 409); }
        if (strtotime($room['question_deadline'] . ' UTC') <= time()) { db()->rollBack(); fail('Waktu untuk soal ini sudah habis.', 409); }
        $q = game_question($roomId, (int)$room['current_question']);
        if (!$q || (int)$q['id'] !== $questionId) { db()->rollBack(); fail('Soal telah berganti.', 409); }
        $existing = sql('SELECT id FROM answers WHERE room_id=? AND user_id=? AND question_id=?', [$roomId,$uid,$questionId])->fetch();
        if ($existing) { db()->rollBack(); fail('Jawaban sudah dikirim.', 409); }
        $options = json_decode($q['options_json'],true);
        if (!array_key_exists($option,$options)) { db()->rollBack(); fail('Pilihan jawaban tidak valid.', 422); }
        $start = strtotime($room['question_started_at'] . ' UTC');
        $spent = max(0,min(25000,(int)((microtime(true)-$start)*1000)));
        $correct = $option === (int)$q['correct_index'];
        $remaining = max(0, (int)ceil((strtotime($room['question_deadline'].' UTC')-microtime(true))));
        $points = $correct ? 100 + $remaining * 5 : 0;
        sql('INSERT INTO answers (room_id,user_id,question_id,selected_index,correct,time_ms,points) VALUES (?,?,?,?,?,?,?)', [$roomId,$uid,$questionId,$option,$correct?1:0,$spent,$points]);
        sql('UPDATE room_players SET score=score+?, correct_count=correct_count+?, wrong_count=wrong_count+?, lives=GREATEST(lives-?,0) WHERE room_id=? AND user_id=?', [$points,$correct?1:0,$correct?0:1,$correct?0:1,$roomId,$uid]);
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    pusher_event($roomId);
    return ['correct'=>$correct, 'points'=>$points, 'correctIndex'=>(int)$q['correct_index'], 'explanation'=>$q['explanation']];
}
function use_powerup(int $uid,int $roomId,string $type): array {
    if (!in_array($type,['5050','hint','time'],true)) fail('Power-up tidak dikenal.',422);
    db()->beginTransaction();
    try {
        $room = sql('SELECT * FROM rooms WHERE id=? FOR UPDATE', [$roomId])->fetch();
        $member = member_row($roomId,$uid);
        if (!$room || $room['status']!=='playing' || strtotime($room['question_deadline'].' UTC') <= time() || (int)$member['lives']===0) { db()->rollBack(); fail('Power-up tidak tersedia saat ini.',409); }
        $col = ['5050'=>'used_5050','hint'=>'used_hint','time'=>'used_time'][$type];
        if ((int)$member[$col]) { db()->rollBack(); fail('Power-up sudah digunakan.',409); }
        if ($type==='time' && (int)$room['host_user_id']!==$uid) { db()->rollBack(); fail('Tambahan waktu hanya dapat digunakan oleh host.',403); }
        $q = game_question($roomId,(int)$room['current_question']);
        if (!$q) { db()->rollBack(); fail('Soal tidak tersedia.',409); }
        $answered = sql('SELECT 1 FROM answers WHERE room_id=? AND user_id=? AND question_id=?',[$roomId,$uid,$q['id']])->fetchColumn();
        if ($answered) { db()->rollBack(); fail('Tidak dapat menggunakan power-up setelah menjawab.',409); }
        $out = [];
        if ($type === 'hint') {
            $out=['hint'=>$q['hint']];
            sql('UPDATE room_players SET used_hint=1,hint_question_id=? WHERE room_id=? AND user_id=?', [(int)$q['id'],$roomId,$uid]);
        } elseif ($type === '5050') {
            $opts = json_decode($q['options_json'],true);
            $wrong = array_values(array_filter(array_keys($opts),static fn($i)=>(int)$i!==(int)$q['correct_index']));
            shuffle($wrong);
            $hidden = array_slice($wrong,0,max(0,count($opts)-2));
            $out=['hiddenOptions'=>$hidden];
            sql('UPDATE room_players SET used_5050=1,fifty_question_id=?,fifty_hidden_options=? WHERE room_id=? AND user_id=?', [(int)$q['id'],json_encode($hidden),$roomId,$uid]);
        } else {
            sql('UPDATE room_players SET used_time=1 WHERE room_id=? AND user_id=?', [$roomId,$uid]);
        }
        if ($type === 'time') {
            sql('UPDATE rooms SET question_deadline=DATE_ADD(question_deadline, INTERVAL 10 SECOND) WHERE id=?',[$roomId]);
            $out=['addedSeconds'=>10];
        }
        db()->commit();
    } catch (Throwable $e) { if (db()->inTransaction()) db()->rollBack(); throw $e; }
    pusher_event($roomId);
    return $out;
}
function game_history(int $uid,int $roomId): array {
    member_row($roomId,$uid);
    $room=room_row($roomId);
    if ($room['status']!=='finished') fail('Detail hasil tersedia setelah permainan selesai.',409);
    $rows=sql('SELECT q.question,q.options_json,q.correct_index,q.explanation,a.selected_index,a.correct,a.time_ms,a.points FROM questions q JOIN rooms r ON r.quiz_id=q.quiz_id LEFT JOIN answers a ON a.question_id=q.id AND a.user_id=? AND a.room_id=r.id WHERE r.id=? ORDER BY q.seq',[$uid,$roomId])->fetchAll();
    return array_map(static function($r) {
        $opts=json_decode($r['options_json'],true);
        return ['question'=>$r['question'],'options'=>$opts,'correctChoice'=>$opts[(int)$r['correct_index']], 'userChoice'=>$r['selected_index']===null?'Tidak dijawab':($opts[(int)$r['selected_index']]??'Tidak dijawab'), 'correct'=>(bool)$r['correct'],'timeMs'=>(int)$r['time_ms'],'points'=>(int)$r['points'],'explanation'=>$r['explanation']];
    },$rows);
}
