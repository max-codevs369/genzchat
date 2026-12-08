<?php

namespace App\Jobs;

use App\Models\GroupCall;
use App\Models\User;
use App\Notifications\GroupCallPush;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RingGroupCall implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $callId, public int $userId, public string $name, public ?string $cover, public int $round = 0)
    {
        $this->onQueue('high');
    }

    public function handle(): void
    {
        $call = GroupCall::find($this->callId);
        $user = User::find($this->userId);

        if (! $call || ! $user || $call->status !== 'active' || ! $user->pushSubscriptions()->exists()) {
            return;
        }

        if ($call->members()->where('user_id', $user->id)->value('status') !== 'ringing') {
            return;
        }

        try {
            $user->notify(new GroupCallPush($call, 'ring', $this->name, $this->cover));
        } catch (\Throwable $e) {
            report($e);
        }

        if ($this->round + 1 < RingCall::ROUNDS) {
            self::dispatch($this->callId, $this->userId, $this->name, $this->cover, $this->round + 1)->delay(now()->addSeconds(RingCall::EVERY));
        }
    }
}
