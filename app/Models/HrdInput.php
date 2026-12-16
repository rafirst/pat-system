<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrdInput extends Model
{
    protected $fillable = ['period_id', 'employee_id', 'counts'];

    protected function casts(): array
    {
        return ['counts' => 'array'];
    }
}
