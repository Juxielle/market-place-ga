<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewConversationMessage;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConversationService
{
    public function start(User $buyer, Listing $listing): Conversation
    {
        return DB::transaction(function () use ($buyer, $listing) {
            $public = Listing::visible()->lockForUpdate()->findOrFail($listing->id);
            abort_unless($public->owner_id && $public->owner_id !== $buyer->id, 403);
            $owner = $public->owner_id;
            $this->lockPair($buyer->id, $owner);
            $this->ensureCanSend($buyer->id, $owner);

            $conversation = Conversation::firstOrCreate([
                'listing_id' => $public->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $owner,
            ], ['reference' => (string) Str::ulid()]);

            if ($conversation->wasRecentlyCreated) {
                $conversation->participants()->attach([$buyer->id, $owner]);
            }

            return $conversation;
        }, 3);
    }

    public function send(User $sender, Conversation $conversation, string $body): Message
    {
        Gate::forUser($sender)->authorize('view', $conversation);
        $recipient = $conversation->counterpart($sender);
        $body = trim($body);
        if ($body === '') {
            throw ValidationException::withMessages(['body' => 'Saisissez un message.']);
        }

        return DB::transaction(function () use ($sender, $recipient, $conversation, $body) {
            $this->lockPair($sender->id, $recipient);
            $this->ensureCanSend($sender->id, $recipient);

            $message = $conversation->messages()->create([
                'reference' => (string) Str::ulid(),
                'sender_id' => $sender->id,
                'body' => $body,
            ]);
            $conversation->touch();
            User::findOrFail($recipient)->notify(new NewConversationMessage($conversation, $message));

            return $message;
        }, 3);
    }

    public function ownBlock(User $user, Conversation $conversation): Builder
    {
        return DB::table('user_blocks')->where('blocker_id', $user->id)->where('blocked_id', $conversation->counterpart($user));
    }

    public function blocked(User $user, Conversation $conversation): bool
    {
        return $this->blockedPair($user->id, $conversation->counterpart($user));
    }

    public function setBlock(User $user, Conversation $conversation, bool $block): void
    {
        Gate::forUser($user)->authorize('view', $conversation);
        $other = $conversation->counterpart($user);
        DB::transaction(function () use ($user, $conversation, $other, $block) {
            $this->lockPair($user->id, $other);
            if ($block) {
                DB::table('user_blocks')->insertOrIgnore(['blocker_id' => $user->id, 'blocked_id' => $other]);
            } else {
                $this->ownBlock($user, $conversation)->delete();
            }
        }, 3);
    }

    private function lockPair(int $first, int $second): void
    {
        $ids = [$first, $second];
        sort($ids);
        foreach ($ids as $id) {
            User::lockForUpdate()->findOrFail($id);
        }
    }

    private function ensureCanSend(int $sender, int $recipient): void
    {
        if ($this->blockedPair($sender, $recipient)) {
            throw ValidationException::withMessages(['body' => 'Cette conversation ne permet pas l’envoi de messages.']);
        }
    }

    private function blockedPair(int $first, int $second): bool
    {
        return DB::table('user_blocks')->whereIn('blocker_id', [$first, $second])->whereIn('blocked_id', [$first, $second])->exists();
    }
}
