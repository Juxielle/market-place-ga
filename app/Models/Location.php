<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'country', 'slug', 'name', 'active'])]
class Location extends Model
{
    public static function ensureOzangue(): void
    {
        $libreville = self::where('country', 'GA')->where('slug', 'libreville')->whereNull('parent_id')->first();

        if ($libreville) {
            self::firstOrCreate(
                ['country' => 'GA', 'slug' => 'ozangue'],
                ['name' => 'Ozangué', 'parent_id' => $libreville->id],
            );
        }
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function displayName(): string
    {
        return $this->parent ? $this->name.', '.$this->parent->name : $this->name;
    }
}
