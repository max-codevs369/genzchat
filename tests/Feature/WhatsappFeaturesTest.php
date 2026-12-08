<?php

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\Call;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use App\Notifications\CallPush;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use Wirechat\Wirechat\Models\Message;

class WhatsappFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function pair(): array
    {
        $andi = User::factory()->create(['name' => 'Andi']);
        $sari = User::factory()->create(['name' => 'Sari']);
        $message = $andi->sendMessageTo($sari, 'Nanti malam jadi?');

        return [$andi, $sari, $message];
    }

    public function test_typing_is_only_allowed_inside_your_own_conversation(): void
    {
        [$andi, $sari, $message] = $this->pair();
        $stranger = User::factory()->create();

        $this->actingAs($sari)->postJson('/presence/typing', ['conversation' => $message->conversation_id])->assertOk();
        $this->actingAs($stranger)->postJson('/presence/typing', ['conversation' => $message->conversation_id])->assertForbidden();
    }

    public function test_presence_ping_records_last_seen(): void
    {
        [$andi] = $this->pair();

        $this->actingAs($andi)->postJson('/presence/ping')->assertOk();

        $this->assertNotNull($andi->fresh()->last_seen_at);
    }

    public function test_send_text_creates_the_message(): void
    {
        [$andi, $sari, $message] = $this->pair();

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('sendText', 'Jadi dong')
            ->assertSee('Jadi dong');

        $this->assertDatabaseHas('wirechat_messages', ['conversation_id' => $message->conversation_id, 'body' => 'Jadi dong']);
    }

    public function test_reacting_twice_with_the_same_emoji_removes_it(): void
    {
        [$andi, $sari, $message] = $this->pair();
        $chat = Livewire::actingAs($sari)->test(Chat::class, ['conversation' => $message->conversation_id]);

        $chat->call('react', encrypt($message->id), '❤️')->assertSee('❤️');
        $this->assertDatabaseHas('gz_reactions', ['message_id' => $message->id, 'user_id' => $sari->id, 'emoji' => '❤️']);

        $chat->call('react', encrypt($message->id), '😂');
        $this->assertSame(1, DB::table('gz_reactions')->where('message_id', $message->id)->count());

        $chat->call('react', encrypt($message->id), '😂');
        $this->assertDatabaseMissing('gz_reactions', ['message_id' => $message->id]);

        $chat->call('react', encrypt($message->id), '🍕')->assertStatus(422);
    }

    public function test_you_can_remove_only_your_own_reaction(): void
    {
        [$andi, $sari, $message] = $this->pair();
        DB::table('gz_reactions')->insert([
            ['message_id' => $message->id, 'user_id' => $andi->id, 'emoji' => '❤️', 'created_at' => now(), 'updated_at' => now()],
            ['message_id' => $message->id, 'user_id' => $sari->id, 'emoji' => '👍', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $chat = Livewire::actingAs($sari)->test(Chat::class, ['conversation' => $message->conversation_id]);
        $people = $chat->instance()->extras['reactions'][$message->id]['people'];
        $this->assertSame(['Kamu', true], [$people[0]['name'], $people[0]['mine']]);
        $this->assertFalse($people[1]['mine']);

        $chat->call('removeReaction', encrypt($message->id))->call('removeReaction', encrypt($message->id));

        $this->assertSame(['❤️'], DB::table('gz_reactions')->where('message_id', $message->id)->pluck('emoji')->all());
    }

    public function test_only_the_sender_can_edit_and_only_within_fifteen_minutes(): void
    {
        [$andi, $sari, $message] = $this->pair();

        Livewire::actingAs($sari)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('editText', encrypt($message->id), 'Diubah orang lain')
            ->assertForbidden();

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('editText', encrypt($message->id), 'Nanti malam jadi kan?')
            ->assertSee('diedit');

        $this->assertSame('Nanti malam jadi kan?', $message->fresh()->body);
        $this->assertNotNull($message->fresh()->edited_at);

        $this->travel(16)->minutes();
        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('editText', encrypt($message->id), 'Telat');
        $this->assertSame('Nanti malam jadi kan?', $message->fresh()->body);
    }

    public function test_pin_and_star(): void
    {
        [$andi, $sari, $message] = $this->pair();
        $chat = Livewire::actingAs($sari)->test(Chat::class, ['conversation' => $message->conversation_id]);

        $chat->call('togglePin', encrypt($message->id))->assertSee('Pesan disematkan');
        $this->assertNotNull($message->fresh()->pinned_at);

        $chat->call('toggleStar', encrypt($message->id));
        $this->assertDatabaseHas('gz_stars', ['message_id' => $message->id, 'user_id' => $sari->id]);

        $chat->call('togglePin', encrypt($message->id))->assertDontSee('Pesan disematkan');
        $chat->call('toggleStar', encrypt($message->id));
        $this->assertDatabaseMissing('gz_stars', ['message_id' => $message->id]);
    }

    public function test_forwarding_copies_the_message_into_another_chat(): void
    {
        [$andi, $sari, $message] = $this->pair();
        $budi = User::factory()->create(['name' => 'Budi']);
        $other = $andi->sendMessageTo($budi, 'Halo Budi');

        Livewire::actingAs($sari)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('forward', encrypt($message->id), [(string) $other->conversation_id])
            ->assertDispatched('wirechat-toast', type: 'warning');

        Livewire::actingAs($andi)->test(Chat::class, ['conversation' => $message->conversation_id])
            ->call('forward', encrypt($message->id), [(string) $other->conversation_id]);

        $copy = Message::where('conversation_id', $other->conversation_id)->latest('id')->first();
        $this->assertSame('Nanti malam jadi?', $copy->body);
        $this->assertTrue((bool) $copy->forwarded);
    }

    public function test_statuses_are_visible_to_contacts_only_and_expire(): void
    {
        Storage::fake('local');
        [$andi, $sari] = $this->pair();
        $stranger = User::factory()->create();

        $this->actingAs($andi)->postJson('/status', ['body' => 'Lagi di jalan', 'background' => '#3390ec'])->assertOk();
        $this->actingAs($andi)->post('/status', ['photo' => UploadedFile::fake()->image('sore.jpg')], ['Accept' => 'application/json'])->assertOk();

        $feed = $this->actingAs($sari)->getJson('/status/feed')->assertOk()->json();
        $this->assertCount(2, $feed['others'][0]['items']);
        $this->assertSame(2, $feed['others'][0]['unseen']);

        $photo = Status::where('type', 'photo')->first();
        $this->actingAs($sari)->get("/status/{$photo->id}/media")->assertOk();
        $this->actingAs($stranger)->get("/status/{$photo->id}/media")->assertForbidden();
        $this->assertSame([], $this->actingAs($stranger)->getJson('/status/feed')->json('others'));

        $this->actingAs($sari)->postJson("/status/{$photo->id}/view")->assertOk();
        $this->actingAs($sari)->postJson("/status/{$photo->id}/view")->assertOk();
        $this->assertSame(1, DB::table('gz_status_views')->count());
        $this->actingAs($andi)->getJson("/status/{$photo->id}/viewers")->assertOk()->assertJsonPath('0.name', 'Sari');
        $this->actingAs($sari)->getJson("/status/{$photo->id}/viewers")->assertForbidden();

        $this->travel(25)->hours();
        $this->assertSame([], $this->actingAs($sari)->getJson('/status/feed')->json('others'));
        $this->artisan('statuses:prune')->assertSuccessful();
        $this->assertSame(0, Status::count());
        Storage::disk('local')->assertMissing($photo->media_path);
    }

    public function test_call_flow_from_ringing_to_ended_writes_a_call_log(): void
    {
        $this->freezeSecond();
        [$andi, $sari, $message] = $this->pair();

        $id = $this->actingAs($andi)->postJson('/call', ['conversation' => $message->conversation_id, 'video' => true, 'offer' => "v=0\r\n"])->assertOk()->json('id');

        $this->actingAs($andi)->postJson('/call', ['conversation' => $message->conversation_id, 'offer' => "v=0\r\n"])->assertStatus(409);

        $this->actingAs($sari)->getJson("/call/{$id}")->assertOk()->assertJsonPath('incoming', true)->assertJsonPath('offer', 'v=0');
        $this->actingAs($andi)->postJson("/call/{$id}/answer", ['answer' => 'x'])->assertForbidden();
        $this->actingAs($sari)->postJson("/call/{$id}/answer", ['answer' => "v=0\r\n"])->assertOk();
        $this->actingAs($andi)->getJson("/call/{$id}")->assertJsonPath('answer', 'v=0')->assertJsonPath('status', 'active');

        $this->travel(75)->seconds();
        $this->actingAs($sari)->postJson("/call/{$id}/end", ['reason' => 'ended'])->assertOk()->assertJsonPath('reason', 'ended');

        $log = Message::where('conversation_id', $message->conversation_id)->latest('id')->first();
        $this->assertSame('Panggilan video · 01:15', $log->body);
        $this->assertSame('call-quiet', $log->kind);
    }

    public function test_unanswered_calls_become_missed(): void
    {
        [$andi, $sari, $message] = $this->pair();
        $stranger = User::factory()->create();

        $id = $this->actingAs($andi)->postJson('/call', ['conversation' => $message->conversation_id, 'offer' => 'v=0'])->json('id');
        $this->actingAs($stranger)->getJson("/call/{$id}")->assertForbidden();

        $this->travel(2)->minutes();
        $this->actingAs($sari)->getJson("/call/{$id}")->assertJsonPath('status', 'missed');

        $this->assertSame('missed', Call::find($id)->status);
        $this->assertSame('Panggilan suara tak terjawab', Message::where('conversation_id', $message->conversation_id)->latest('id')->value('body'));
    }

    public function test_incoming_call_push_has_answer_and_decline_buttons(): void
    {
        Notification::fake();
        [$andi, $sari, $message] = $this->pair();
        $sari->updatePushSubscription('https://fcm.googleapis.com/fcm/send/abc', 'key', 'token');

        $id = $this->actingAs($andi)->postJson('/call', ['conversation' => $message->conversation_id, 'video' => true, 'offer' => 'v=0'])->json('id');

        Notification::assertSentTo($sari, CallPush::class, function (CallPush $push) use ($sari, $id) {
            $payload = $push->toWebPush($sari, $push)->toArray();

            return $payload['requireInteraction'] === true
                && collect($payload['actions'])->pluck('action')->all() === ['decline', 'answer']
                && $payload['tag'] === 'call-'.$id
                && $payload['data']['kind'] === 'call'
                && str_contains($payload['data']['url'], '?call='.$id)
                && $payload['body'] === 'Panggilan video masuk…';
        });
        Notification::assertNotSentTo($andi, CallPush::class);
    }

    public function test_decline_from_the_notification_needs_a_valid_signature(): void
    {
        Notification::fake();
        [$andi, $sari, $message] = $this->pair();
        $id = $this->actingAs($andi)->postJson('/call', ['conversation' => $message->conversation_id, 'offer' => 'v=0'])->json('id');

        $this->postJson("/call/{$id}/decline/{$sari->id}")->assertForbidden();
        $this->postJson(URL::temporarySignedRoute('call.decline', now()->addMinutes(5), ['call' => $id, 'user' => $andi->id]))->assertForbidden();

        $this->postJson(URL::temporarySignedRoute('call.decline', now()->addMinutes(5), ['call' => $id, 'user' => $sari->id]))->assertOk();

        $this->assertSame('declined', Call::find($id)->status);
        $this->assertSame('Panggilan suara ditolak', Message::where('conversation_id', $message->conversation_id)->latest('id')->value('body'));
    }

    public function test_a_missed_call_replaces_the_ringing_notification(): void
    {
        Notification::fake();
        [$andi, $sari, $message] = $this->pair();
        $sari->updatePushSubscription('https://fcm.googleapis.com/fcm/send/abc', 'key', 'token');

        $id = $this->actingAs($andi)->postJson('/call', ['conversation' => $message->conversation_id, 'offer' => 'v=0'])->json('id');
        $this->actingAs($andi)->postJson("/call/{$id}/end", ['reason' => 'ended'])->assertJsonPath('reason', 'cancelled');

        Notification::assertSentToTimes($sari, CallPush::class, \App\Jobs\RingCall::ROUNDS + 1);
        Notification::assertSentTo($sari, CallPush::class, function (CallPush $push) use ($sari, $id) {
            $payload = $push->toWebPush($sari, $push)->toArray();

            return $payload['data']['kind'] === 'call-end' && $payload['data']['call'] === $id && $payload['body'] === 'Panggilan suara tak terjawab';
        });
        $this->assertSame('call-quiet', Message::where('conversation_id', $message->conversation_id)->latest('id')->value('kind'));
    }
}
