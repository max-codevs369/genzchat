<?php

namespace App\Livewire\Concerns;

use App\Events\UserSignal;
use App\Support\Contacts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;
use Wirechat\Wirechat\Models\Message;

trait MessageActions
{
    public const REACTIONS = ['👍', '❤️', '😂', '😮', '😢', '🙏'];

    #[Computed]
    public function extras(): array
    {
        $ids = collect($this->loadedMessages)->flatten(1)->filter()->pluck('id')->all();

        if (! $ids) {
            return ['reactions' => [], 'stars' => []];
        }

        $reactions = DB::table('gz_reactions')
            ->join('users', 'users.id', '=', 'gz_reactions.user_id')
            ->whereIn('message_id', $ids)
            ->orderBy('gz_reactions.updated_at')
            ->get(['message_id', 'user_id', 'emoji', 'users.name'])
            ->groupBy('message_id')
            ->map(function ($rows) {
                $mine = $rows->firstWhere('user_id', auth()->id())?->emoji;

                return [
                    'mine' => $mine,
                    'count' => $rows->count(),
                    'emojis' => $rows->pluck('emoji')->unique()->take(3)->values()->all(),
                    'people' => $rows->sortByDesc(fn ($r) => $r->user_id === auth()->id())->map(fn ($r) => ['name' => $r->user_id === auth()->id() ? 'Kamu' : $r->name, 'emoji' => $r->emoji, 'mine' => $r->user_id === auth()->id()])->values()->all(),
                ];
            })
            ->all();

        $stars = DB::table('gz_stars')->where('user_id', auth()->id())->whereIn('message_id', $ids)->pluck('message_id')->flip()->all();

        return ['reactions' => $reactions, 'stars' => $stars];
    }

    #[Computed]
    public function groupCall(): ?\App\Models\GroupCall
    {
        if (! $this->conversation->isGroup()) {
            return null;
        }

        return \App\Models\GroupCall::where('conversation_id', $this->conversation->id)
            ->where('status', 'active')
            ->withCount('joined')
            ->latest('id')
            ->first();
    }

    #[Computed]
    public function pinned(): ?Message
    {
        return Wirechat::messageModelClass()::query()
            ->where('conversation_id', $this->conversation->id)
            ->whereNotNull('pinned_at')
            ->whereNull('revoked_at')
            ->latest('pinned_at')
            ->with('attachment')
            ->first();
    }

