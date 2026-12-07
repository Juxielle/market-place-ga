<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'description', 'location_id', 'public_email'])]
class ProfessionalProfile extends Model
{
    public function revision(): string
    {
        return hash('sha256', json_encode($this->only(['name', 'description', 'location_id', 'public_email', 'logo_path']), JSON_THROW_ON_ERROR));
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }
}
