<?php

declare(strict_types=1);

namespace App\Domain\Pat;

/**
 * Rumus PAT murni (tanpa framework), disalin dari Excel PAT 2025.
 */
final class PatCalculator
{
    /**
     * Nilai HRD mentah = 100 + total abnormal + (total sanksi x 100), minimal 0.
     *
     * @param  array<string,int|float>  $counts  rule_key => jumlah kejadian
     * @param  list<array{key:string,kategori:string,bobot:float|int|string}>  $rules  kategori: 'abnormal' | 'sanksi'
     */
    public static function hrdRaw(array $counts, array $rules): float
    {
        $abnormal = 0.0;
        $sanksi = 0.0;

        foreach ($rules as $rule) {
            $nilai = (float) ($counts[$rule['key']] ?? 0) * (float) $rule['bobot'];
            if ($rule['kategori'] === 'sanksi') {
                $sanksi += $nilai;
            } else {
                $abnormal += $nilai;
            }
        }

        return max(0.0, 100.0 + $abnormal + $sanksi * 100.0);
    }

    public static function weighted(float $score, float $bobotPersen): float
    {
        return $score * $bobotPersen / 100.0;
    }

    /** @param list<int|float> $scores */
    public static function average(array $scores): float
    {
        return $scores === [] ? 0.0 : array_sum($scores) / count($scores);
    }

    public static function total(float $nilaiHrd, float $nilaiAtasan): float
    {
        return $nilaiHrd + $nilaiAtasan;
    }
}
