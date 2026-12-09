<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['collector_id', 'source', 'owner_name', 'owner_contact', 'import_fingerprint'])]
#[Hidden(['owner_name', 'owner_contact', 'import_fingerprint'])]
class CollectionRecord extends Model
{
    public const SOURCES = [
        'field' => 'Terrain', 'facebook' => 'Facebook', 'whatsapp' => 'WhatsApp',
        'website' => 'Site Internet', 'referral' => 'Recommandation', 'other' => 'Autre',
    ];

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    protected function casts(): array
    {
        return ['owner_name' => 'encrypted', 'owner_contact' => 'encrypted'];
    }

    public function needsAvailabilityCheck(): bool
    {
        return $this->status === 'published' && $this->listing->expires_at !== null
            && $this->listing->expires_at->lte(now()->addDays(config('marketplace.collection_reminder_days')));
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(ListingClaim::class);
    }

    public function authorization(): HasOne
    {
        return $this->hasOne(OwnerAuthorization::class);
    }
}
