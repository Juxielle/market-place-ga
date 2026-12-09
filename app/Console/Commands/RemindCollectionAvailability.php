<?php

namespace App\Console\Commands;

use App\Models\CollectionRecord;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\CollectionAvailabilityDue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RemindCollectionAvailability extends Command
{
    protected $signature = 'marketplace:remind-availability';

    protected $description = 'Signaler aux collecteurs les échéances de disponibilité';

    public function handle(): int
    {
        $deadline = now()->addDays(config('marketplace.collection_reminder_days'));
        $ids = CollectionRecord::where('status', 'published')->whereNull('availability_reminded_at')
            ->whereHas('listing', fn ($query) => $query->whereNull('owner_id')->where('status', 'published')
                ->whereNull('moderated_at')->whereBetween('expires_at', [now(), $deadline]))
            ->whereHas('authorization')->whereHas('collector', fn ($query) => $query->whereNull('suspended_at'))
            ->orderBy('id')->limit(100)->pluck('id');
        $sent = 0;

        foreach ($ids as $id) {
            $sent += (int) DB::transaction(function () use ($id, $deadline) {
                $record = CollectionRecord::lockForUpdate()->find($id);
                if (! $record || $record->status !== 'published' || $record->availability_reminded_at) {
                    return false;
                }

                $listing = Listing::lockForUpdate()->findOrFail($record->listing_id);
                if ($listing->owner_id || $listing->status !== 'published' || $listing->moderated_at
                    || ! $listing->expires_at?->isFuture() || $listing->expires_at->gt($deadline) || ! $record->authorization()->exists()) {
                    return false;
                }

                $collector = User::findOrFail($record->collector_id);
                if ($collector->suspended_at) {
                    return false;
                }

                $collector->notify(new CollectionAvailabilityDue($record->id, $listing->title, $listing->expires_at->toAtomString()));
                $record->forceFill(['availability_reminded_at' => now()])->save();

                return true;
            }, 3);
        }

        $this->info($sent.' rappel(s) enregistré(s).');

        return self::SUCCESS;
    }
}
