<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Notifications\NewConversationMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ConversationHistory extends Component
{
    use WithPagination;

    #[Locked]
    public string $reference;

    public function render()
    {
        $conversation = Conversation::where('reference', $this->reference)->firstOrFail();
        Gate::authorize('view', $conversation);
        $user = auth()->user();
        $messages = $conversation->messages()->latest('id')->simplePaginate(25, pageName: 'messagesPage');
        $participantRows = DB::table('conversation_participants')->where('conversation_id', $conversation->id);

        if ($messages->onFirstPage() && ($latest = $messages->getCollection()->first())) {
            (clone $participantRows)->where('user_id', $user->id)->where('last_read_message_id', '<', $latest->id)
                ->update(['last_read_message_id' => $latest->id]);
            $user->unreadNotifications()->where('type', NewConversationMessage::class)
                ->where('data->conversation', $conversation->reference)->whereRaw(
                    "CAST(JSON_UNQUOTE(JSON_EXTRACT(data, '$.message_id')) AS UNSIGNED) <= ?",
                    [$latest->id],
                )->update(['read_at' => now()]);
        }

        return view('livewire.conversation-history', [
            'conversation' => $conversation,
            'messages' => $messages,
            'otherRead' => $participantRows->where('user_id', $conversation->counterpart($user))->value('last_read_message_id'),
        ]);
    }
}
