<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $draftPeriodIds = DB::table('periods')->where('status', 'draft')->select('id');

            DB::table('periods')
                ->where('status', 'draft')
                ->update(['bobot_hrd' => 30, 'bobot_atasan' => 70]);

            DB::table('period_grades')
                ->whereIn('period_id', $draftPeriodIds)
                ->where('grade', 'A')
                ->update([
                    'kenaikan_persen' => 9,
                    'keterangan' => 'Sangat Baik - Kenaikan Gaji 9%',
                ]);

            DB::table('period_grades')
                ->whereIn('period_id', $draftPeriodIds)
                ->where('grade', 'B')
                ->update([
                    'kenaikan_persen' => 7,
                    'keterangan' => 'Baik - Kenaikan Gaji 7%',
                ]);
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $draftPeriodIds = DB::table('periods')->where('status', 'draft')->select('id');

            DB::table('periods')
                ->where('status', 'draft')
                ->update(['bobot_hrd' => 50, 'bobot_atasan' => 50]);

            DB::table('period_grades')
                ->whereIn('period_id', $draftPeriodIds)
                ->where('grade', 'A')
                ->update([
                    'kenaikan_persen' => 8,
                    'keterangan' => 'Sangat Baik - Kenaikan Gaji 8%',
                ]);

            DB::table('period_grades')
                ->whereIn('period_id', $draftPeriodIds)
                ->where('grade', 'B')
                ->update([
                    'kenaikan_persen' => 6,
                    'keterangan' => 'Baik - Kenaikan Gaji 6%',
                ]);
        });
    }
};
