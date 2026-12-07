<?php

namespace App\Jobs;

use App\Events\ReceiptUpdated;
use App\Support\Receipts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Wirechat\Wirechat\Facades\Wirechat;

class BroadcastReceipts implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $conversationId, public int $changedParticipantId)
    {
    }

    public function handle(): void
    {
        $recipients = Wirechat::participantModelClass()::query()
            ->where('conversation_id', $this->conversationId)
            ->whereKeyNot($this->changedParticipantId)
            ->whereNull('exited_at')
            ->get();

        foreach ($recipients as $recipient) {
            if (! $participantable = $recipient->participantable) {
                continue;
            }

            try {
                broadcast(new ReceiptUpdated($participantable, $this->conversationId, Receipts::state($this->conversationId, $recipient->getKey())));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
