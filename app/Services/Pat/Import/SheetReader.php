<?php

namespace App\Services\Pat\Import;

use Carbon\Carbon;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Membaca sheet pertama .xlsx/.xls/.csv. Baris pertama = header (dinormalisasi snake_case).
 */
class SheetReader
{
    /**
     * @return array{headers:list<string>,rows:list<array{line:int,data:array<string,mixed>}>}
     */
    public static function read(string $path): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();
        // formatData=false: tanggal tetap berupa serial Excel, angka tidak diformat
        $raw = $sheet->toArray(null, true, false, false);

        if ($raw === []) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map(fn ($h) => Str::slug((string) $h, '_'), array_shift($raw));
        $rows = [];

        foreach ($raw as $i => $cells) {
            $data = [];
            $empty = true;
            foreach ($headers as $col => $name) {
                if ($name === '') {
                    continue;
                }
                $value = $cells[$col] ?? null;
                if (is_string($value)) {
                    $value = trim($value);
                }
                if ($value !== null && $value !== '') {
                    $empty = false;
                }
                $data[$name] = $value === '' ? null : $value;
            }
            if (! $empty) {
                $rows[] = ['line' => $i + 2, 'data' => $data];
            }
        }

        return ['headers' => array_values(array_filter($headers)), 'rows' => $rows];
    }

    public static function text(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }

        return trim((string) $value);
    }

    public static function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $format) {
            try {
                $dt = Carbon::createFromFormat('!'.$format, trim((string) $value));
                if ($dt !== false && $dt->format($format) === trim((string) $value)) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    public static function money(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        $digits = preg_replace('/[^\d]/', '', (string) $value);

        return $digits === '' ? null : (float) $digits;
    }
}
