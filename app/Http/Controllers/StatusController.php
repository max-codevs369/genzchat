<?php

namespace App\Http\Controllers;

use App\Events\UserSignal;
use App\Models\Status;
use App\Models\User;
use App\Support\Contacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatusController extends Controller
{
    public const BACKGROUNDS = ['#3390ec', '#2fbf71', '#e17076', '#a695e7', '#e5a64e', '#1f2c34', '#ee7aae', '#6ec9cb'];

    public function feed(Request $request): JsonResponse
    {
        $me = $request->user();
        $ids = Contacts::ids($me)->push($me->id)->unique();

        $statuses = Status::active()->whereIn('user_id', $ids)->with('user')->orderBy('created_at')->get();
        $seen = DB::table('gz_status_views')->where('user_id', $me->id)->whereIn('status_id', $statuses->pluck('id'))->pluck('status_id')->flip();
        $views = DB::table('gz_status_views')->whereIn('status_id', $statuses->where('user_id', $me->id)->pluck('id'))
            ->selectRaw('status_id, count(*) as total')->groupBy('status_id')->pluck('total', 'status_id');

        $groups = $statuses->groupBy('user_id')->map(function ($items) use ($me, $seen, $views) {
            $user = $items->first()->user;
            $list = $items->map(fn (Status $s) => [
                'id' => $s->id,
                'type' => $s->type,
                'body' => $s->body,
                'bg' => $s->background,
                'media' => $s->media_path ? route('status.media', $s) : null,
                'at' => $s->created_at->toIso8601String(),
                'expires' => $s->expires_at->toIso8601String(),
                'time' => $this->when($s->created_at),
                'seen' => isset($seen[$s->id]),
                'views' => $user->id === $me->id ? (int) ($views[$s->id] ?? 0) : null,
            ])->values();

            return [
                'user' => ['id' => $user->id, 'name' => $user->id === $me->id ? 'Status saya' : $user->name, 'avatar' => $user->getAvatarUrl(), 'initials' => $user->initials()],
                'mine' => $user->id === $me->id,
                'items' => $list,
                'unseen' => $list->where('seen', false)->count(),
                'last' => $list->last()['at'],
            ];
        });

        $mine = $groups->get($me->id);
        $others = $groups->forget($me->id)->sortBy([['unseen', 'desc'], ['last', 'desc']])->map(fn ($g) => $g + ['allSeen' => $g['unseen'] === 0])->values();

        return response()->json([
            'me' => ['id' => $me->id, 'avatar' => $me->getAvatarUrl(), 'initials' => $me->initials()],
            'mine' => $mine,
            'others' => $others,
            'backgrounds' => self::BACKGROUNDS,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:700', 'required_without:photo'],
            'background' => ['nullable', 'in:'.implode(',', self::BACKGROUNDS)],
            'photo' => ['nullable', 'image', 'max:8192'],
        ], [
            'body.required_without' => 'Tulis sesuatu atau pilih foto dulu.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.max' => 'Foto maksimal 8 MB.',
        ]);

        $user = $request->user();
        $path = $request->file('photo')?->store('statuses', 'local');

        $status = Status::create([
            'user_id' => $user->id,
            'type' => $path ? 'photo' : 'text',
            'body' => isset($data['body']) ? trim($data['body']) : null,
            'background' => $path ? null : ($data['background'] ?? self::BACKGROUNDS[0]),
            'media_path' => $path,
            'expires_at' => now()->addDay(),
        ]);

        $this->announce($user, ['user' => $user->id]);

        return response()->json(['ok' => true, 'id' => $status->id]);
    }

    public function view(Request $request, Status $status): JsonResponse
    {
        $this->authorizeView($request->user(), $status);

        if ($status->user_id !== $request->user()->id) {
            $fresh = DB::table('gz_status_views')->insertOrIgnore([
                'status_id' => $status->id,
                'user_id' => $request->user()->id,
                'viewed_at' => now(),
            ]);

            if ($fresh) {
                broadcast(new UserSignal($status->user, 'status-view', ['status' => $status->id]));
            }
        }

        return response()->json(['ok' => true]);
    }

    public function viewers(Request $request, Status $status): JsonResponse
    {
        abort_unless($status->user_id === $request->user()->id, 403);

        return response()->json($status->viewers()->orderByPivot('viewed_at', 'desc')->get()->map(fn (User $u) => [
            'name' => $u->name,
            'avatar' => $u->getAvatarUrl(),
            'initials' => $u->initials(),
            'time' => $this->when($u->pivot->viewed_at instanceof \DateTimeInterface ? $u->pivot->viewed_at : \Illuminate\Support\Carbon::parse($u->pivot->viewed_at)),
        ]));
    }

    public function destroy(Request $request, Status $status): JsonResponse
    {
        abort_unless($status->user_id === $request->user()->id, 403);
        $id = $status->id;
        $status->delete();

        $this->announce($request->user(), ['user' => $request->user()->id, 'removed' => $id]);

        return response()->json(['ok' => true]);
    }

    public function media(Request $request, Status $status): StreamedResponse
    {
        $this->authorizeView($request->user(), $status);
        abort_unless($status->media_path && Storage::disk('local')->exists($status->media_path), 404);

        return Storage::disk('local')->response($status->media_path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    private function announce(User $user, array $payload): void
    {
        dispatch(function () use ($user, $payload) {
            $ids = Contacts::ids($user)->push($user->id)->unique();
            foreach (User::whereIn('id', $ids)->get() as $person) {
                broadcast(new UserSignal($person, 'status', $payload));
            }
        });
    }

    private function authorizeView(User $user, Status $status): void
    {
        abort_if($status->expires_at->isPast(), 404);
        abort_unless($status->user_id === $user->id || Contacts::ids($user)->contains($status->user_id), 403);
    }

    private function when($at): string
    {
        $at = \Illuminate\Support\Carbon::parse($at);

        return $at->isToday() ? 'Hari ini '.$at->format('H:i') : 'Kemarin '.$at->format('H:i');
    }
}
