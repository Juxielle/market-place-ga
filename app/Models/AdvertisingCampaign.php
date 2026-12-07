<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['advertiser', 'title', 'destination', 'starts_at', 'ends_at', 'active'])]
class AdvertisingCampaign extends Model
{
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('active', true)->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }
}