    public function react(string $id, string $emoji): void
    {
        $message = $this->ownMessage($id, false);
        abort_unless(in_array($emoji, self::REACTIONS, true), 422);

        $current = DB::table('gz_reactions')->where('message_id', $message->id)->where('user_id', auth()->id())->value('emoji');

        if ($current === $emoji) {
            DB::table('gz_reactions')->where('message_id', $message->id)->where('user_id', auth()->id())->delete();
        } else {
            DB::table('gz_reactions')->updateOrInsert(
                ['message_id' => $message->id, 'user_id' => auth()->id()],
                ['emoji' => $emoji, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        unset($this->extras);
        $this->signalChange($message, $current === $emoji ? null : ['react' => $emoji]);
    }

    public function removeReaction(string $id): void
    {
        $message = $this->ownMessage($id, false);

        if (DB::table('gz_reactions')->where('message_id', $message->id)->where('user_id', auth()->id())->delete()) {
            unset($this->extras);
            $this->signalChange($message, null);
        }
    }

    public function toggleStar(string $id): void
    {
        $message = $this->ownMessage($id, false);
        $query = DB::table('gz_stars')->where('message_id', $message->id)->where('user_id', auth()->id());

        if ($query->exists()) {
            $query->delete();
            $this->dispatch('wirechat-toast', type: 'info', message: 'Bintang dilepas');
        } else {
            DB::table('gz_stars')->insert(['message_id' => $message->id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            $this->dispatch('wirechat-toast', type: 'success', message: 'Pesan diberi bintang');
        }

        unset($this->extras);
    }

    public function togglePin(string $id): void
    {
        $message = $this->ownMessage($id, false);

        if ($this->conversation->isGroup()) {
            abort_unless($this->conversation->participant($this->auth)?->isAdmin() || $this->conversation->group?->allowsMembersToSendMessages(), 403);
        }

        $pin = ! $message->pinned_at;

        if ($pin) {
            Wirechat::messageModelClass()::where('conversation_id', $this->conversation->id)->whereNotNull('pinned_at')->update(['pinned_at' => null]);
        }

        $message->forceFill(['pinned_at' => $pin ? now() : null])->saveQuietly();
        $this->loadedMessages = collect($this->loadedMessages)->each(fn ($group) => collect($group)->each(function ($m) use ($message) {
            if ($m && $m->id !== $message->id && $m->pinned_at) {
                $m->pinned_at = null;
            }
        }));
        $this->syncLoaded($message);
        unset($this->pinned);
        $this->signalChange($message);
    }

    public function editText(string $id, string $text): void
    {
        $message = $this->ownMessage($id, true);
        $text = trim(mb_substr($text, 0, 1700));

        abort_unless($message->type === MessageType::TEXT || $message->body !== null, 422);

        if ($text === '' || $text === $message->body) {
            return;
        }

        if ($message->created_at->lt(now()->subMinutes(15))) {
            $this->dispatch('wirechat-toast', type: 'warning', message: 'Pesan hanya bisa diedit dalam 15 menit setelah dikirim.');

            return;
        }

        $message->forceFill(['body' => $text, 'edited_at' => now()])->saveQuietly();
        $this->syncLoaded($message);
        $this->signalChange($message);
        $this->dispatch('refresh')->to('wirechat.chats');
    }

    public function forwardTargets(): array
    {
        $user = auth()->user();

        return $user->conversations()
            ->with(['group', 'participants.participantable'])
            ->latest('updated_at')
            ->take(40)
            ->get()
            ->map(function ($conversation) use ($user) {
                $peer = $conversation->participants->first(fn ($p) => ! $p->isParticipantable($user))?->participantable;
                $name = $conversation->isGroup() ? $conversation->group?->name : ($conversation->isSelf() ? $user->name.' (Kamu)' : $peer?->name);

                return [
                    'id' => (string) $conversation->id,
                    'name' => $name ?: 'Obrolan',
                    'group' => $conversation->isGroup(),
                    'avatar' => $conversation->isGroup() ? $conversation->group?->cover_url : ($conversation->isSelf() ? $user->wirechat_avatar_url : $peer?->wirechat_avatar_url),
                ];
            })
            ->values()
            ->all();
    }

    public function forward(string $id, array $targets): void
    {
        $source = $this->ownMessage($id, false);
        $source->loadMissing('attachment');
        abort_if($source->revoked_at, 422);

        $user = auth()->user();
        $sent = 0;

        foreach (array_slice(array_unique($targets), 0, 5) as $conversationId) {
            $conversation = Wirechat::conversationModelClass()::find($conversationId);
            $participant = $conversation?->participant($user);

            if (! $participant || $participant->exited_at) {
                continue;
            }

            if ($conversation->isGroup() && ! $participant->isAdmin() && ! $conversation->group?->allowsMembersToSendMessages()) {
                continue;
            }

            $copy = Wirechat::messageModelClass()::create([
                'conversation_id' => $conversation->id,
                'participant_id' => $participant->getKey(),
                'body' => $source->body,
                'type' => $source->type,
            ]);
            $copy->forceFill(['forwarded' => true])->saveQuietly();

            if ($attachment = $source->attachment) {
                $disk = Wirechat::storage()->disk();
                $path = Wirechat::storage()->attachmentsDirectory().'/fw-'.bin2hex(random_bytes(8)).'-'.$attachment->file_name;

                if (Storage::disk($disk)->exists($attachment->file_path)) {
                    Storage::disk($disk)->copy($attachment->file_path, $path);
                    $new = $copy->attachment()->make([
                        'file_path' => $path,
                        'file_name' => basename($path),
                        'original_name' => $attachment->original_name,
                        'mime_type' => $attachment->mime_type,
                        'url' => Storage::disk($disk)->url($path),
                    ]);
                    $new->forceFill(['meta' => $attachment->meta])->save();
                }
            }

            $conversation->touch();

            if ($conversation->id == $this->conversation->id) {
                \Closure::bind(fn (Message $m) => $this->pushMessage($m), $this, \Wirechat\Wirechat\Livewire\Chat\Chat::class)($copy->fresh(['attachment']));
            }

            if (! $conversation->isSelf()) {
                try {
                    broadcast(new MessageCreated($copy, $this->panel()->getId()))->toOthers();
                    NotifyParticipants::dispatch($conversation, $copy, $this->panel);
                } catch (\Throwable $e) {
                    report($e);
                }
            }

            $sent++;
        }

        $this->dispatch('refresh')->to('wirechat.chats');
        $this->dispatch('wirechat-toast', type: $sent ? 'success' : 'warning', message: $sent ? "Diteruskan ke {$sent} obrolan" : 'Tidak bisa meneruskan ke obrolan itu');
    }

    private function ownMessage(string $id, bool $mustOwn): Message
    {
        abort_unless(auth()->check(), 401);
        $this->rateLimit();

        $message = Wirechat::messageModelClass()::findOrFail(decrypt($id));

        abort_unless($message->conversation_id == $this->conversation->id, 403);
        abort_if($message->revoked_at, 422);
        abort_if($mustOwn && ! $message->ownedBy($this->auth), 403);

        return $message;
    }

    private function syncLoaded(Message $message): void
    {
        foreach (collect($this->loadedMessages) as $group) {
            foreach ($group as $loaded) {
                if ($loaded && $loaded->id === $message->id) {
                    $loaded->forceFill($message->only(['body', 'edited_at', 'pinned_at']));
                }
            }
        }
    }

    private function signalChange(Message $message, ?array $extra = null): void
    {
        foreach (Contacts::conversationUsers($this->conversation->id, auth()->user()) as $other) {
            broadcast(new UserSignal($other, 'msgchange', ['conversation' => (string) $this->conversation->id, 'message' => $message->id] + ($extra ?? [])));
        }
    }
}
