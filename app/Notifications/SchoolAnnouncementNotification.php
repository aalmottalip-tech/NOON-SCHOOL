<?php

namespace App\Notifications;

use App\Models\AnnouncementBroadcast;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SchoolAnnouncementNotification extends Notification
{
    use Queueable;

    public function __construct(public AnnouncementBroadcast $announcement) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'announcement',
            'announcement_id' => $this->announcement->id,
            'title' => $this->announcement->title,
            'body' => $this->announcement->body,
            'published_at' => $this->announcement->published_at?->toIso8601String(),
        ];
    }
}
