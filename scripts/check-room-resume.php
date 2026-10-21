<?php

declare(strict_types=1);

namespace App\Support {
    // Standalone test double for the narrow room-resume queries.
    function sql(string $query, array $parameters = []): object {
        $isPreferred = str_contains($query, 'r.id=? AND rp.user_id=?');
        $GLOBALS['queries'][] = [$query, $parameters];
        $row = $isPreferred ? $GLOBALS['fixture']['preferred'] : $GLOBALS['fixture']['active'];
        return new class($row) {
            public function __construct(private $row) {}
            public function fetch() {return $this->row ?: false;}
        };
    }
}
namespace {
    require dirname(__DIR__) . '/app/Support/Game.php';
    use function App\Support\room_resume;
    function check(bool $condition, string $label): void {
        if (!$condition) {fwrite(STDERR, "FAIL: {$label}\n"); exit(1);}
    }
    $GLOBALS['fixture'] = ['preferred'=>['id'=>42,'status'=>'playing'], 'active'=>null];
    $GLOBALS['queries']=[];
    check(room_resume(7,42) === ['id'=>42,'status'=>'playing'], 'Preferred playing room');
    check(count($GLOBALS['queries'])===1 && $GLOBALS['queries'][0][1] === [42,7], 'Membership scope on preferred room');

    $GLOBALS['fixture'] = ['preferred'=>['id'=>42,'status'=>'finished'], 'active'=>['id'=>63,'status'=>'playing']];
    check(room_resume(7,42) === ['id'=>63,'status'=>'playing'], 'Active room takes precedence over finished room');

    $GLOBALS['fixture'] = ['preferred'=>['id'=>42,'status'=>'finished'], 'active'=>null];
    check(room_resume(7,42) === ['id'=>42,'status'=>'finished'], 'Recover final result after refresh');

    $GLOBALS['fixture'] = ['preferred'=>null, 'active'=>['id'=>80,'status'=>'lobby']];
    check(room_resume(7,987) === ['id'=>80,'status'=>'lobby'], 'Fallback to own active room');

    $GLOBALS['fixture'] = ['preferred'=>null, 'active'=>null];
    check(room_resume(7,987) === null, 'Cannot resume another player room');
    check(room_resume(7,0) === null, 'No active rooms');
    echo "PASS: preferred, fallback, finished and unauthorized room restoration.\n";
}
