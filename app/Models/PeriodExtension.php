<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodExtension extends Model
{
    protected $fillable = ['period_id', 'evaluator_employee_id', 'deadline'];

    protected function casts(): array
    {
        return ['deadline' => 'date'];
    }
}
