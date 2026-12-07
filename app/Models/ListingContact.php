<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['listing_id', 'authorized_by', 'whatsapp_number', 'consented_at'])]
#[Hidden(['whatsapp_number', 'authorized_by'])]
class ListingContact extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'listing_id';

    protected function casts(): array
    {
        return ['whatsapp_number' => 'encrypted', 'consented_at' => 'datetime'];
    }
}
