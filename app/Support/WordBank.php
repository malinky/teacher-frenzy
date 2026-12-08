<?php

namespace App\Support;

use Illuminate\Support\Arr;

class WordBank
{
    /** Simple 3-4 letter words, each with a picture. */
    public const WORDS = [
        'cat' => '🐱', 'dog' => '🐶', 'pig' => '🐷', 'cow' => '🐮', 'hen' => '🐔',
        'fox' => '🦊', 'bee' => '🐝', 'owl' => '🦉', 'bat' => '🦇', 'ant' => '🐜',
        'fish' => '🐟', 'frog' => '🐸', 'duck' => '🦆', 'bear' => '🐻', 'lion' => '🦁',
        'crab' => '🦀', 'sun' => '☀️', 'moon' => '🌙', 'star' => '⭐', 'tree' => '🌳',
        'hat' => '🎩', 'bus' => '🚌', 'car' => '🚗', 'van' => '🚐', 'bed' => '🛏️',
        'cup' => '☕', 'egg' => '🥚', 'cake' => '🎂', 'ball' => '⚽', 'kite' => '🪁',
        'book' => '📖', 'key' => '🔑', 'pen' => '🖊️', 'box' => '📦', 'sock' => '🧦',
        'boat' => '⛵', 'drum' => '🥁', 'bell' => '🔔', 'milk' => '🥛', 'corn' => '🌽',
        'pear' => '🍐', 'pie' => '🥧', 'ring' => '💍', 'door' => '🚪', 'rose' => '🌹',
        'web' => '🕸️', 'leaf' => '🍃', 'shoe' => '👟', 'cap' => '🧢', 'bag' => '👜',
        'map' => '🗺️', 'pan' => '🍳', 'rat' => '🐀', 'bug' => '🐛', 'gem' => '💎',
        'hut' => '🛖', 'jet' => '🛩️', 'log' => '🪵', 'net' => '🥅', 'nut' => '🥜',
        'pot' => '🪴', 'saw' => '🪚', 'ten' => '🔟', 'tub' => '🛁', 'axe' => '🪓',
        'ear' => '👂', 'eye' => '👁️', 'leg' => '🦵', 'bow' => '🎀', 'jar' => '🫙',
        'tie' => '👔', 'hand' => '✋', 'nose' => '👃', 'foot' => '🦶', 'bike' => '🚲',
        'bird' => '🐦', 'coat' => '🧥', 'deer' => '🦌', 'fire' => '🔥', 'flag' => '🚩',
        'goat' => '🐐', 'gift' => '🎁', 'home' => '🏠', 'nest' => '🪺', 'rain' => '🌧️',
        'rock' => '🪨', 'seal' => '🦭', 'ship' => '🚢', 'snow' => '❄️', 'sofa' => '🛋️',
        'soup' => '🍲', 'swan' => '🦢', 'taxi' => '🚕', 'tent' => '⛺', 'worm' => '🪱',
        'wolf' => '🐺', 'kiwi' => '🥝', 'bean' => '🫘', 'rice' => '🍚', 'taco' => '🌮',
        'bone' => '🦴', 'boot' => '🥾', 'dice' => '🎲', 'king' => '🤴', 'lock' => '🔒',
        'rope' => '🪢', 'wave' => '🌊', 'lips' => '👄', 'cone' => '🍦',
    ];

    private const VOWELS = ['a', 'e', 'i', 'o', 'u'];

    private const MIX_UPS = ['b' => 'd', 'd' => 'b', 'm' => 'n', 'n' => 'm', 'c' => 'k', 'k' => 'c', 's' => 'z', 'p' => 'b'];

    /**
     * A homework sheet: $count different words, some spelt wrongly.
     *
     * @return array<int, array{picture: string, written: string, correct: string, is_correct: bool}>
     */
    public static function sheet(int $count = 3, float $wrongChance = 0.35): array
    {
        return collect(Arr::random(array_keys(self::WORDS), $count))
            ->map(function (string $word) use ($wrongChance) {
                $wrong = mt_rand() / mt_getrandmax() < $wrongChance;

                return [
                    'picture' => self::WORDS[$word],
                    'written' => $wrong ? self::misspell($word) : $word,
                    'correct' => $word,
                    'is_correct' => ! $wrong,
                ];
            })
            ->all();
    }

    /** The kind of mistakes a young child makes. Never returns the real word. */
    public static function misspell(string $word): string
    {
        $tricks = [
            // swap two letters next to each other: cat -> cta
            function (string $w) {
                $i = random_int(0, strlen($w) - 2);

                return substr($w, 0, $i).$w[$i + 1].$w[$i].substr($w, $i + 2);
            },
            // wrong vowel: cat -> cet
            function (string $w) {
                $positions = array_keys(array_filter(str_split($w), fn ($c) => in_array($c, self::VOWELS)));
                if (! $positions) {
                    return $w;
                }
                $i = Arr::random($positions);
                $w[$i] = Arr::random(array_diff(self::VOWELS, [$w[$i]]));

                return $w;
            },
            // missing letter: frog -> fog
            function (string $w) {
                $i = random_int(0, strlen($w) - 1);

                return substr($w, 0, $i).substr($w, $i + 1);
            },
            // double letter: cat -> catt
            function (string $w) {
                $i = random_int(0, strlen($w) - 1);

                return substr($w, 0, $i + 1).$w[$i].substr($w, $i + 1);
            },
            // mixed-up letter: dog -> bog
            function (string $w) {
                $positions = array_keys(array_filter(str_split($w), fn ($c) => isset(self::MIX_UPS[$c])));
                if (! $positions) {
                    return $w;
                }
                $i = Arr::random($positions);
                $w[$i] = self::MIX_UPS[$w[$i]];

                return $w;
            },
        ];

        do {
            $result = Arr::random($tricks)($word);
        } while ($result === $word);

        return $result;
    }
}
