<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['visit_date', 'visit_count'])]
class WebDailyVisitor extends Model
{
    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'visit_count' => 'integer',
        ];
    }
}
