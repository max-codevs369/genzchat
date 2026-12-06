<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use NotificationChannels\WebPush\PushSubscription;

class PushController extends Controller
{
    public function key(): JsonResponse
    {
        return response()->json(['key' => config('webpush.vapid.public_key')]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $request->user()->updatePushSubscription($data['endpoint'], $data['keys']['p256dh'], $data['keys']['auth'], $data['encoding'] ?? 'aes128gcm');

        return response()->json(['ok' => true]);
    }

    public function renew(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $old = $request->validate(['old_endpoint' => ['required', 'string', 'max:500']])['old_endpoint'];
        $subscription = PushSubscription::findByEndpoint($old);

        if (! $subscription) {
            return response()->json(['ok' => false], 404);
        }

        PushSubscription::where('endpoint', $data['endpoint'])->whereKeyNot($subscription->getKey())->delete();
        $subscription->update([
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
        ]);

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $endpoint = $request->validate(['endpoint' => ['required', 'string', 'max:500']])['endpoint'];
        $request->user()->deletePushSubscription($endpoint);

        return response()->json(['ok' => true]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'endpoint' => ['required', 'url', 'starts_with:https://', 'max:500'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'encoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ]);
    }
}
