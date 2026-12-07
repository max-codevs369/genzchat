<?php

namespace Tests\Feature;

use App\Events\UserSignal;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class StatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_status_tells_contacts_right_away(): void
    {
        $ana = User::factory()->create();
        $bima = User::factory()->create();
        $stranger = User::factory()->create();
        $ana->sendMessageTo($bima, 'hai');

        $this->actingAs($ana)->postJson('/status', ['body' => 'Lagi di kampus'])->assertOk();
        $status = Status::firstOrFail();

        $this->actingAs($bima)->getJson('/status/feed')->assertJsonPath('others.0.items.0.id', $status->id);

        Event::fake([UserSignal::class]);
        $this->actingAs($ana)->deleteJson("/status/{$status->id}")->assertOk();

        Event::assertDispatched(UserSignal::class, fn (UserSignal $e) => $e->name === 'status'
            && $e->recipient->is($bima) && ($e->payload['removed'] ?? null) === $status->id);
        Event::assertDispatched(UserSignal::class, fn (UserSignal $e) => $e->name === 'status' && $e->recipient->is($ana));
        Event::assertNotDispatched(UserSignal::class, fn (UserSignal $e) => $e->recipient->is($stranger));

        $this->actingAs($bima)->getJson('/status/feed')->assertJsonPath('others', []);
        $this->actingAs($bima)->postJson("/status/{$status->id}/view")->assertNotFound();
    }

    public function test_only_the_owner_can_delete_a_status(): void
    {
        $ana = User::factory()->create();
        $bima = User::factory()->create();
        $ana->sendMessageTo($bima, 'hai');
        $this->actingAs($ana)->postJson('/status', ['body' => 'Rahasia'])->assertOk();
        $status = Status::firstOrFail();

        $this->actingAs($bima)->deleteJson("/status/{$status->id}")->assertForbidden();
        $this->assertModelExists($status);
    }

    public function test_feed_tells_the_browser_when_each_status_expires(): void
    {
        $ana = User::factory()->create();
        $this->actingAs($ana)->postJson('/status', ['body' => 'Halo'])->assertOk();

        $expires = $this->actingAs($ana)->getJson('/status/feed')->json('mine.items.0.expires');
        $this->assertNotNull($expires);
        $this->assertTrue(now()->addDay()->subMinute()->lt($expires));
    }
}
