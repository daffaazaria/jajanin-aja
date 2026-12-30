<?php

namespace App\Notifications;

use App\Channels\WebPushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public string $url,
        public string $type,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        $preference = $notifiable->notificationPreference()->first();
        $emailEnabled = $preference?->email_enabled ?? true;
        $emailForType = match ($this->type) {
            'chat' => $preference?->chat_email ?? false,
            'order_status' => $preference?->status_email ?? true,
            'payment', 'new_order', 'order_cancelled' => $preference?->payment_email ?? true,
            default => false,
        };
        if ($emailEnabled && $emailForType) {
            $channels[] = 'mail';
        }
        if (($preference?->browser_enabled ?? true)
            && $notifiable->pushSubscriptions()->exists()) {
            $channels[] = WebPushChannel::class;
        }

        return $channels;
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'type' => $this->type,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title)
            ->line($this->message)
            ->action(__('Buka detail'), url($this->url));
    }

    public function toWebPush(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->message,
            'url' => url($this->url),
            'type' => $this->type,
        ];
    }
}
