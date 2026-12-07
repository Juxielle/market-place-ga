<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['claimant_id'])]
#[Hidden(['verification_reference'])]
class ListingClaim extends Model
{
    protected function casts(): array
    {
        return ['verification_reference' => 'encrypted'];
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
