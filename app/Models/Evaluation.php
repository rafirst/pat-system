<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    public const DRAFT = 'draft';

    public const SUBMITTED = 'submitted';

    public const RETURNED = 'returned';

    public const FINAL = 'final';

    protected $fillable = [
        'period_id', 'employee_id', 'evaluator_employee_id', 'status', 'catatan_kembali',
        'submitted_at', 'returned_at', 'finalized_at', 'filled_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'returned_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'evaluator_employee_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EvaluationScore::class);
    }

    public function scopeAssignedToDirector(Builder $query): Builder
    {
        return $query
            ->whereHas('employee', fn (Builder $employeeQuery) => $employeeQuery->eligibleForPat())
            ->where(function (Builder $query) {
                $query->whereNull('evaluator_employee_id')
                    ->orWhereHas('evaluator.user', fn (Builder $userQuery) => $userQuery
                        ->where('role', User::ROLE_DIREKSI));
            });
    }

    public function scopeSubjectIsDirector(Builder $query): Builder
    {
        return $query->whereHas('employee.user', fn (Builder $userQuery) => $userQuery
            ->where('role', User::ROLE_DIREKSI));
    }

    public function isEditableStatus(): bool
    {
        return in_array($this->status, [self::DRAFT, self::RETURNED], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::DRAFT => 'Belum dikirim',
            self::SUBMITTED => 'Dikirim',
            self::RETURNED => 'Dikembalikan',
            self::FINAL => 'Final',
            default => $this->status,
        };
    }
}
