<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;

class UserSignal implements ShouldBroadcast
{
    public function __construct(public Model $recipient, public string $name, public array $payload = [])
    {
    }

    public function broadcastOn(): array
    {
        $panel = Wirechat::getPanel('chats')?->getId() ?? 'chats';
        $type = MorphClassResolver::encode($this->recipient->getMorphClass());

        return [new PrivateChannel("{$panel}.participant.{$type}.{$this->recipient->getKey()}")];
    }

    public function broadcastQueue(): string
    {
        return str_contains($this->name, 'call') ? 'high' : 'default';
    }

    public function broadcastAs(): string
    {
        return 'gz.'.$this->name;
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
