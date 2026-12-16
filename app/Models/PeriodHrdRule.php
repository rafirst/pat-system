<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodHrdRule extends Model
{
    protected $fillable = ['period_id', 'rule_key', 'label', 'kategori', 'bobot'];

    protected function casts(): array
    {
        return ['bobot' => 'float'];
    }
}
