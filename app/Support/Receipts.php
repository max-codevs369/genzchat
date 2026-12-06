<?php

namespace App\Support;

use App\Events\ReceiptUpdated;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

class Receipts
{
    public static function others(string|int $conversationId, string|int $exceptParticipantId): Collection
    {
        return Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversationId)
            ->whereKeyNot($exceptParticipantId)
            ->whereNull('exited_at')
            ->get(['id', 'conversation_read_at', 'conversation_delivered_at']);
    }

    public static function state(string|int $conversationId, string|int $viewerParticipantId): array
    {
        $others = self::others($conversationId, $viewerParticipantId);

        if ($others->isEmpty()) {
            return ['d' => null, 'r' => null];
        }

        $read = $others->map(fn ($p) => self::ms($p->conversation_read_at));
        $delivered = $others->map(fn ($p) => max(self::ms($p->conversation_delivered_at) ?? 0, self::ms($p->conversation_read_at) ?? 0) ?: null);

        return [
            'd' => $delivered->contains(null) ? null : $delivered->min(),
            'r' => $read->contains(null) ? null : $read->min(),
        ];
    }

    public static function tick(Message $message, array $state): string
    {
        $ts = self::ms($message->created_at);

        return match (true) {
            $state['r'] !== null && $state['r'] >= $ts => 'read',
            $state['d'] !== null && $state['d'] >= $ts => 'delivered',
            default => 'sent',
        };
    }

    public static function ms($time): ?int
    {
        return $time ? Carbon::parse($time)->getTimestamp() * 1000 : null;
    }

    public static function markDelivered(Participant $participant): void
    {
        $latest = Wirechat::messageModelClass()::query()
            ->where('conversation_id', $participant->conversation_id)
            ->where('participant_id', '!=', $participant->getKey())
            ->max('created_at');

        if (! $latest) {
            return;
        }

        $current = $participant->conversation_delivered_at ? Carbon::parse($participant->conversation_delivered_at) : null;

        if ($current && $current->gte(Carbon::parse($latest))) {
            return;
        }

        $participant->forceFill(['conversation_delivered_at' => now()])->saveQuietly();
        self::broadcast($participant);
    }

    public static function markAllDelivered(Model $user): void
    {
        Wirechat::participantModelClass()::query()
            ->where('participantable_id', $user->getKey())
            ->where('participantable_type', $user->getMorphClass())
            ->whereNull('exited_at')
            ->get()
            ->each(fn ($participant) => self::markDelivered($participant));
    }

    public static function broadcast(Participant $changed): void
    {
        $conversationId = $changed->conversation_id;

        dispatch(function () use ($conversationId, $changed) {
            $recipients = Wirechat::participantModelClass()::query()
                ->where('conversation_id', $conversationId)
                ->whereKeyNot($changed->getKey())
                ->whereNull('exited_at')
                ->get();

            foreach ($recipients as $recipient) {
                $participantable = $recipient->participantable;

                if (! $participantable) {
                    continue;
                }

                try {
                    broadcast(new ReceiptUpdated($participantable, $conversationId, self::state($conversationId, $recipient->getKey())));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        })->afterResponse();
    }

    public static function meta(?Attachment $attachment): array
    {
        if (! $attachment || ! $attachment->meta) {
            return [];
        }

        $meta = is_array($attachment->meta) ? $attachment->meta : json_decode($attachment->meta, true);

        return is_array($meta) ? $meta : [];
    }

    public static function preview(Message $message): string
    {
        if ($message->revoked_at) {
            return '🚫 Pesan ini telah dihapus';
        }

        if ($message->body) {
            return (string) $message->body;
        }

        $attachment = $message->attachment;
        $meta = self::meta($attachment);
        $mime = (string) $attachment?->mime_type;

        return match (true) {
            ($meta['kind'] ?? null) === 'sticker' => 'Stiker '.(config('stickers.'.($meta['key'] ?? '')) ?? ''),
            ($meta['kind'] ?? null) === 'voice' => '🎤 Pesan suara ('.self::duration((int) ($meta['duration'] ?? 0)).')',
            str_starts_with($mime, 'image/') => '📷 Foto',
            str_starts_with($mime, 'video/') => '🎬 Video',
            str_starts_with($mime, 'audio/') => '🎤 Pesan suara',
            $attachment !== null => '📎 '.($attachment->original_name ?: 'Berkas'),
            default => '',
        };
    }

    public static function duration(int $seconds): string
    {
        return intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    }
}
