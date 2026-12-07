<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'label', 'type', 'required', 'options'])]
class CategoryAttribute extends Model
{
    protected function casts(): array
    {
        return ['required' => 'boolean', 'options' => 'array'];
    }
}
