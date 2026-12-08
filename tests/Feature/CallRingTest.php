<?php

namespace Tests\Feature;

use App\Events\UserSignal;
use App\Jobs\RingCall;
use App\Models\Call;
use App\Models\User;
use App\Notifications\CallPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Minishlink\WebPush\MessageSentReport;
use NotificationChannels\WebPush\Events\NotificationFailed;
use NotificationChannels\WebPush\WebPushMessage;
use Tests\TestCase;

class CallRingTest extends TestCase
{
    use RefreshDatabase;

    private function pair(): array
    {
        $ana = User::factory()->create(['name' => 'Ana']);
        $bima = User::factory()->create(['name' => 'Bima']);
        $bima->updatePushSubscription('https://fcm.googleapis.com/fcm/send/bima', 'k', 'a');
        $conversation = $ana->sendMessageTo($bima, 'hai')->conversation;

        return [$ana, $bima, $conversation];
    }

    public function test_a_closed_app_keeps_ringing_until_the_call_is_picked_up(): void
    {
        Notification::fake();
        [$ana, $bima, $conversation] = $this->pair();

        $this->actingAs($ana)->postJson('/call', ['conversation' => $conversation->id, 'offer' => 'v=0'])->assertOk();

        Notification::assertSentToTimes($bima, CallPush::class, RingCall::ROUNDS);
        Notification::assertSentTo($bima, CallPush::class, function (CallPush $push) use ($bima) {
            $message = $push->toWebPush($bima, $push);

            return str_contains($message->toArray()['data']['ack'], '/ringing/'.$bima->id) && $message->getOptions()['urgency'] === 'high';
        });
    }

    public function test_ringing_stops_once_the_call_is_no_longer_ringing(): void
    {
        Notification::fake();
        [$ana, $bima, $conversation] = $this->pair();
        $call = Call::create(['conversation_id' => $conversation->id, 'caller_id' => $ana->id, 'callee_id' => $bima->id, 'video' => false, 'status' => 'active', 'offer' => 'v=0']);

        (new RingCall($call->id, $bima->id, 1))->handle();

        Notification::assertNotSentTo($bima, CallPush::class);
    }

    public function test_the_caller_hears_that_the_phone_is_ringing_once(): void
    {
        [$ana, $bima, $conversation] = $this->pair();
        $call = Call::create(['conversation_id' => $conversation->id, 'caller_id' => $ana->id, 'callee_id' => $bima->id, 'video' => false, 'status' => 'ringing', 'offer' => 'v=0']);
        Event::fake([UserSignal::class]);

        $signed = URL::temporarySignedRoute('call.ringing', now()->addMinutes(2), ['call' => $call->id, 'user' => $bima->id]);
        $this->postJson($signed)->assertOk();
        $this->actingAs($bima)->postJson("/call/{$call->id}/ringing")->assertOk();

        Event::assertDispatchedTimes(UserSignal::class, 1);
        Event::assertDispatched(UserSignal::class, fn (UserSignal $e) => $e->name === 'call-ringing' && $e->recipient->is($ana) && $e->payload['id'] === $call->id);
    }

    public function test_only_the_callee_can_confirm_ringing(): void
    {
        [$ana, $bima, $conversation] = $this->pair();
        $call = Call::create(['conversation_id' => $conversation->id, 'caller_id' => $ana->id, 'callee_id' => $bima->id, 'video' => false, 'status' => 'ringing', 'offer' => 'v=0']);

        $this->actingAs($ana)->postJson("/call/{$call->id}/ringing")->assertForbidden();
        $this->postJson("/call/{$call->id}/ringing/{$bima->id}")->assertForbidden();
    }

    public function test_rejected_pushes_are_logged(): void
    {
        [, $bima] = $this->pair();
        Log::spy();
        $report = new MessageSentReport(new \GuzzleHttp\Psr7\Request('POST', 'https://fcm.googleapis.com/fcm/send/bima'), new \GuzzleHttp\Psr7\Response(403), false, 'invalid VAPID');

        event(new NotificationFailed($report, $bima->pushSubscriptions()->first(), new WebPushMessage));

        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context) => $message === 'push: gagal terkirim' && $context['status'] === 403 && $context['user'] === $bima->id && $context['host'] === 'fcm.googleapis.com');
    }
}
