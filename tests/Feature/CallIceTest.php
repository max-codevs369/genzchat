<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CallIceTest extends TestCase
{
    use RefreshDatabase;

    public function test_turn_credentials_are_short_lived_and_signed(): void
    {
        config([
            'services.turn.url' => 'turn:turn.example.test:3478?transport=udp, turns:turn.example.test:5349?transport=tcp',
            'services.turn.secret' => 'rahasia-uji',
            'services.turn.ttl' => 3600,
        ]);
        $user = User::factory()->create();

        $data = $this->actingAs($user)->getJson('/call/ice')->assertOk()->json();
        $turn = collect($data['iceServers'])->firstWhere('username');

        [$expires, $id] = explode(':', $turn['username']);
        $this->assertSame((string) $user->id, $id);
        $this->assertEqualsWithDelta(time() + 3600, (int) $expires, 5);
        $this->assertSame(base64_encode(hash_hmac('sha1', $turn['username'], 'rahasia-uji', true)), $turn['credential']);
        $this->assertSame(['turn:turn.example.test:3478?transport=udp', 'turns:turn.example.test:5349?transport=tcp'], $turn['urls']);
        $this->assertSame(3600, $data['ttl']);
    }

    public function test_without_turn_only_stun_is_offered(): void
    {
        config(['services.turn.url' => null, 'services.turn.secret' => null]);

        $servers = $this->actingAs(User::factory()->create())->getJson('/call/ice')->assertOk()->json('iceServers');

        $this->assertCount(1, $servers);
        $this->assertArrayNotHasKey('credential', $servers[0]);
    }

    public function test_guests_get_no_turn_credentials(): void
    {
        $this->getJson('/call/ice')->assertUnauthorized();
    }
}
