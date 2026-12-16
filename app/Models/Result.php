<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Result extends Model
{
    protected $fillable = [
        'period_id', 'employee_id', 'nilai_hrd', 'nilai_atasan', 'nilai_pat', 'grade',
        'keterangan', 'kenaikan_persen', 'gaji_terakhir', 'besaran_kenaikan', 'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'nilai_hrd' => 'float',
            'nilai_atasan' => 'float',
            'nilai_pat' => 'float',
            'kenaikan_persen' => 'float',
            'gaji_terakhir' => 'float',
            'besaran_kenaikan' => 'float',
            'snapshot' => 'array',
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
}
