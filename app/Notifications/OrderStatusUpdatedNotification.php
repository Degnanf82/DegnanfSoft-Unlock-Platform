<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusUpdatedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Order $order,
        public readonly string $statusLabel,
        public readonly ?string $customerVisibleNote = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage())
            ->subject('Order update: '.$this->order->order_number)
            ->greeting('Hello '.$notifiable->name)
            ->line('There is an update to your service order.')
            ->line('Order: '.$this->order->order_number)
            ->line('New status: '.$this->statusLabel);

        if ($this->customerVisibleNote !== null && $this->customerVisibleNote !== '') {
            $message->line($this->customerVisibleNote);
        }

        return $message
            ->action('View your order', route('orders.show', $this->order));
    }
}
