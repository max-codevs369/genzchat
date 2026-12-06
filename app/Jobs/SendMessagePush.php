<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\NewMessagePush;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Message;

class SendMessagePush
{
    use Dispatchable;

    public function __construct(private int $messageId)
    {
    }

    public function handle(): void
    {
        $message = Message::with(['conversation.group', 'participant.participantable'])->find($this->messageId);

        if (! $message || ! $message->conversation || $message->conversation->isSelf()) {
            return;
        }

        $sender = $message->participant?->participantable;
        $senderName = $sender?->wirechat_name ?? $sender?->name ?? 'Seseorang';
        $text = $this->preview($message);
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

        $notification = new NewMessagePush($title, Str::limit($body, 140), $url, 'chat-'.$conversation->id, $icon);

        User::whereIn('id', $recipients)->whereHas('pushSubscriptions')->each(function (User $user) use ($notification) {
            try {
                $user->notify($notification);
            } catch (\Throwable $e) {
                Log::warning('push: failed for user '.$user->id.': '.$e->getMessage());
            }
        });
    }

    private function preview(Message $message): string
    {
        $body = trim((string) $message->body);

        if ($body !== '') {
            return $body;
        }

        $mime = (string) $message->attachment?->mime_type;

        return match (true) {
            str_starts_with($mime, 'image/') => '📷 Foto',
            str_starts_with($mime, 'video/') => '🎬 Video',
            str_starts_with($mime, 'audio/') => '🎤 Pesan suara',
            default => '📎 Lampiran',
        };
    }
}
