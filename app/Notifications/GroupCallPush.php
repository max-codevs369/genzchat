<?php

namespace App\Notifications;

use App\Models\GroupCall;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use Wirechat\Wirechat\Facades\Wirechat;

class GroupCallPush extends Notification
{
    public function __construct(private GroupCall $call, private string $kind, private string $groupName, private ?string $cover = null)
    {
    }

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, Notification $notification): WebPushMessage
    {
        $label = $this->call->video ? 'Panggilan video grup' : 'Panggilan suara grup';
        $chat = Wirechat::getPanel('chats')->chatRoute($this->call->conversation_id);
        $icon = $this->cover ?: asset('icon-192x192.png');
        $ringTag = 'gcall-'.$this->call->id;

        if ($this->kind === 'missed') {
            return (new WebPushMessage)
                ->title($this->groupName)
                ->body($label.' tak terjawab')
                ->icon($icon)
                ->badge(asset('badge-96.png'))
                ->tag('gmissed-'.$this->call->id)
                ->vibrate([180, 80, 180])
                ->data(['url' => $chat, 'kind' => 'call-end', 'call' => $this->call->id, 'ringTag' => $ringTag])
                ->options(['TTL' => 86400, 'urgency' => 'high']);
        }

        return (new WebPushMessage)
            ->title($this->groupName)
            ->body(strtok($this->call->starter->name, ' ').' mengajak '.lcfirst($label).'…')
            ->icon($icon)
            ->badge(asset('badge-96.png'))
            ->tag($ringTag)
            ->renotify()
            ->requireInteraction()
            ->vibrate([600, 300, 600, 300, 600, 300, 600, 300, 600, 300, 600])
            ->action('Tolak', 'decline')
            ->action('Gabung', 'answer')
            ->data([
                'url' => $chat.'?gcall='.$this->call->id,
                'kind' => 'call',
                'call' => $this->call->id,
                'ringTag' => $ringTag,
                'decline' => URL::temporarySignedRoute('group-call.decline-signed', now()->addMinutes(5), ['call' => $this->call->id, 'user' => $notifiable->getKey()]),
            ])
            ->options(['TTL' => 60, 'urgency' => 'high']);
    }
}
