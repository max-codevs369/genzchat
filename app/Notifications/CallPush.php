<?php

namespace App\Notifications;

use App\Models\Call;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use Wirechat\Wirechat\Facades\Wirechat;

class CallPush extends Notification
{
    public function __construct(private Call $call, private string $kind)
    {
    }

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $caller = $this->call->caller;
        $label = $this->call->video ? 'Panggilan video' : 'Panggilan suara';
        $chat = Wirechat::getPanel('chats')->chatRoute($this->call->conversation_id);

        if ($this->kind === 'missed') {
            return (new WebPushMessage)
                ->title($caller->name)
                ->body($label.' tak terjawab')
                ->icon($caller->getAvatarUrl() ?: asset('icon-192x192.png'))
                ->badge(asset('badge-96.png'))
                ->tag('missed-'.$this->call->id)
                ->vibrate([180, 80, 180])
                ->data(['url' => $chat, 'kind' => 'call-end', 'call' => $this->call->id])
                ->options(['TTL' => 86400, 'urgency' => 'high']);
        }

        return (new WebPushMessage)
            ->title($caller->name)
            ->body($label.' masuk…')
            ->icon($caller->getAvatarUrl() ?: asset('icon-192x192.png'))
            ->badge(asset('badge-96.png'))
            ->tag('call-'.$this->call->id)
            ->renotify()
            ->requireInteraction()
            ->vibrate([600, 300, 600, 300, 600, 300, 600, 300, 600, 300, 600])
            ->action('Tolak', 'decline')
            ->action('Jawab', 'answer')
            ->data([
                'url' => $chat.'?call='.$this->call->id,
                'kind' => 'call',
                'call' => $this->call->id,
                'ack' => URL::temporarySignedRoute('call.ringing', now()->addMinutes(2), ['call' => $this->call->id, 'user' => $notifiable->getKey()]),
                'decline' => URL::temporarySignedRoute('call.decline', now()->addMinutes(5), ['call' => $this->call->id, 'user' => $notifiable->getKey()]),
            ])
            ->options(['TTL' => 60, 'urgency' => 'high']);
    }
}
