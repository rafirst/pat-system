<?php

namespace App\Console\Commands;

use App\Models\Period;
use App\Services\Pat\NotificationService;
use Illuminate\Console\Command;

class PatRemind extends Command
{
    protected $signature = 'pat:remind';

    protected $description = 'Kirim email pengingat ke penilai PAT yang belum selesai';

    public function handle(NotificationService $notifier): int
    {
        $period = Period::open()->first();

        if (! $period) {
            $this->info('Tidak ada periode PAT yang berjalan.');

            return self::SUCCESS;
        }

        $sent = $notifier->notifyEvaluators($period, NotificationService::PENGINGAT);
        $this->info("{$sent} pengingat diantrikan untuk {$period->nama}.");

        return self::SUCCESS;
    }
}
