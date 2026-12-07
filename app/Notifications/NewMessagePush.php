<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NewMessagePush extends Notification
{
    public function __construct(
        private string $title,
        private string $body,
        private string $url,
        private string $tag,
        private ?string $icon = null,
        private ?string $ack = null,
        private ?int $message = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $push = (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon($this->icon ?: asset('icon-192x192.png'))
            ->badge(asset('badge-96.png'))
            ->tag($this->tag)
            ->renotify()
            ->vibrate([180, 80, 180])
            ->data(array_filter(['url' => $this->url, 'ack' => $this->ack, 'message' => $this->message]))
            ->options(['TTL' => 86400, 'urgency' => 'high', 'topic' => substr(preg_replace('/[^A-Za-z0-9_-]/', '', $this->tag), 0, 32)]);

        if ($this->message) {
            $push->action('Balas', 'reply');
        }

        return $push;
    }
}
