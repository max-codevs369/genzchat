<?php

namespace App\Http\Controllers;

use App\Events\UserSignal;
use App\Jobs\RingCall;
use App\Models\Call;
use App\Models\User;
use App\Notifications\CallPush;
use App\Support\Contacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;

class CallController extends Controller
{
    public function ice(Request $request): JsonResponse
    {
        $servers = [['urls' => ['stun:stun.l.google.com:19302', 'stun:stun1.l.google.com:19302']]];
        $ttl = max(600, (int) config('services.turn.ttl'));

        if ($url = config('services.turn.url')) {
            $username = config('services.turn.username');
            $credential = config('services.turn.credential');

            if ($secret = config('services.turn.secret')) {
                $username = (time() + $ttl).':'.$request->user()->id;
                $credential = base64_encode(hash_hmac('sha1', $username, $secret, true));
            }

            $servers[] = array_filter([
                'urls' => array_map('trim', explode(',', $url)),
                'username' => $username,
                'credential' => $credential,
            ]);
        }

        return response()->json(['iceServers' => $servers, 'ttl' => $ttl])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'conversation' => ['required', 'string', 'max:36'],
            'video' => ['boolean'],
            'offer' => ['required', 'string', 'max:60000'],
        ]);

        $me = $request->user();
        $conversation = Wirechat::conversationModelClass()::findOrFail($data['conversation']);
        abort_unless($conversation->isPrivate() && Contacts::belongsTo($me, $conversation->id), 403);

        $callee = Contacts::conversationUsers($conversation->id, $me)->first();
        abort_unless($callee, 422);

        $this->expireStale();

        $busy = Call::whereIn('status', ['ringing', 'active'])
            ->where(fn ($q) => $q->whereIn('caller_id', [$callee->id, $me->id])->orWhereIn('callee_id', [$callee->id, $me->id]))
            ->exists();

        if ($busy) {
            return response()->json(['message' => 'busy'], 409);
        }

        $call = Call::create([
            'conversation_id' => $conversation->id,
            'caller_id' => $me->id,
            'callee_id' => $callee->id,
            'video' => (bool) ($data['video'] ?? false),
            'status' => 'ringing',
            'offer' => $data['offer'],
        ]);

        broadcast(new UserSignal($callee, 'call', $this->summary($call, $me)));

        $this->push($callee, $call, 'ring');

        return response()->json(['id' => $call->id]);
    }

    public function show(Request $request, Call $call): JsonResponse
    {
        $me = $request->user();
        abort_unless(in_array($me->id, [$call->caller_id, $call->callee_id], true), 403);

        $this->expireStale();
        $call->refresh();

        return response()->json($this->summary($call, $call->other($me)) + [
            'status' => $call->status,
            'incoming' => $me->id === $call->callee_id,
            'offer' => $me->id === $call->callee_id ? $call->offer : null,
            'answer' => $me->id === $call->caller_id ? $call->answer : null,
        ]);
    }

    public function answer(Request $request, Call $call): JsonResponse
    {
        abort_unless($request->user()->id === $call->callee_id, 403);
        $data = $request->validate(['answer' => ['required', 'string', 'max:60000']]);

        if ($call->status !== 'ringing') {
            return response()->json(['message' => 'gone'], 410);
        }

        $call->update(['status' => 'active', 'answer' => $data['answer'], 'answered_at' => now()]);
        broadcast(new UserSignal($call->caller, 'call-answer', ['id' => $call->id]));

        return response()->json(['ok' => true]);
    }

    public function end(Request $request, Call $call): JsonResponse
    {
        $me = $request->user();
        abort_unless(in_array($me->id, [$call->caller_id, $call->callee_id], true), 403);
        $data = $request->validate(['reason' => ['required', 'in:declined,cancelled,ended,missed,busy,failed']]);

        if (! in_array($call->status, ['ringing', 'active'], true)) {
            return response()->json(['ok' => true]);
        }

        $reason = match (true) {
            $call->status === 'active' => 'ended',
            $data['reason'] === 'ended' => $me->id === $call->caller_id ? 'cancelled' : 'declined',
            default => $data['reason'],
        };

        $call->update(['status' => $reason, 'ended_at' => now()]);
        broadcast(new UserSignal($call->other($me), 'call-end', ['id' => $call->id, 'reason' => $reason]));
        $this->log($call);

        return response()->json(['ok' => true, 'reason' => $reason]);
    }

    public function ringing(Request $request, Call $call): JsonResponse
    {
        return $this->markRinging($call, $request->user());
    }

    public function ringingSigned(Call $call, User $user): JsonResponse
    {
        return $this->markRinging($call, $user);
    }

    private function markRinging(Call $call, User $user): JsonResponse
    {
        abort_unless($user->id === $call->callee_id, 403);

        if ($call->status === 'ringing' && Cache::add('gz-call-ringing:'.$call->id, true, 120)) {
            broadcast(new UserSignal($call->caller, 'call-ringing', ['id' => $call->id]));
        }

        return response()->json(['ok' => true]);
    }

    public function decline(Call $call, User $user): JsonResponse
    {
        abort_unless($user->id === $call->callee_id, 403);

        if ($call->status === 'ringing') {
            $call->update(['status' => 'declined', 'ended_at' => now()]);
            broadcast(new UserSignal($call->caller, 'call-end', ['id' => $call->id, 'reason' => 'declined']));
            $this->log($call);
        }

        return response()->json(['ok' => true]);
    }

    private function push(User $user, Call $call, string $kind): void
    {
        if ($kind === 'ring') {
            RingCall::dispatch($call->id, $user->id);

            return;
        }

        dispatch(function () use ($user, $call, $kind) {
            if (! $user->pushSubscriptions()->exists()) {
                return;
            }

            try {
                $user->notify(new CallPush($call, $kind));
            } catch (\Throwable $e) {
                report($e);
            }
        })->onQueue('high');
    }

    private function summary(Call $call, User $peer): array
    {
        return [
            'id' => $call->id,
            'video' => $call->video,
            'conversation' => (string) $call->conversation_id,
            'peer' => ['id' => $peer->id, 'name' => $peer->name, 'avatar' => $peer->getAvatarUrl(), 'initials' => $peer->initials()],
        ];
    }

    private function expireStale(): void
    {
        Call::where('status', 'ringing')->where('created_at', '<', now()->subSeconds(60))->get()->each(function (Call $call) {
            $call->update(['status' => 'missed', 'ended_at' => now()]);
            $this->log($call);
        });
    }

    private function log(Call $call): void
    {
        $conversation = Wirechat::conversationModelClass()::find($call->conversation_id);
        $participant = $conversation?->participant($call->caller);

        if (! $participant) {
            return;
        }

        $kind = $call->video ? 'Panggilan video' : 'Panggilan suara';
        $body = match ($call->status) {
            'ended' => $kind.' · '.gmdate($call->ended_at->diffInSeconds($call->answered_at, true) >= 3600 ? 'G:i:s' : 'i:s', (int) $call->ended_at->diffInSeconds($call->answered_at, true)),
            'declined' => $kind.' ditolak',
            'busy' => $kind.' · sedang sibuk',
            'failed' => $kind.' gagal tersambung',
            default => $kind.' tak terjawab',
        };

        $message = Wirechat::messageModelClass()::make([
            'conversation_id' => $conversation->id,
            'participant_id' => $participant->getKey(),
            'body' => $body,
            'type' => \Wirechat\Wirechat\Enums\MessageType::TEXT,
        ]);
        $message->forceFill(['kind' => 'call-quiet', 'data' => json_encode(['call' => $call->id, 'video' => $call->video, 'status' => $call->status])]);
        $message->save();
        $conversation->touch();

        if (in_array($call->status, ['missed', 'cancelled'], true)) {
            $this->push($call->callee, $call, 'missed');
        }

        try {
            broadcast(new MessageCreated($message, Wirechat::getPanel('chats')->getId()));
            NotifyParticipants::dispatch($conversation, $message, Wirechat::getPanel('chats')->getId());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
