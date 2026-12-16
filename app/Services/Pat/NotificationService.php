<?php

namespace App\Services\Pat;

use App\Mail\PatMail;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public const DIBUKA = 'dibuka';

    public const PENGINGAT = 'pengingat';

    /**
     * Kirim email (lewat queue) ke Head penilai dan Direksi.
     * 'dibuka'    -> semua penilai
     * 'pengingat' -> hanya penilai yang masih punya penilaian belum dikirim / dikembalikan
     *
     * @return int jumlah email yang diantrikan
     */
    public function notifyEvaluators(Period $period, string $kind): int
    {
        $query = Evaluation::where('period_id', $period->id)
            ->whereNotNull('evaluator_employee_id')
            ->whereDoesntHave('evaluator.user', fn (Builder $query) => $query
                ->where('role', User::ROLE_DIREKSI));

        if ($kind === self::PENGINGAT) {
            $query->whereIn('status', [Evaluation::DRAFT, Evaluation::RETURNED]);
        }

        $sisaPerHead = $query
            ->selectRaw('evaluator_employee_id, count(*) as sisa')
            ->groupBy('evaluator_employee_id')
            ->pluck('sisa', 'evaluator_employee_id');

        $sent = 0;
        if ($sisaPerHead->isNotEmpty()) {
            $heads = Employee::with('user')->whereIn('id', $sisaPerHead->keys())->get();

            foreach ($heads as $head) {
                $user = $head->user;
                if (! $user || ! $user->is_active || ! $user->email) {
                    continue;
                }

                Mail::to($user->email)->queue(new PatMail(
                    kind: $kind,
                    nama: $head->nama,
                    periode: $period->nama,
                    sisa: (int) $sisaPerHead[$head->id],
                    deadline: $period->deadline?->format('d/m/Y'),
                    url: route('evaluate.index'),
                ));
                $sent++;
            }
        }

        $directorEvaluations = Evaluation::where('period_id', $period->id)->assignedToDirector();
        if ($kind === self::PENGINGAT) {
            $directorEvaluations->whereIn('status', [Evaluation::DRAFT, Evaluation::RETURNED]);
        }
        $remainingForDirectors = $directorEvaluations->count();

        if ($remainingForDirectors > 0) {
            $directors = User::where('role', User::ROLE_DIREKSI)
                ->where('is_active', true)
                ->whereNotNull('email')
                ->get();

            foreach ($directors as $director) {
                Mail::to($director->email)->queue(new PatMail(
                    kind: $kind,
                    nama: $director->name,
                    periode: $period->nama,
                    sisa: $remainingForDirectors,
                    deadline: $period->deadline?->format('d/m/Y'),
                    url: route('direksi.evaluate.index'),
                    isDirector: true,
                ));
                $sent++;
            }
        }

        return $sent;
    }
}
