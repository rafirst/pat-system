<?php

namespace App\Services\Pat;

use App\Models\Evaluation;
use App\Models\EvaluationScore;
use App\Models\Period;
use App\Models\PeriodExtension;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

class EvaluationService
{
    public function deadlineFor(Period $period, ?int $evaluatorId): ?Carbon
    {
        if ($evaluatorId) {
            $ext = PeriodExtension::where('period_id', $period->id)
                ->where('evaluator_employee_id', $evaluatorId)
                ->first();
            if ($ext) {
                return $ext->deadline->copy();
            }
        }

        return $period->deadline?->copy();
    }

    public function isPastDeadline(Period $period, ?int $evaluatorId): bool
    {
        $deadline = $this->deadlineFor($period, $evaluatorId);

        return $deadline !== null && now()->greaterThan($deadline->endOfDay());
    }

    /** HR boleh mengisi atas nama Head; Direksi menilai karyawan tanpa atasan dan Head langsung. */
    public function canEdit(Evaluation $evaluation, User $user): bool
    {
        $evaluation->loadMissing('period');

        if (! $evaluation->period->isOpen() || ! $evaluation->isEditableStatus()) {
            return false;
        }

        if ($user->isDirector()) {
            $evaluation->loadMissing(['employee.user', 'evaluator.user']);

            return $evaluation->employee?->user?->isDirector() !== true
                && ($evaluation->evaluator_employee_id === null || $evaluation->evaluator?->user?->isDirector())
                && ! $this->isPastDeadline($evaluation->period, null);
        }

        if ($user->canManageHr()) {
            return $evaluation->evaluator_employee_id !== null;
        }

        if ($user->isHead()) {
            $employee = $user->employee;

            return $employee !== null
                && $employee->id === $evaluation->evaluator_employee_id
                && ! $this->isPastDeadline($evaluation->period, $evaluation->evaluator_employee_id);
        }

        return false;
    }

    /**
     * Simpan nilai (draft). Nilai kosong menghapus nilai tersebut.
     *
     * @param  array<int|string, mixed>  $scores  period_criterion_id => nilai
     */
    public function saveScores(Evaluation $evaluation, array $scores, User $user): void
    {
        if (! $this->canEdit($evaluation, $user)) {
            throw new DomainException('Penilaian ini tidak dapat diubah (sudah dikirim, deadline terlewat, atau bukan wewenang Anda).');
        }

        $clean = $this->cleanScores($evaluation, $scores);

        DB::transaction(function () use ($evaluation, $clean, $user) {
            $this->persistScores($evaluation, $clean, $user);
        });
    }

    /**
     * Simpan seluruh nilai dan kirim penilaian ke HR dalam satu transaksi.
     *
     * @param  array<int|string, mixed>  $scores  period_criterion_id => nilai
     */
    public function saveAndSubmit(Evaluation $evaluation, array $scores, User $user): void
    {
        if (! $this->canEdit($evaluation, $user)) {
            throw new DomainException('Penilaian ini tidak dapat diubah (sudah dikirim, deadline terlewat, atau bukan wewenang Anda).');
        }

        $clean = $this->cleanScores($evaluation, $scores, true);

        DB::transaction(function () use ($evaluation, $clean, $user) {
            $this->persistScores($evaluation, $clean, $user);
            $evaluation->update([
                'status' => Evaluation::SUBMITTED,
                'submitted_at' => now(),
                'catatan_kembali' => null,
                'returned_at' => null,
                'filled_by_user_id' => $user->canManageHr() || $user->isDirector()
                    ? $user->id
                    : $evaluation->filled_by_user_id,
            ]);
        });
    }

    /**
     * @param  array<int|string, mixed>  $scores  period_criterion_id => nilai
     * @return array<int, float|null>
     */
    private function cleanScores(Evaluation $evaluation, array $scores, bool $requireComplete = false): array
    {
        $validIds = $evaluation->period->criteria()->pluck('id')->all();
        $clean = [];

        foreach ($scores as $criterionId => $value) {
            $criterionId = (int) $criterionId;
            if (! in_array($criterionId, $validIds, true)) {
                continue;
            }
            if ($value === null || $value === '') {
                if ($requireComplete) {
                    $evaluation->loadMissing('employee');
                    throw new DomainException("Nilai penilaian {$evaluation->employee->nama} belum lengkap.");
                }

                $clean[$criterionId] = null;

                continue;
            }
            if (! is_numeric($value) || (float) $value < 0 || (float) $value > 100) {
                throw new DomainException('Nilai harus berupa angka 0 sampai 100.');
            }
            $clean[$criterionId] = round((float) $value, 2);
        }

        if ($requireComplete && count($clean) < count($validIds)) {
            $evaluation->loadMissing('employee');
            throw new DomainException("Nilai penilaian {$evaluation->employee->nama} belum lengkap.");
        }

        return $clean;
    }

