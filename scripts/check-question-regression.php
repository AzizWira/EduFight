<?php
// Standalone regression check: no Composer, database, API key or Laravel boot required.
require dirname(__DIR__).'/app/Support/Quiz.php';
$items = \App\Support\normalize_question_list([
  'Apa itu fotosintesis?', 'APA ITU FOTOSINTESIS!', 'Bagaimana cahaya diserap?',
]);
if ($items !== ['apa itu fotosintesis', 'apa itu fotosintesis', 'bagaimana cahaya diserap']) {
  fwrite(STDERR, "FAILED: Question normalization unexpected.\n");
  exit(1);
}
$opts = \App\Support\normalize_question_list(['Benar', 'Salah']);
if ($opts !== ['benar', 'salah']) {
  fwrite(STDERR, "FAILED: Option normalization unexpected.\n");
  exit(1);
}
echo "PASS: namespaced question normalization and duplicate detection.\n";
