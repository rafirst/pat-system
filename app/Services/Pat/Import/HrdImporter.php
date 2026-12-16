<?php

namespace App\Services\Pat\Import;

use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\HrdInput;
use App\Models\Period;
use DomainException;

/**
 * Format kolom: ID Karyawan, lalu satu kolom per aturan HRD periode (pulang_cepat, izin_sakit, datang_lambat, ...).
 * Kolom "Nama" boleh ada, diabaikan.
 */
class HrdImporter
{
    /** @return array{saved:int,errors:list<string>} */
    public function import(Period $period, string $path): array
    {
        if ($period->isClosed()) {
            throw new DomainException('Periode sudah ditutup.');
        }

        $sheet = SheetReader::read($path);
        if (! in_array('id_karyawan', $sheet['headers'], true)) {
            return ['saved' => 0, 'errors' => ['Kolom ID Karyawan tidak ditemukan. Gunakan template.']];
        }

        $keys = $period->hrdRules()->pluck('rule_key')->all();
        $final = Evaluation::where('period_id', $period->id)->where('status', Evaluation::FINAL)->pluck('employee_id')->all();
        $saved = 0;
        $errors = [];

        foreach ($sheet['rows'] as $row) {
            $idKaryawan = SheetReader::text($row['data']['id_karyawan'] ?? null);
            $employee = $idKaryawan ? Employee::with('user')->where('id_karyawan', $idKaryawan)->first() : null;
            if (! $employee) {
                $errors[] = "Baris {$row['line']}: ID Karyawan ".($idKaryawan ?? '(kosong)').' tidak ditemukan.';

                continue;
            }
            if ($employee->user?->isDirector()) {
                $errors[] = "Baris {$row['line']}: {$employee->nama} adalah karyawan Direksi dan tidak dinilai.";

                continue;
            }
            if (in_array($employee->id, $final, true)) {
                $errors[] = "Baris {$row['line']}: {$employee->nama} sudah final, data HRD tidak diubah.";

                continue;
            }

            $counts = [];
            foreach ($keys as $key) {
                $value = $row['data'][$key] ?? 0;
                if ($value === null || $value === '') {
                    $value = 0;
                }
                if (! is_numeric($value) || $value < 0) {
                    $errors[] = "Baris {$row['line']}: nilai kolom {$key} harus angka >= 0.";

                    continue 2;
                }
                $counts[$key] = (int) $value;
            }

            HrdInput::updateOrCreate(
                ['period_id' => $period->id, 'employee_id' => $employee->id],
                ['counts' => $counts],
            );
            $saved++;
        }

        return ['saved' => $saved, 'errors' => $errors];
    }
}
