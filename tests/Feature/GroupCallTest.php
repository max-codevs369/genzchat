<?php

namespace Tests\Feature;

use App\Models\GroupCall;
use App\Models\User;
use App\Notifications\GroupCallPush;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
use Wirechat\Wirechat\Models\Message;

class GroupCallTest extends TestCase
{
    use RefreshDatabase;

    private function group(int $extra = 2): array
    {
        $andi = User::factory()->create(['name' => 'Andi']);
        $others = User::factory()->count($extra)->create();
        $group = $andi->createGroup('Tim Kampus');

        foreach ($others as $user) {
            $group->addParticipant($user);
        }

        return [$andi, $others, $group];
    }

    public function test_starting_a_call_rings_every_other_member(): void
    {
        [$andi, $others, $group] = $this->group();

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id, 'video' => true])
            ->assertOk()
            ->assertJsonPath('video', true)
            ->assertJsonPath('joined', 1)
            ->assertJsonPath('group.name', 'Tim Kampus');

        $call = GroupCall::first();
        $this->assertSame(['joined'], $call->members()->where('user_id', $andi->id)->pluck('status')->all());
        $this->assertSame(2, $call->members()->where('status', 'ringing')->count());
    }

    public function test_only_group_members_can_start_or_join(): void
    {
        [$andi, , $group] = $this->group();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->postJson('/group-call', ['conversation' => $group->id])->assertForbidden();

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id])->assertOk();
        $call = GroupCall::first();

        $this->actingAs($stranger)->postJson("/group-call/{$call->id}/join")->assertForbidden();
        $this->actingAs($stranger)->getJson("/group-call/{$call->id}")->assertForbidden();
    }

    public function test_private_chats_cannot_have_group_calls(): void
    {
        $andi = User::factory()->create();
        $sari = User::factory()->create();
        $message = $andi->sendMessageTo($sari, 'hai');

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $message->conversation_id])->assertForbidden();
    }

    public function test_starting_again_joins_the_running_call_and_returns_who_is_inside(): void
    {
        [$andi, $others, $group] = $this->group();

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id])->assertOk();

        $this->actingAs($others[0])->postJson('/group-call', ['conversation' => $group->id])
            ->assertOk()
            ->assertJsonPath('id', GroupCall::first()->id)
            ->assertJsonPath('joined', 2)
            ->assertJsonPath('members.0.id', $andi->id);

        $this->assertSame(1, GroupCall::count());
    }

    public function test_signals_only_reach_the_addressed_member(): void
    {
        [$andi, $others, $group] = $this->group();

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id]);
        $call = GroupCall::first();
        $this->actingAs($others[0])->postJson("/group-call/{$call->id}/join")->assertOk();

        $this->actingAs($others[1])->postJson("/group-call/{$call->id}/signal", ['to' => $andi->id, 'kind' => 'offer', 'sdp' => 'v=0'])->assertStatus(409);
        $this->actingAs($others[0])->postJson("/group-call/{$call->id}/signal", ['to' => $others[1]->id, 'kind' => 'offer', 'sdp' => 'v=0'])->assertNotFound();

        $key = null;
        \Illuminate\Support\Facades\Event::listen(\App\Events\UserSignal::class, function ($event) use (&$key) {
            if ($event->name === 'gcall-signal') {
                $key = $event->payload['key'];
            }
        });

        $this->actingAs($others[0])->postJson("/group-call/{$call->id}/signal", ['to' => $andi->id, 'kind' => 'offer', 'sdp' => 'v=0'])->assertOk();
        $this->assertNotNull($key);

        $this->actingAs($others[1])->getJson("/group-call/signal/{$key}")->assertNotFound();
        $this->actingAs($andi)->getJson("/group-call/signal/{$key}")->assertOk()->assertJsonPath('from', $others[0]->id)->assertJsonPath('sdp', 'v=0');
        $this->actingAs($andi)->getJson("/group-call/signal/{$key}")->assertNotFound();
    }

    public function test_call_ends_when_the_last_person_leaves_and_writes_one_log(): void
    {
        [$andi, $others, $group] = $this->group();

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id, 'video' => true]);
        $call = GroupCall::first();
        $this->actingAs($others[0])->postJson("/group-call/{$call->id}/join")->assertOk();

        $this->actingAs($andi)->postJson("/group-call/{$call->id}/leave")->assertOk();
        $this->assertSame('active', $call->fresh()->status);

        $this->actingAs($others[0])->postJson("/group-call/{$call->id}/leave")->assertOk();
        $this->assertSame('ended', $call->fresh()->status);
        $this->assertSame('missed', $call->members()->where('user_id', $others[1]->id)->value('status'));

        $log = Message::where('conversation_id', $group->id)->where('kind', 'call-quiet')->get();
        $this->assertCount(1, $log);
        $this->assertStringStartsWith('Panggilan video grup', $log[0]->body);
        $this->assertSame('Panggilan video grup', \App\Support\Receipts::call($log[0])['label']);

        $this->actingAs($others[1])->postJson("/group-call/{$call->id}/join")->assertStatus(410);
    }

    public function test_members_who_stop_beating_are_dropped(): void
    {
        [$andi, $others, $group] = $this->group();

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id]);
        $call = GroupCall::first();
        $this->actingAs($others[0])->postJson("/group-call/{$call->id}/join");

        $call->members()->where('user_id', $andi->id)->update(['seen_at' => now()->subMinutes(2)]);

        $this->actingAs($others[0])->postJson("/group-call/{$call->id}/beat")->assertJsonPath('status', 'active');
        $this->assertSame('left', $call->members()->where('user_id', $andi->id)->value('status'));
    }

    public function test_the_call_is_capped_at_eight_people(): void
    {
        [$andi, $others, $group] = $this->group(8);

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id]);
        $call = GroupCall::first();

        foreach ($others->take(7) as $user) {
            $this->actingAs($user)->postJson("/group-call/{$call->id}/join")->assertOk();
        }

        $this->actingAs($others[7])->postJson("/group-call/{$call->id}/join")->assertStatus(409);
    }

    public function test_ringing_push_has_join_and_signed_decline(): void
    {
        [$andi, $others, $group] = $this->group();

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id]);
        $call = GroupCall::first();

        $push = (new GroupCallPush($call, 'ring', 'Tim Kampus'))->toWebPush($others[0], new GroupCallPush($call, 'ring', 'Tim Kampus'))->toArray();

        $this->assertSame('Tim Kampus', $push['title']);
        $this->assertSame(['decline', 'answer'], array_column($push['actions'], 'action'));
        $this->assertStringContainsString('?gcall='.$call->id, $push['data']['url']);
        $this->assertTrue($push['requireInteraction']);

        $this->postJson("/group-call/{$call->id}/decline/{$others[0]->id}")->assertForbidden();
        $this->postJson($push['data']['decline'])->assertOk();
        $this->assertSame('declined', $call->members()->where('user_id', $others[0]->id)->value('status'));
    }

    public function test_the_group_chat_shows_a_join_banner_while_a_call_runs(): void
    {
        [$andi, $others, $group] = $this->group();

        $this->actingAs($andi)->postJson('/group-call', ['conversation' => $group->id]);
        $call = GroupCall::first();

        \Livewire\Livewire::actingAs($others[0])->test(\App\Livewire\Chat::class, ['conversation' => $group->id])
            ->assertSee('Panggilan suara grup berlangsung')
            ->assertSeeHtml('data-gz-gcall-join="'.$call->id.'"');

        $this->actingAs($andi)->postJson("/group-call/{$call->id}/leave");

        \Livewire\Livewire::actingAs($others[0])->test(\App\Livewire\Chat::class, ['conversation' => $group->id])
            ->assertDontSee('Panggilan suara grup berlangsung');
    }
}
