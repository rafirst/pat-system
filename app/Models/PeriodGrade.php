<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodGrade extends Model
{
    protected $fillable = ['period_id', 'grade', 'min_score', 'kenaikan_persen', 'keterangan'];

    protected function casts(): array
    {
        return ['min_score' => 'float', 'kenaikan_persen' => 'float'];
    }
}
