<?php

declare(strict_types=1);

namespace App\Domain\Pat;

use InvalidArgumentException;

/**
 * Kuota grade tertinggi (A+) per atasan.
 */
final class QuotaCalculator
{
    public const NEAREST = 'nearest';

    public const MIN1 = 'min1';

    public const FLOOR_MIN1 = 'floor_min1'; // Legacy mode retained for existing periods.

    public const FLOOR = 'floor';

    public const CEIL = 'ceil';

    public const MODES = [self::NEAREST, self::MIN1, self::FLOOR_MIN1, self::FLOOR, self::CEIL];

    public static function maxTop(int $jumlahBawahan, float $persen, string $mode): int
    {
        if (! in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException("Mode pembulatan tidak dikenal: {$mode}");
        }

        if ($jumlahBawahan <= 0) {
            return 0;
        }

        $raw = round($jumlahBawahan * $persen / 100.0, 6);

        return match ($mode) {
            self::NEAREST => (int) round($raw, 0, PHP_ROUND_HALF_UP),
            self::MIN1, self::FLOOR_MIN1 => max(1, (int) floor($raw)),
            self::FLOOR => (int) floor($raw),
            self::CEIL => (int) ceil($raw),
        };
    }
}
