<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Notifications\Notification;

class NewConversationMessage extends Notification
{
    public function __construct(private Conversation $conversation, private Message $message) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['conversation' => $this->conversation->reference, 'message_id' => $this->message->id];
    }
}
