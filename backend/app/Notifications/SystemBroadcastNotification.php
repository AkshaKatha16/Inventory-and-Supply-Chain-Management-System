<?php

namespace App\Notifications;

use App\Models\Broadcast;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Feature 20: system-wide / emergency broadcast.
 * Always stored in the database; warning and emergency broadcasts are also e-mailed.
 */
class SystemBroadcastNotification extends Notification
{
    public function __construct(private readonly Broadcast $broadcast) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->broadcast->severity === Broadcast::SEVERITY_INFO
            ? ['database']
            : ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $prefix = strtoupper($this->broadcast->severity);

        return (new MailMessage)
            ->subject("[{$prefix}] {$this->broadcast->title}")
            ->line($this->broadcast->body)
            ->line('Sent by the Inventory SCM administrator.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'broadcast_id' => $this->broadcast->id,
            'title' => $this->broadcast->title,
            'body' => $this->broadcast->body,
            'severity' => $this->broadcast->severity,
            'audience' => $this->broadcast->audience,
        ];
    }
}
