<?php

namespace App\Jobs;

use App\Models\Call;
use App\Models\User;
use App\Notifications\CallPush;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RingCall implements ShouldQueue
{
    use Queueable;

    public const ROUNDS = 4;

    public const EVERY = 12;

    public function __construct(public int $callId, public int $userId, public int $round = 0)
    {
        $this->onQueue('high');
    }

    public function handle(): void
    {
        $call = Call::find($this->callId);
        $user = User::find($this->userId);

        if (! $call || ! $user || $call->status !== 'ringing' || ! $user->pushSubscriptions()->exists()) {
            return;
        }

        try {
            $user->notify(new CallPush($call, 'ring'));
        } catch (\Throwable $e) {
            report($e);
        }

        if ($this->round + 1 < self::ROUNDS) {
            self::dispatch($this->callId, $this->userId, $this->round + 1)->delay(now()->addSeconds(self::EVERY));
        }
    }
}
