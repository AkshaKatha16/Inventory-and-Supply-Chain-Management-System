<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShipmentStatusNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        private readonly array $payload
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $typeLabel = ($this->payload['type'] ?? 'dispatched') === 'delayed' ? 'Delayed' : 'Dispatched';

        return (new MailMessage)
            ->subject("[{$typeLabel}] Shipment {$this->payload['tracking_number']} ({$this->payload['po_number']})")
            ->greeting('Shipment Status Update')
            ->line($this->payload['title'] ?? 'Shipment status updated.')
            ->line($this->payload['message'] ?? '')
            ->line('Estimated Arrival: '.($this->payload['eta'] ?? 'N/A'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'batch_id' => $this->payload['batch_id'] ?? null,
            'sender_id' => $this->payload['sender_id'] ?? null,
            'tracking_number' => $this->payload['tracking_number'],
            'po_number' => $this->payload['po_number'],
            'vendor' => $this->payload['vendor'] ?? 'Assigned Supplier',
            'warehouse' => $this->payload['warehouse'] ?? 'Assigned Warehouse',
            'type' => $this->payload['type'],
            'audience' => $this->payload['audience'],
            'title' => $this->payload['title'],
            'message' => $this->payload['message'],
            'eta' => $this->payload['eta'],
            'delay_duration' => $this->payload['delay_duration'] ?? 'On Schedule',
        ];
    }
}
