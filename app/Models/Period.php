<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Period extends Model
{
    public const DRAFT = 'draft';

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    protected $fillable = [
        'tahun', 'nama', 'status', 'deadline', 'bobot_hrd', 'bobot_atasan',
        'persen_kuota', 'mode_pembulatan', 'opened_at', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'bobot_hrd' => 'float',
            'bobot_atasan' => 'float',
            'persen_kuota' => 'float',
        ];
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(PeriodCriterion::class)->orderBy('urutan')->orderBy('id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(PeriodGrade::class)->orderByDesc('min_score');
    }

    public function hrdRules(): HasMany
    {
        return $this->hasMany(PeriodHrdRule::class)->orderBy('id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(PeriodExtension::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::OPEN);
    }

    public function isDraft(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }

    public function isClosed(): bool
    {
        return $this->status === self::CLOSED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::DRAFT => 'Draft',
            self::OPEN => 'Berjalan',
            self::CLOSED => 'Ditutup',
            default => $this->status,
        };
    }
}
