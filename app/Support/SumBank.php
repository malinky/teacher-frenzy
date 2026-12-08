<?php

namespace App\Support;

class SumBank
{
    /**
     * A maths sheet: little sums with answers up to $max (mostly adding), some answered wrongly.
     *
     * @return array<int, array{picture: null, written: string, correct: string, is_correct: bool}>
     */
    public static function sheet(int $count = 3, int $max = 5, float $wrongChance = 0.35): array
    {
        $sums = [];

        while (count($sums) < $count) {
            if (random_int(1, 3) <= 2) {
                $a = random_int(1, $max - 1);
                $b = random_int(1, $max - $a);
                $question = "{$a} + {$b}";
                $answer = $a + $b;
            } else {
                $a = random_int(2, $max);
                $b = random_int(1, $a - 1);
                $question = "{$a} − {$b}";
                $answer = $a - $b;
            }

            if (isset($sums[$question])) {
                continue;
            }

            $wrong = mt_rand() / mt_getrandmax() < $wrongChance;
            $given = $wrong ? self::wrongAnswer($answer) : $answer;

            $sums[$question] = [
                'picture' => null,
                'written' => "{$question} = {$given}",
                'correct' => "{$question} = {$answer}",
                'is_correct' => ! $wrong,
            ];
        }

        return array_values($sums);
    }

    public static function wrongAnswer(int $answer): int
    {
        do {
            $wrong = $answer + [-2, -1, 1, 2][random_int(0, 3)];
        } while ($wrong < 0);

        return $wrong;
    }
}
