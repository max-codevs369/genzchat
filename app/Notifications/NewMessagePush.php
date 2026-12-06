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
    ) {
    }

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        return (new WebPushMessage)
            ->title($this->title)
            ->body($this->body)
            ->icon($this->icon ?: asset('icon-192x192.png'))
            ->badge(asset('badge-96.png'))
            ->tag($this->tag)
            ->renotify()
            ->vibrate([180, 80, 180])
            ->data(array_filter(['url' => $this->url, 'ack' => $this->ack]))
            ->options(['TTL' => 86400, 'urgency' => 'high', 'topic' => substr(preg_replace('/[^A-Za-z0-9_-]/', '', $this->tag), 0, 32)]);
    }
}
