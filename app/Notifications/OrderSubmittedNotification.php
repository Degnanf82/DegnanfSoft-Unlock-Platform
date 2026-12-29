<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Order $order)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Order received: '.$this->order->order_number)
            ->greeting('Hello '.$notifiable->name)
            ->line('We have received your service order.')
            ->line('Order: '.$this->order->order_number)
            ->line('Service: '.$this->order->service_name_snapshot)
            ->line('Current status: Submitted')
            ->action('View your order', route('orders.show', $this->order))
            ->line('We will email you when there is a customer-visible status update.');
    }
}
