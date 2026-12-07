<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentTransaction extends Model
{
    protected function casts(): array
    {
        return ['offer' => 'array', 'expires_at' => 'datetime'];
    }
}