    /**
     * @param  array<int, float|null>  $scores
     */
    private function persistScores(Evaluation $evaluation, array $scores, User $user): void
    {
        foreach ($scores as $criterionId => $nilai) {
            if ($nilai === null) {
                EvaluationScore::where('evaluation_id', $evaluation->id)
                    ->where('period_criterion_id', $criterionId)
                    ->delete();

                continue;
            }

            EvaluationScore::updateOrCreate(
                ['evaluation_id' => $evaluation->id, 'period_criterion_id' => $criterionId],
                ['nilai' => $nilai],
            );
        }

        if ($user->canManageHr() || $user->isDirector()) {
            $evaluation->update(['filled_by_user_id' => $user->id]);
        }
    }

    public function clearDraft(Evaluation $evaluation, User $user): void
    {
        if (! $this->canEdit($evaluation, $user)) {
            throw new DomainException('Penilaian ini tidak dapat dihapus (sudah dikirim, deadline terlewat, atau bukan wewenang Anda).');
        }

        DB::transaction(function () use ($evaluation) {
            $evaluation->scores()->delete();
            $evaluation->update([
                'status' => Evaluation::DRAFT,
                'catatan_kembali' => null,
                'submitted_at' => null,
                'returned_at' => null,
                'filled_by_user_id' => null,
            ]);
        });
    }

    public function submitEvaluation(Evaluation $evaluation, User $user): void
    {
        if (! $this->canEdit($evaluation, $user)) {
            throw new DomainException('Anda tidak dapat mengirim penilaian ini (deadline terlewat atau bukan wewenang Anda).');
        }

        $criterionIds = $evaluation->period->criteria()->pluck('id')->all();
        $scoredCriteriaCount = $evaluation->scores()
            ->whereIn('period_criterion_id', $criterionIds)
            ->distinct()
            ->count('period_criterion_id');

        if ($scoredCriteriaCount < count($criterionIds)) {
            throw new DomainException("Nilai penilaian {$evaluation->employee->nama} belum lengkap.");
        }

        DB::transaction(function () use ($evaluation, $user) {
            $evaluation->update([
                'status' => Evaluation::SUBMITTED,
                'submitted_at' => now(),
                'catatan_kembali' => null,
                'filled_by_user_id' => $user->canManageHr() || $user->isDirector()
                    ? $user->id
                    : $evaluation->filled_by_user_id,
            ]);
        });
    }

    /**
     * Kirim seluruh penilaian tim yang masih draft/dikembalikan. Semua kriteria harus terisi.
     *
     * @return int jumlah penilaian yang dikirim
     */
    public function submitTeam(Period $period, ?int $evaluatorId, User $user): int
    {
        $query = Evaluation::with(['employee', 'scores'])
            ->where('period_id', $period->id);

        if ($evaluatorId === null) {
            $query->assignedToDirector();
        } else {
            $query->where('evaluator_employee_id', $evaluatorId);
        }

        $evaluations = $query
            ->whereIn('status', [Evaluation::DRAFT, Evaluation::RETURNED])
            ->get();

        if ($evaluations->isEmpty()) {
            throw new DomainException('Tidak ada penilaian yang perlu dikirim.');
        }

        $criterionIds = $period->criteria()->pluck('id')->all();
        $belumLengkap = [];

        foreach ($evaluations as $evaluation) {
            if (! $this->canEdit($evaluation, $user)) {
                throw new DomainException('Anda tidak dapat mengirim penilaian ini (deadline terlewat atau bukan wewenang Anda).');
            }
            $terisi = $evaluation->scores->whereIn('period_criterion_id', $criterionIds)->count();
            if ($terisi < count($criterionIds)) {
                $belumLengkap[] = $evaluation->employee->nama;
            }
        }

        if ($belumLengkap !== []) {
            throw new DomainException('Nilai belum lengkap untuk: '.implode(', ', $belumLengkap));
        }

        DB::transaction(function () use ($evaluations, $user) {
            foreach ($evaluations as $evaluation) {
                $evaluation->update([
                    'status' => Evaluation::SUBMITTED,
                    'submitted_at' => now(),
                    'catatan_kembali' => null,
                    'filled_by_user_id' => $user->canManageHr() || $user->isDirector()
                        ? $user->id
                        : $evaluation->filled_by_user_id,
                ]);
            }
        });

        return $evaluations->count();
    }

    /** Perpanjang deadline untuk satu head (null/kosong = hapus perpanjangan). */
    public function setExtension(Period $period, int $evaluatorId, ?string $date): void
    {
        if (! $period->isOpen()) {
            throw new DomainException('Perpanjangan deadline hanya dapat diubah saat periode berjalan.');
        }

        if (! Evaluation::where('period_id', $period->id)
            ->where('evaluator_employee_id', $evaluatorId)
            ->exists()) {
            throw new DomainException('Penilai tidak ditemukan pada periode ini.');
        }

        if ($date === null || $date === '') {
            PeriodExtension::where('period_id', $period->id)->where('evaluator_employee_id', $evaluatorId)->delete();

            return;
        }

        PeriodExtension::updateOrCreate(
            ['period_id' => $period->id, 'evaluator_employee_id' => $evaluatorId],
            ['deadline' => Carbon::parse($date)->toDateString()],
        );
    }
}
