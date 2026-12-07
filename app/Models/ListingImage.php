<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reference', 'path', 'position'])]
class ListingImage extends Model
{
    public $timestamps = false;
}
