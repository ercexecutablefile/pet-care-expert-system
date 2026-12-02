<?php
declare(strict_types=1);

function predictCareTopic(string $text): string
{
    return classifyPetCareText($text, 'care-model.json');
}

function classifyPetCareText(string $text, string $filename): string
{
    $model = json_decode(file_get_contents(dirname(__DIR__) . '/models/' . $filename), true, 512, JSON_THROW_ON_ERROR);
    preg_match_all('/[a-z]+/', strtolower($text), $matches);
    $tokens = array_fill_keys($matches[0], true);
    $values = array_map(static fn(string $word): int => (int) isset($tokens[$word]), $model['vocab']);
    if (array_sum($values) === 0) {
        return 'unknown';
    }
    foreach ($model['layers'] as $index => $layer) {
        $next = [];
        foreach ($layer as $weights) {
            $score = $weights[count($values)];
            foreach ($values as $i => $value) {
                $score += $value * $weights[$i];
            }
            $next[] = $index < 2 ? max(0, $score) : $score;
        }
        $values = $next;
    }
    $top = max($values);
    $sum = array_sum(array_map(static fn(float $value): float => exp($value - $top), $values));
    return 1 / $sum >= 0.80 ? $model['labels'][array_search($top, $values, true)] : 'unknown';
}
