<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Facades\Wirechat;

class Contacts
{
    public static function conversationUsers(string $conversationId, ?User $except = null): Collection
    {
        return Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversationId)
            ->where('participantable_type', (new User)->getMorphClass())
            ->when($except, fn ($q) => $q->where('participantable_id', '!=', $except->getKey()))
            ->whereNull('exited_at')
            ->pluck('participantable_id')
            ->pipe(fn ($ids) => User::whereIn('id', $ids)->get());
    }

    public static function belongsTo(User $user, string $conversationId): bool
    {
        return Wirechat::participantModelClass()::query()
            ->where('conversation_id', $conversationId)
            ->where('participantable_type', $user->getMorphClass())
            ->where('participantable_id', $user->getKey())
            ->whereNull('exited_at')
            ->exists();
    }

    public static function ids(User $user): Collection
    {
        $type = $user->getMorphClass();
        $mine = Wirechat::participantModelClass()::query()
            ->where('participantable_type', $type)
            ->where('participantable_id', $user->getKey())
            ->pluck('conversation_id');

        return Wirechat::participantModelClass()::query()
            ->whereIn('conversation_id', $mine)
            ->where('participantable_type', $type)
            ->where('participantable_id', '!=', $user->getKey())
            ->distinct()
            ->pluck('participantable_id');
    }

    public static function lastSeen(?User $user): ?string
    {
        $at = $user?->last_seen_at;

        if (! $at) {
            return null;
        }

        return match (true) {
            $at->isToday() => 'terakhir dilihat hari ini '.$at->format('H:i'),
            $at->isYesterday() => 'terakhir dilihat kemarin '.$at->format('H:i'),
            $at->gt(now()->subWeek()) => 'terakhir dilihat '.$at->locale('id')->translatedFormat('l').' '.$at->format('H:i'),
            default => 'terakhir dilihat '.$at->format('d/m/y'),
        };
    }
}
