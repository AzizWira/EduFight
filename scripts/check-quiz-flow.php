<?php
/**
 * Offline integration smoke test for quiz_generate's validation and DB-write paths.
 * Uses a fake database + simulated Gemini response. Never contacts Google or MySQL.
 */
namespace App\Support;

class FakeDb {
    public int $id = 0;
    public function beginTransaction(): bool { return true; }
    public function commit(): bool { return true; }
    public function rollBack(): bool { return true; }
    public function inTransaction(): bool { return true; }
    public function lastInsertId(): string { return (string) $this->id; }
}
class FakeStatement {
    public function __construct(private array $rows=[]) {}
    public function fetchAll(int $mode=0): array { return $this->rows; }
}
$GLOBALS['fake_db'] = new FakeDb();
$GLOBALS['fake_question_history'] = [];
$GLOBALS['fake_attempt'] = 0;
function db(): FakeDb { return $GLOBALS['fake_db']; }
function clip(mixed $v, int $limit=255): string { return substr(trim((string)$v), 0, $limit); }
function envv(string $key, string $fallback=''): string {
    return match ($key) {
        'GEMINI_API_KEY' => 'fake-key',
        'GEMINI_MODEL' => 'gemini-2.5-flash',
        'APP_DEBUG' => 'true',
        default => $fallback,
    };
}
function fail(string $message, int $status=400): never { throw new \RuntimeException($message, $status); }
function sql(string $query, array $params=[]): FakeStatement {
    if (str_starts_with($query, 'SELECT q.question')) return new FakeStatement(array_reverse($GLOBALS['fake_question_history']));
    if (str_starts_with($query, 'INSERT INTO quizzes')) { ++$GLOBALS['fake_db']->id; return new FakeStatement(); }
    if (str_starts_with($query, 'INSERT INTO questions')) $GLOBALS['fake_question_history'][] = $params[2];
    return new FakeStatement();
}
function http_json(string $url, ?array $payload=null, array $headers=[]): array {
    $GLOBALS['fake_attempt']++;
    $batch = $GLOBALS['fake_attempt'];
    $questions = [];
    for ($i=1;$i<=5;$i++) {
        $questions[] = [
            'question' => "Apa pengertian konsep penting nomor {$i} pada variasi batch {$batch}?",
            'options' => ['Konsep A', 'Konsep B', 'Konsep C', 'Konsep D'],
            'correctIndex' => 0,
            'explanation' => 'Penjelasan mengenai konsep A yang sesuai materi.',
            'hint' => 'Pelajari dasar konsep ini.',
        ];
    }
    return ['candidates' => [['content' => ['parts' => [['text' => json_encode($questions)]]]]]];
}
require dirname(__DIR__).'/app/Support/Quiz.php';
$one = quiz_generate(1, 'Aljabar Dasar', 'MUDAH', 'Pilihan Ganda', 5);
$two = quiz_generate(1, 'Aljabar Dasar', 'MUDAH', 'Pilihan Ganda', 5);
if (count($one['questions']) !== 5 || count($two['questions']) !== 5 ||
    $one['questions'][0]['question'] === $two['questions'][0]['question'] ||
    count($GLOBALS['fake_question_history']) !== 10 ||
    count(array_unique(normalize_question_list($GLOBALS['fake_question_history']))) !== 10) {
    fwrite(STDERR, "FAIL: quiz generation / regeneration not distinct.\n");
    exit(1);
}
echo "PASS: generated and regenerated 5 distinct questions, validated and persisted in mock DB.\n";
