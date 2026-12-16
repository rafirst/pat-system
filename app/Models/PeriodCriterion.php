<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodCriterion extends Model
{
    protected $table = 'period_criteria';

    protected $fillable = ['period_id', 'nama', 'urutan'];
}
