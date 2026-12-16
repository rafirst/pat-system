<?php

declare(strict_types=1);

namespace App\Domain\Pat;

use InvalidArgumentException;

/**
 * Grade ditentukan dengan batas bawah (min_score) sehingga tidak ada celah antar grade.
 */
final class GradeResolver
{
    /**
     * @param  list<array{grade:string,min_score:float|int|string,kenaikan_persen:float|int|string,keterangan:string}>  $grades
     * @return array{grade:string,min_score:float|int|string,kenaikan_persen:float|int|string,keterangan:string}
     */
    public static function resolve(float $total, array $grades): array
    {
        if ($grades === []) {
            throw new InvalidArgumentException('Daftar grade kosong.');
        }

        $sorted = self::sortedDesc($grades);
        $nilai = round($total, 6); // hindari artefak floating point di batas grade

        foreach ($sorted as $grade) {
            if ($nilai >= (float) $grade['min_score']) {
                return $grade;
            }
        }

        return end($sorted);
    }

    /** Grade dengan batas bawah tertinggi (grade yang terkena kuota). */
    public static function top(array $grades): array
    {
        if ($grades === []) {
            throw new InvalidArgumentException('Daftar grade kosong.');
        }

        return self::sortedDesc($grades)[0];
    }

    private static function sortedDesc(array $grades): array
    {
        $grades = array_values($grades);
        usort($grades, fn ($a, $b) => (float) $b['min_score'] <=> (float) $a['min_score']);

        return $grades;
    }
}
