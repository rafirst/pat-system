<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    public const BRANCH_CODES = [
        'PLG' => 'Palembang',
        'LLG' => 'Lubuk Linggau',
        'PRB' => 'Prabumulih',
        'POL' => 'Polygon',
        'TME' => 'Muara Enim',
        'THO' => 'Head Office',
    ];

    public const DIVISIONS = [
        'Accounting',
        'ADH',
        'Admin',
        'Admin OM',
        'After Sales',
        'After Sales BP',
        'Audit',
        'CR',
        'Finance & Accounting',
        'Head HO',
        'HR',
        'Kepala RVDC,OB & Washing',
        'PAS',
        'PDC',
        'RVDC',
        'Sales',
        'Security',
        'SM',
    ];

    protected $fillable = [
        'id_karyawan', 'nama', 'cabang', 'jabatan', 'divisi', 'atasan_id',
        'tanggal_masuk', 'gaji_terakhir', 'user_id', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'gaji_terakhir' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function atasan(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'atasan_id');
    }

    public function bawahan(): HasMany
    {
        return $this->hasMany(Employee::class, 'atasan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeEligibleForPat(Builder $query): Builder
    {
        return $query->whereDoesntHave('user', fn (Builder $userQuery) => $userQuery
            ->where('role', User::ROLE_DIREKSI));
    }
}
