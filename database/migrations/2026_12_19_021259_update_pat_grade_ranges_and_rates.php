<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $periodIds = DB::table('periods')
                ->whereIn('status', ['draft', 'open'])
                ->pluck('id');

            $grades = [
                'A+' => [100, 9, 'Istimewa - Kenaikan Gaji 9%'],
                'A' => [90, 8, 'Sangat Baik - Kenaikan Gaji 8%'],
                'B' => [80, 7, 'Baik - Kenaikan Gaji 7%'],
                'C' => [70, 5, 'Cukup - Kenaikan Gaji 5% & Pembinaan Melalui Training'],
                'D' => [0, 0, 'Kurang - Tidak ada kenaikan Gaji & Pembinaan Melalui Training'],
            ];

            foreach ($periodIds as $periodId) {
                foreach ($grades as $grade => [$minScore, $rate, $description]) {
                    DB::table('period_grades')->updateOrInsert(
                        ['period_id' => $periodId, 'grade' => $grade],
                        [
                            'min_score' => $minScore,
                            'kenaikan_persen' => $rate,
                            'keterangan' => $description,
                            'updated_at' => now(),
                        ],
                    );
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::transaction(function (): void {
            $periodIds = DB::table('periods')
                ->whereIn('status', ['draft', 'open'])
                ->pluck('id');

            DB::table('period_grades')
                ->whereIn('period_id', $periodIds)
                ->where('grade', 'A+')
                ->delete();

            $grades = [
                'A' => [91, 8, 'Sangat Baik - Kenaikan Gaji 8%'],
                'B' => [80, 6, 'Baik - Kenaikan Gaji 6%'],
                'C' => [60, 4, 'Cukup - Kenaikan Gaji 4%'],
                'D' => [0, 0, 'Kurang - Tidak ada kenaikan Gaji'],
            ];

            foreach ($periodIds as $periodId) {
                foreach ($grades as $grade => [$minScore, $rate, $description]) {
                    DB::table('period_grades')->updateOrInsert(
                        ['period_id' => $periodId, 'grade' => $grade],
                        [
                            'min_score' => $minScore,
                            'kenaikan_persen' => $rate,
                            'keterangan' => $description,
                            'updated_at' => now(),
                        ],
                    );
                }
            }
        });
    }
};
