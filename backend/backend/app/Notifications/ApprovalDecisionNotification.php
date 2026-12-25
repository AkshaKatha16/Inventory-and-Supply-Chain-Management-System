<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Feature 16: tells the requester that a requisition or write-off was decided.
 */
class ApprovalDecisionNotification extends Notification
{
    public function __construct(
        private readonly string $subjectLabel,
        private readonly string $decision,
        private readonly string $decidedBy,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => "{$this->subjectLabel} {$this->decision}",
            'body' => "{$this->subjectLabel} was {$this->decision} by {$this->decidedBy}.",
            'severity' => 'info',
        ];
    }
}
