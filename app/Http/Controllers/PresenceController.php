<?php

namespace App\Http\Controllers;

use App\Events\UserSignal;
use App\Support\Contacts;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PresenceController extends Controller
{
    public function ping(Request $request): JsonResponse
    {
        $request->user()->forceFill(['last_seen_at' => now()])->saveQuietly();

        return response()->json(['ok' => true]);
    }

    public function typing(Request $request): JsonResponse
    {
        $data = $request->validate([
            'conversation' => ['required', 'string', 'max:36'],
            'state' => ['nullable', 'in:typing,recording,stop'],
        ]);

        $user = $request->user();
        abort_unless(Contacts::belongsTo($user, $data['conversation']), 403);

        foreach (Contacts::conversationUsers($data['conversation'], $user) as $other) {
            broadcast(new UserSignal($other, 'typing', [
                'conversation' => $data['conversation'],
                'user' => $user->id,
                'name' => strtok($user->name, ' '),
                'state' => $data['state'] ?? 'typing',
            ]));
        }

        return response()->json(['ok' => true]);
    }
}
