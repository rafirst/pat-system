<?php

namespace App\Services\Pat\Import;

use App\Models\Employee;
use App\Models\Period;
use App\Services\Pat\PeriodService;
use Illuminate\Support\Facades\DB;

/**
 * ID Atasan kosong = karyawan paling atas (dinilai oleh Direksi).
 */
class EmployeeImporter
{
    public const HEADERS = ['ID Karyawan', 'Nama', 'Cabang', 'Jabatan', 'Divisi', 'ID Atasan', 'Tanggal Masuk'];

    private const BRANCH_ALIASES = [
        'PLG' => 'PLG',
        'PALEMBANG' => 'PLG',
        'TAG PALEMBANG' => 'PLG',
        'LLG' => 'LLG',
        'LUBUK LINGGAU' => 'LLG',
        'TAG LUBUK LINGGAU' => 'LLG',
        'PRB' => 'PRB',
        'PRABUMULIH' => 'PRB',
        'TAG PRABUMULIH' => 'PRB',
        'POL' => 'POL',
        'POLYGON' => 'POL',
        'TAG POLYGON' => 'POL',
        'TME' => 'TME',
        'MUARA ENIM' => 'TME',
        'MUARAENIM' => 'TME',
        'TAG MUARA ENIM' => 'TME',
        'TAG MUARAENIM' => 'TME',
        'THO' => 'THO',
        'HEAD OFFICE' => 'THO',
        'TAG HEAD OFFICE' => 'THO',
    ];

    public function __construct(private PeriodService $periodService) {}

    /** @return array{created:int,updated:int,errors:list<string>} */
    public function import(string $path): array
    {
        $sheet = SheetReader::read($path);
        $errors = [];
        $created = 0;
        $updated = 0;

        foreach (['id_karyawan', 'nama'] as $required) {
            if (! in_array($required, $sheet['headers'], true)) {
                $label = $required === 'id_karyawan' ? 'ID Karyawan' : 'Nama';

                return ['created' => 0, 'updated' => 0, 'errors' => ["Kolom wajib tidak ditemukan: {$label}. Gunakan template."]];
            }
        }

        $atasanIds = [];
        $seen = [];

        DB::transaction(function () use ($sheet, &$errors, &$created, &$updated, &$atasanIds, &$seen) {
            foreach ($sheet['rows'] as $row) {
                $d = $row['data'];
                $idKaryawan = SheetReader::text($d['id_karyawan'] ?? null);
                $nama = SheetReader::text($d['nama'] ?? null);

                if (! $idKaryawan || ! $nama) {
                    $errors[] = "Baris {$row['line']}: ID Karyawan dan Nama wajib diisi.";

                    continue;
                }
                if (isset($seen[$idKaryawan])) {
                    $errors[] = "Baris {$row['line']}: ID Karyawan {$idKaryawan} kembar dalam file (baris {$seen[$idKaryawan]}), dilewati.";

                    continue;
                }
                $rawBranch = SheetReader::text($d['cabang'] ?? null);
                $branch = $rawBranch === null ? null : self::BRANCH_ALIASES[mb_strtoupper($rawBranch)] ?? null;
                if ($rawBranch !== null && $branch === null) {
                    $errors[] = "Baris {$row['line']}: Cabang {$rawBranch} tidak valid. Gunakan PLG, LLG, PRB, POL, TME, atau THO.";

                    continue;
                }
                $seen[$idKaryawan] = $row['line'];

                $attrs = [
                    'nama' => $nama,
                    'cabang' => $branch,
                    'jabatan' => SheetReader::text($d['jabatan'] ?? null),
                    'divisi' => SheetReader::text($d['divisi'] ?? null),
                    'tanggal_masuk' => SheetReader::date($d['tanggal_masuk'] ?? null),
                    'is_active' => true,
                ];

                $employee = Employee::where('id_karyawan', $idKaryawan)->first();
                if ($employee) {
                    $employee->update($attrs);
                    $updated++;
                } else {
                    Employee::create($attrs + ['id_karyawan' => $idKaryawan]);
                    $created++;
                }
                $atasanIds[$idKaryawan] = SheetReader::text($d['id_atasan'] ?? null);
            }

            // Tahap 2: hubungkan atasan setelah semua karyawan ada
            foreach ($sheet['rows'] as $row) {
                $idKaryawan = SheetReader::text($row['data']['id_karyawan'] ?? null);
                if (! $idKaryawan || ! array_key_exists($idKaryawan, $atasanIds)) {
                    continue;
                }
                $idAtasan = $atasanIds[$idKaryawan];
                if ($idAtasan === null) {
                    Employee::where('id_karyawan', $idKaryawan)->update(['atasan_id' => null]);

                    continue;
                }
                if ($idAtasan === $idKaryawan) {
                    $errors[] = "Baris {$row['line']}: ID Atasan sama dengan ID Karyawan sendiri.";

                    continue;
                }
                $atasanEmployeeId = Employee::where('id_karyawan', $idAtasan)->value('id');
                if (! $atasanEmployeeId) {
                    $errors[] = "Baris {$row['line']}: ID Atasan {$idAtasan} tidak ditemukan.";

                    continue;
                }
                Employee::where('id_karyawan', $idKaryawan)->update(['atasan_id' => $atasanEmployeeId]);
            }
        });

        if ($period = Period::open()->first()) {
            $this->periodService->syncOpenPeriodRoster($period);
        }

        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }
}
