<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\NewMessagePush;
use App\Support\Receipts;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;

class SendMessagePush implements ShouldQueue
{
    use Queueable;

    public function __construct(private int $messageId)
    {
        $this->onQueue('messages');
    }

    public function handle(): void
    {
        $message = Message::with(['conversation.group', 'participant.participantable'])->find($this->messageId);

        if (! $message || ! $message->conversation || $message->conversation->isSelf()) {
            return;
        }

        $sender = $message->participant?->participantable;
        $senderName = $sender?->wirechat_name ?? $sender?->name ?? 'Seseorang';
        $text = Receipts::preview($message);
        $conversation = $message->conversation;
        $isGroup = $conversation->isGroup();

        $title = $isGroup ? ($conversation->group?->name ?: 'Grup') : $senderName;
        $body = $isGroup ? "{$senderName}: {$text}" : $text;
        $icon = $isGroup ? $conversation->group?->cover_url : $sender?->getAvatarUrl();
        $url = Wirechat::getPanel('chats')->chatRoute($conversation);

        $recipients = Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversation->id)
            ->whereKeyNot($message->participant_id)
            ->whereNull('exited_at')
            ->where('participantable_type', (new User)->getMorphClass())
            ->pluck('participantable_id');

        if ($recipients->isEmpty()) {
            return;
        }

        User::whereIn('id', $recipients)->whereHas('pushSubscriptions')->each(function (User $user) use ($title, $body, $url, $conversation, $icon, $message) {
            $ack = URL::temporarySignedRoute('receipts.push', now()->addDays(2), ['user' => $user->id, 'message' => $message->id]);
            $notification = new NewMessagePush($title, Str::limit($body, 140), $url, 'chat-'.$conversation->id, $icon, $ack, $message->id);

            try {
                $user->notify($notification);
            } catch (\Throwable $e) {
                Log::warning('push: failed for user '.$user->id.': '.$e->getMessage());
            }
        });
    }
}
