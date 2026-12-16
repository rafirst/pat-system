<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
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

    private const LEGACY_BRANCHES = [
        'PLG' => 'TAG PALEMBANG',
        'LLG' => 'TAG LUBUK LINGGAU',
        'PRB' => 'TAG PRABUMULIH',
        'POL' => 'TAG POLYGON',
        'TME' => 'TAG MUARAENIM',
        'THO' => 'TAG HEAD OFFICE',
    ];

    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->renameColumn('nik', 'id_karyawan');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->renameIndex('employees_nik_unique', 'employees_id_karyawan_unique');
        });

        $this->updateEmployeeBranches(self::BRANCH_ALIASES);
        $this->updateSnapshotBranches(self::BRANCH_ALIASES);
        $this->renameSnapshotKey('nik', 'id_karyawan');
    }

    public function down(): void
    {
        $this->renameSnapshotKey('id_karyawan', 'nik');
        $this->updateEmployeeBranches(self::LEGACY_BRANCHES);
        $this->updateSnapshotBranches(self::LEGACY_BRANCHES);

        Schema::table('employees', function (Blueprint $table) {
            $table->renameIndex('employees_id_karyawan_unique', 'employees_nik_unique');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->renameColumn('id_karyawan', 'nik');
        });
    }

    /** @param array<string, string> $branches */
    private function updateEmployeeBranches(array $branches): void
    {
        DB::table('employees')
            ->select(['id', 'cabang'])
            ->whereNotNull('cabang')
            ->orderBy('id')
            ->chunkById(500, function ($employees) use ($branches) {
                foreach ($employees as $employee) {
                    $branch = $branches[mb_strtoupper(trim($employee->cabang))] ?? null;
                    if ($branch !== null) {
                        DB::table('employees')->where('id', $employee->id)->update(['cabang' => $branch]);
                    }
                }
            });
    }

    /** @param array<string, string> $branches */
    private function updateSnapshotBranches(array $branches): void
    {
        if (! Schema::hasTable('results')) {
            return;
        }

        DB::table('results')
            ->select(['id', 'snapshot'])
            ->orderBy('id')
            ->chunkById(500, function ($results) use ($branches) {
                foreach ($results as $result) {
                    $snapshot = json_decode($result->snapshot, true, flags: JSON_THROW_ON_ERROR);
                    if (! is_array($snapshot) || ! is_string($snapshot['cabang'] ?? null)) {
                        continue;
                    }

                    $branch = $branches[mb_strtoupper(trim($snapshot['cabang']))] ?? null;
                    if ($branch === null) {
                        continue;
                    }

                    $snapshot['cabang'] = $branch;
                    DB::table('results')->where('id', $result->id)->update([
                        'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    ]);
                }
            });
    }

    private function renameSnapshotKey(string $from, string $to): void
    {
        if (! Schema::hasTable('results')) {
            return;
        }

        DB::table('results')
            ->select(['id', 'snapshot'])
            ->orderBy('id')
            ->chunkById(500, function ($results) use ($from, $to) {
                foreach ($results as $result) {
                    $snapshot = json_decode($result->snapshot, true, flags: JSON_THROW_ON_ERROR);
                    if (! is_array($snapshot) || ! array_key_exists($from, $snapshot)) {
                        continue;
                    }

                    $snapshot[$to] = $snapshot[$from];
                    unset($snapshot[$from]);

                    DB::table('results')->where('id', $result->id)->update([
                        'snapshot' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                    ]);
                }
            });
    }
};
