<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;

class ReceiptUpdated implements ShouldBroadcastNow
{
    public function __construct(public Model $recipient, public string|int $conversationId, public array $state)
    {
    }

    public function broadcastOn(): array
    {
        $panel = Wirechat::getPanel('chats')?->getId() ?? 'chats';
        $type = MorphClassResolver::encode($this->recipient->getMorphClass());

        return [new PrivateChannel("{$panel}.participant.{$type}.{$this->recipient->getKey()}")];
    }

    public function broadcastAs(): string
    {
        return 'gz.receipt';
    }

    public function broadcastWith(): array
    {
        return ['conversation' => $this->conversationId, 'd' => $this->state['d'], 'r' => $this->state['r']];
    }
}
