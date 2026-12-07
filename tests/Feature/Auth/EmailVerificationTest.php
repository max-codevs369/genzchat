<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\AuthCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_verification_screen_sends_a_code(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/verify-email')->assertOk()->assertSee('Verifikasi email dulu');

        Notification::assertSentTo($user, AuthCode::class, fn (AuthCode $n) => $n->purpose === 'verify');
    }

    public function test_email_can_be_verified_with_the_code(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/verify-email');

        $code = null;
        Notification::assertSentTo($user, AuthCode::class, function (AuthCode $n) use (&$code) {
            $code = $n->code;

            return true;
        });

        $this->actingAs($user)->post('/verify-email', ['code' => $code])
            ->assertRedirect(route('wirechat.chats.chats', absolute: false));

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_is_not_verified_with_a_wrong_code(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/verify-email');

        $this->actingAs($user)->post('/verify-email', ['code' => '12345'])->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
