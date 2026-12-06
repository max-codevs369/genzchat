<?php

namespace Tests\Feature;

use App\Jobs\SendMessagePush;
use App\Models\User;
use App\Notifications\NewMessagePush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function subscription(string $endpoint = 'https://fcm.googleapis.com/fcm/send/abc'): array
    {
        return ['endpoint' => $endpoint, 'keys' => ['p256dh' => 'BPublicKey', 'auth' => 'authToken'], 'encoding' => 'aes128gcm'];
    }

    public function test_guests_cannot_subscribe(): void
    {
        $this->postJson('/push/subscribe', $this->subscription())->assertUnauthorized();
    }

    public function test_a_user_can_subscribe_and_unsubscribe(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/push/subscribe', $this->subscription())->assertOk();
        $this->assertSame(1, $user->pushSubscriptions()->count());

        $this->actingAs($user)->postJson('/push/unsubscribe', ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertOk();
        $this->assertSame(0, $user->pushSubscriptions()->count());
    }

    public function test_non_https_endpoints_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/push/subscribe', $this->subscription('http://evil.test/x'))->assertUnprocessable();
    }

    public function test_a_rotated_subscription_is_renewed(): void
    {
        $user = User::factory()->create();
        $user->updatePushSubscription('https://fcm.googleapis.com/fcm/send/old', 'k', 'a');

        $this->postJson('/push/renew', ['old_endpoint' => 'https://fcm.googleapis.com/fcm/send/old'] + $this->subscription('https://fcm.googleapis.com/fcm/send/new'))->assertOk();

        $this->assertSame(['https://fcm.googleapis.com/fcm/send/new'], $user->pushSubscriptions()->pluck('endpoint')->all());
    }

    public function test_a_new_message_notifies_the_other_participant_only(): void
    {
        Notification::fake();
        $andi = User::factory()->create(['name' => 'Andi']);
        $sari = User::factory()->create(['name' => 'Sari']);
        $andi->updatePushSubscription('https://fcm.googleapis.com/fcm/send/andi', 'k', 'a');
        $sari->updatePushSubscription('https://fcm.googleapis.com/fcm/send/sari', 'k', 'a');

        $message = $andi->sendMessageTo($sari, 'Halo Sari');
        (new SendMessagePush($message->id))->handle();

        Notification::assertSentTo($sari, NewMessagePush::class, function (NewMessagePush $notification) use ($sari) {
            $payload = $notification->toWebPush($sari, $notification)->toArray();

            return $payload['title'] === 'Andi' && $payload['body'] === 'Halo Sari' && str_contains($payload['data']['url'], '/chats/');
        });
        Notification::assertNotSentTo($andi, NewMessagePush::class);
    }
}
