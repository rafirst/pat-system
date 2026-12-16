<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EvaluationScore extends Model
{
    protected $fillable = ['evaluation_id', 'period_criterion_id', 'nilai'];

    protected function casts(): array
    {
        return ['nilai' => 'float'];
    }
}
