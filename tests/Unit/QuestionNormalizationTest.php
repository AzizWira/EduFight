<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use function App\Support\normalize_question_list;
use function App\Support\normalized_question;

class QuestionNormalizationTest extends TestCase
{
    public function test_normalizer_is_callable_in_namespaced_quiz_generator(): void
    {
        $texts = [' Apa itu Fotosintesis? ', 'APA itu fotosintesis!', 'Bagaimana air diserap?'];
        $normalized = normalize_question_list($texts);
        $this->assertSame('apa itu fotosintesis', $normalized[0]);
        $this->assertSame($normalized[0], $normalized[1]);
        $this->assertSame('bagaimana air diserap', $normalized[2]);
        $this->assertCount(2, array_unique($normalized));
        $this->assertSame('a b', normalized_question('A & B'));
    }

    public function test_same_normalization_is_used_for_options(): void
    {
        $this->assertSame(['benar', 'salah'], normalize_question_list(['Benar', 'Salah']));
        $this->assertCount(2, array_unique(normalize_question_list(['Fotosintesis', 'FOTOSINTESIS!', 'Respirasi'])));
    }
}
