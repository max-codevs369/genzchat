<?php

namespace App\Http\Controllers;

use App\Events\UserSignal;
use App\Jobs\RingGroupCall;
use App\Models\GroupCall;
use App\Models\GroupCallMember;
use App\Models\User;
use App\Notifications\GroupCallPush;
use App\Support\Contacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Enums\MessageType;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Jobs\NotifyParticipants;

class GroupCallController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'conversation' => ['required', 'string', 'max:36'],
            'video' => ['boolean'],
        ]);

        $me = $request->user();
        $conversation = Wirechat::conversationModelClass()::findOrFail($data['conversation']);
        abort_unless($conversation->isGroup() && Contacts::belongsTo($me, $conversation->id), 403);

        $active = GroupCall::where('conversation_id', $conversation->id)->where('status', 'active')->latest('id')->first();

        if ($active && $this->prune($active)->status === 'active') {
            return $this->joinCall($active, $me);
        }

        $call = DB::transaction(function () use ($conversation, $me, $data) {
            $call = GroupCall::create([
                'conversation_id' => $conversation->id,
                'starter_id' => $me->id,
                'video' => (bool) ($data['video'] ?? false),
                'status' => 'active',
            ]);

            $call->members()->create(['user_id' => $me->id, 'status' => 'joined', 'joined_at' => now(), 'seen_at' => now()]);

            foreach (Contacts::conversationUsers($conversation->id, $me) as $other) {
                $call->members()->create(['user_id' => $other->id, 'status' => 'ringing']);
            }

            return $call;
        });

        [$name, $cover] = $this->groupInfo($call);

        foreach ($call->members()->where('status', 'ringing')->with('user')->get() as $member) {
            broadcast(new UserSignal($member->user, 'gcall', $this->summary($call, $member->user)));
            $this->push($member->user, $call, 'ring', $name, $cover);
        }

        $this->announce($call);

        return response()->json($this->summary($call, $me) + ['members' => []]);
    }

    public function show(Request $request, GroupCall $call): JsonResponse
    {
        $me = $request->user();
        $member = $this->memberOrFail($call, $me);
        $this->prune($call);

        return response()->json($this->summary($call->refresh(), $me) + ['mine' => $member->fresh()->status]);
    }

    public function join(Request $request, GroupCall $call): JsonResponse
    {
        $me = $request->user();
        $this->memberOrFail($call, $me);

        if ($this->prune($call)->status !== 'active') {
            return response()->json(['message' => 'ended'], 410);
        }

        return $this->joinCall($call, $me);
    }

    public function decline(Request $request, GroupCall $call): JsonResponse
    {
        return $this->declineFor($call, $request->user());
    }

    public function declineSigned(GroupCall $call, User $user): JsonResponse
    {
        return $this->declineFor($call, $user);
    }

    public function leave(Request $request, GroupCall $call): JsonResponse
    {
        $me = $request->user();
        $member = $this->memberOrFail($call, $me);

        if ($member->status === 'joined') {
            $member->update(['status' => 'left']);
            $this->tellJoined($call, $me, 'gcall-member', ['call' => $call->id, 'user' => $me->id, 'event' => 'leave']);
        }

        $this->prune($call);

        return response()->json(['ok' => true]);
    }

    public function beat(Request $request, GroupCall $call): JsonResponse
    {
        $member = $this->memberOrFail($call, $request->user());

        if ($member->status === 'joined') {
            $member->update(['seen_at' => now()]);
        }

        $this->prune($call);

        return response()->json(['status' => $call->refresh()->status, 'mine' => $member->fresh()->status]);
    }

    public function signal(Request $request, GroupCall $call): JsonResponse
    {
        $data = $request->validate([
            'to' => ['required', 'integer'],
            'kind' => ['required', 'in:offer,answer'],
            'sdp' => ['required', 'string', 'max:60000'],
        ]);

        $me = $request->user();
        abort_unless($this->memberOrFail($call, $me)->status === 'joined', 409);

        $target = $call->members()->where('user_id', $data['to'])->where('status', 'joined')->with('user')->first();
        abort_unless($target, 404);

        $key = (string) Str::uuid();
        Cache::put('gz-gcall-signal:'.$key, ['call' => $call->id, 'from' => $me->id, 'to' => $target->user_id, 'kind' => $data['kind'], 'sdp' => $data['sdp']], now()->addMinutes(5));

        broadcast(new UserSignal($target->user, 'gcall-signal', ['call' => $call->id, 'from' => $me->id, 'kind' => $data['kind'], 'key' => $key]));

        return response()->json(['ok' => true]);
    }

    public function fetchSignal(Request $request, string $key): JsonResponse
    {
        $signal = Cache::get('gz-gcall-signal:'.$key);
        abort_unless($signal && $signal['to'] === $request->user()->id, 404);
        Cache::forget('gz-gcall-signal:'.$key);

        return response()->json($signal);
    }

    public function state(Request $request, GroupCall $call): JsonResponse
    {
        $data = $request->validate(['camera' => ['boolean'], 'mic' => ['boolean']]);
        $me = $request->user();
        abort_unless($this->memberOrFail($call, $me)->status === 'joined', 409);

        $this->tellJoined($call, $me, 'gcall-state', ['call' => $call->id, 'user' => $me->id, 'camera' => (bool) ($data['camera'] ?? true), 'mic' => (bool) ($data['mic'] ?? true)]);

        return response()->json(['ok' => true]);
    }

    private function joinCall(GroupCall $call, User $me): JsonResponse
    {
        $member = $call->members()->firstOrCreate(['user_id' => $me->id], ['status' => 'ringing']);

        if ($member->status !== 'joined') {
            if ($call->joined()->count() >= GroupCall::MAX_JOINED) {
                return response()->json(['message' => 'full'], 409);
            }

            $member->update(['status' => 'joined', 'joined_at' => now(), 'seen_at' => now()]);
            $this->tellJoined($call, $me, 'gcall-member', ['call' => $call->id, 'event' => 'join'] + $this->person($me));
        }

        $others = $call->joined()->where('user_id', '!=', $me->id)->with('user')->get()->map(fn ($m) => $this->person($m->user))->values();

        return response()->json($this->summary($call, $me) + ['members' => $others]);
    }

    private function declineFor(GroupCall $call, User $user): JsonResponse
    {
        $member = $this->memberOrFail($call, $user);

        if ($member->status === 'ringing') {
            $member->update(['status' => 'declined']);
        }

        return response()->json(['ok' => true]);
    }

    private function prune(GroupCall $call): GroupCall
    {
        if ($call->status !== 'active') {
            return $call;
        }

        $call->joined()->where('seen_at', '<', now()->subSeconds(50))->with('user')->get()->each(function (GroupCallMember $stale) use ($call) {
            $stale->update(['status' => 'left']);
            $this->tellJoined($call, $stale->user, 'gcall-member', ['call' => $call->id, 'user' => $stale->user_id, 'event' => 'leave']);
        });

        if ($call->joined()->exists()) {
            return $call;
        }

        $call->update(['status' => 'ended', 'ended_at' => now()]);
        [$name, $cover] = $this->groupInfo($call);

        $call->members()->where('status', 'ringing')->with('user')->get()->each(function (GroupCallMember $member) use ($call, $name, $cover) {
            $member->update(['status' => 'missed']);
            broadcast(new UserSignal($member->user, 'gcall-end', ['call' => $call->id]));
            $this->push($member->user, $call, 'missed', $name, $cover);
        });

        $this->log($call);
        $this->announce($call);

        return $call;
    }

    private function memberOrFail(GroupCall $call, User $user): GroupCallMember
    {
        $member = $call->member($user);

        if (! $member && Contacts::belongsTo($user, $call->conversation_id)) {
            $member = $call->members()->create(['user_id' => $user->id, 'status' => 'ringing']);
        }

        abort_unless($member, 403);

        return $member;
    }

    private function tellJoined(GroupCall $call, User $except, string $event, array $payload): void
    {
        $call->joined()->where('user_id', '!=', $except->id)->with('user')->get()
            ->each(fn (GroupCallMember $m) => broadcast(new UserSignal($m->user, $event, $payload)));
    }

    private function announce(GroupCall $call): void
    {
        foreach (Contacts::conversationUsers($call->conversation_id) as $user) {
            broadcast(new UserSignal($user, 'msgchange', ['conversation' => (string) $call->conversation_id, 'message' => 0]));
        }
    }

    private function push(User $user, GroupCall $call, string $kind, string $name, ?string $cover): void
    {
        if ($kind === 'ring') {
            RingGroupCall::dispatch($call->id, $user->id, $name, $cover);

            return;
        }

        dispatch(function () use ($user, $call, $kind, $name, $cover) {
            if (! $user->pushSubscriptions()->exists()) {
                return;
            }

            try {
                $user->notify(new GroupCallPush($call, $kind, $name, $cover));
            } catch (\Throwable $e) {
                report($e);
            }
        })->onQueue('high');
    }

    private function groupInfo(GroupCall $call): array
    {
        $group = Wirechat::conversationModelClass()::find($call->conversation_id)?->group;

        return [$group?->name ?: 'Grup', $group?->cover_url];
    }

    private function person(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'avatar' => $user->getAvatarUrl(), 'initials' => $user->initials()];
    }

    private function summary(GroupCall $call, User $viewer): array
    {
        [$name, $cover] = $this->groupInfo($call);

        return [
            'id' => $call->id,
            'video' => $call->video,
            'status' => $call->status,
            'conversation' => (string) $call->conversation_id,
            'group' => ['name' => $name, 'avatar' => $cover, 'initials' => Str::upper(Str::substr($name, 0, 1))],
            'starter' => $this->person($call->starter),
            'me' => $viewer->id,
            'joined' => $call->joined()->count(),
        ];
    }

    private function log(GroupCall $call): void
    {
        $conversation = Wirechat::conversationModelClass()::find($call->conversation_id);
        $participant = $conversation?->participant($call->starter);

        if (! $participant) {
            return;
        }

        $seconds = (int) $call->ended_at->diffInSeconds($call->created_at, true);
        $label = $call->video ? 'Panggilan video grup' : 'Panggilan suara grup';

        $message = Wirechat::messageModelClass()::make([
            'conversation_id' => $conversation->id,
            'participant_id' => $participant->getKey(),
            'body' => $label.' · '.gmdate($seconds >= 3600 ? 'G:i:s' : 'i:s', $seconds),
            'type' => MessageType::TEXT,
        ]);
        $message->forceFill(['kind' => 'call-quiet', 'data' => json_encode(['call' => $call->id, 'video' => $call->video, 'status' => 'ended', 'group' => true])]);
        $message->save();
        $conversation->touch();

        try {
            broadcast(new MessageCreated($message, Wirechat::getPanel('chats')->getId()));
            NotifyParticipants::dispatch($conversation, $message, Wirechat::getPanel('chats')->getId());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
