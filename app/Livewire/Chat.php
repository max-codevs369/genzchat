<?php

namespace App\Livewire;

use App\Support\Receipts;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Chat as BaseChat;
use Wirechat\Wirechat\Models\Message;

class Chat extends BaseChat
{
    use Concerns\MessageActions;

    public $voice;

    #[Computed]
    public function receipts(): array
    {
        return $this->authParticipant ? Receipts::state($this->conversation->id, $this->authParticipant->getKey()) : ['d' => null, 'r' => null];
    }

    public function appendNewMessage($event)
    {
        if ($event['message']['conversation_id'] != $this->conversation->id) {
            return null;
        }

        $this->dispatch('scroll-bottom');

        $newMessage = Wirechat::messageModelClass()::find($event['message']['id']);

        if (! $newMessage || ($newMessage->participant?->isParticipantable(auth()->user()) && ! str_starts_with((string) $newMessage->kind, 'call'))) {
            return null;
        }

        if (collect($this->loadedMessages)->flatten(1)->contains(fn ($m) => $m && $m->id === $newMessage->id)) {
            return null;
        }

        $this->append($newMessage);

        if ($this->authParticipant) {
            Receipts::markDelivered($this->authParticipant->fresh());
        }

        $this->dispatch('gz-arrived');
        $this->dispatch('refresh')->to('wirechat.chats');
    }

    public function sendText(string $text)
    {
        $this->body = mb_substr($text, 0, 1700);

        return $this->sendMessage();
    }

    public function deleteForEveryone(string $id): void
    {
        abort_unless(auth()->check(), 401);

        $messageId = decrypt($id);
        $message = collect($this->loadedMessages)->flatten(1)->first(fn ($m) => $m && $m->id == $messageId)
            ?? Wirechat::messageModelClass()::findOrFail($messageId);
        $message->loadMissing('attachment');
        $isAdmin = $this->conversation->isGroup() && $this->conversation->participant($this->auth)?->isAdmin();

        abort_unless($message->conversation_id == $this->conversation->id, 403);
        abort_unless($message->ownedBy($this->auth) || $isAdmin, 403);

        if ($message->revoked_at) {
            return;
        }

        $message->attachment?->delete();
        $message->forceFill(['body' => null, 'type' => MessageType::TEXT, 'revoked_at' => now()])->save();
        $message->unsetRelation('attachment');

        $this->dispatch('refresh')->to('wirechat.chats');

        $event = new \Wirechat\Wirechat\Events\MessageDeleted($message, $this->panel()->getId());
        $event->dontBroadcastToCurrentUser();
        dispatch(new \Illuminate\Broadcasting\BroadcastEvent($event));
    }

    public function removeDeletedMessage($event)
    {
        if (($event['message']['conversation_id'] ?? null) != $this->conversation->id) {
            return null;
        }

        if (Wirechat::messageModelClass()::whereKey($event['message']['id'])->whereNotNull('revoked_at')->exists()) {
            $this->dispatch('refresh')->to('wirechat.chats');

            return null;
        }

        return parent::removeDeletedMessage($event);
    }

    public function markSeen(): void
    {
        if (! $this->conversation || ! $this->authParticipant) {
            return;
        }

        $this->conversation->markAsRead();
        $this->dispatch('refresh')->to('wirechat.chats');
        $this->skipRender();
    }

    public function sendVoice($duration = 0, $peaks = []): void
    {
        abort_unless(auth()->check(), 401);
        $this->rateLimit();

        try {
            $this->validate([
                'voice' => 'required|file|max:12288|mimetypes:audio/webm,video/webm,audio/ogg,application/ogg,audio/mp4,video/mp4,audio/mpeg,audio/aac,audio/x-m4a,audio/wav,audio/x-wav',
            ], [
                'voice.mimetypes' => 'Format rekaman tidak didukung.',
                'voice.max' => 'Rekaman terlalu panjang.',
            ]);
        } catch (ValidationException $e) {
            $this->reset('voice');
            $this->dispatch('wirechat-toast', type: 'warning', message: collect($e->errors())->flatten()->first());

            return;
        }

        $disk = Wirechat::storage()->disk();
        $extension = match (true) {
            str_contains((string) $this->voice->getMimeType(), 'ogg') => 'ogg',
            str_contains((string) $this->voice->getMimeType(), 'mp4'), str_contains((string) $this->voice->getMimeType(), 'm4a') => 'm4a',
            str_contains((string) $this->voice->getMimeType(), 'mpeg') => 'mp3',
            str_contains((string) $this->voice->getMimeType(), 'wav') => 'wav',
            default => 'webm',
        };
        $path = $this->voice->storeAs(Wirechat::storage()->attachmentsDirectory(), 'voice-'.bin2hex(random_bytes(12)).'.'.$extension, $disk);
        $mime = preg_replace('#^(video|application)/#', 'audio/', (string) $this->voice->getMimeType());

        $peaks = collect(is_array($peaks) ? $peaks : [])->take(64)->map(fn ($v) => max(0, min(100, (int) $v)))->values()->all();

        $this->storeAttachmentMessage($path, $mime, 'Pesan suara.'.$extension, Storage::disk($disk)->url($path), [
            'kind' => 'voice',
            'duration' => max(1, min(600, (int) $duration)),
            'peaks' => $peaks,
        ]);

        $this->reset('voice');
    }

    public function sendSticker(string $key): void
    {
        abort_unless(auth()->check(), 401);
        abort_unless(array_key_exists($key, config('stickers')), 422);
        $this->rateLimit();

        $disk = Wirechat::storage()->disk();
        $path = Wirechat::storage()->attachmentsDirectory().'/sticker-'.$key.'-'.bin2hex(random_bytes(6)).'.svg';
        Storage::disk($disk)->put($path, file_get_contents(public_path("stickers/{$key}.svg")), 'public');

        $this->storeAttachmentMessage($path, 'image/svg+xml', config("stickers.{$key}").'.svg', Storage::disk($disk)->url($path), [
            'kind' => 'sticker',
            'key' => $key,
        ]);
    }

    private function storeAttachmentMessage(string $path, string $mime, string $name, string $url, array $meta): void
    {
        $message = Wirechat::messageModelClass()::create([
            'reply_id' => $this->replyMessage?->id,
            'conversation_id' => $this->conversation->id,
            'participant_id' => $this->authParticipant->getKey(),
            'type' => MessageType::ATTACHMENT,
        ]);

        $attachment = $message->attachment()->make([
            'file_path' => $path,
            'file_name' => basename($path),
            'original_name' => $name,
            'mime_type' => $mime,
            'url' => $url,
        ]);
        $attachment->forceFill(['meta' => json_encode($meta)])->save();

        $message->setRelation('attachment', $attachment);

        $this->append($message);
        $this->conversation->touch();
        $this->dispatchMessageCreatedEvent($message);
        $this->dispatch('refresh')->to('wirechat.chats');
        $this->dispatch('scroll-bottom');
        $this->removeReply();
    }

    private function append(Message $message): void
    {
        \Closure::bind(fn (Message $m) => $this->pushMessage($m), $this, BaseChat::class)($message);
    }
}
