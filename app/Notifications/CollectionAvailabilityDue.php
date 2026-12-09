<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class CollectionAvailabilityDue extends Notification
{
    public function __construct(private int $recordId, private string $title, private string $expiresAt) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['record_id' => $this->recordId, 'title' => $this->title, 'expires_at' => $this->expiresAt];
    }
}
