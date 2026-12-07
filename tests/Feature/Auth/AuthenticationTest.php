<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\AuthCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function sentCode(User $user, string $purpose = 'login'): string
    {
        $code = null;
        Notification::assertSentTo($user, AuthCode::class, function (AuthCode $n) use (&$code, $purpose) {
            if ($n->purpose === $purpose) {
                $code = $n->code;
            }

            return $n->purpose === $purpose;
        });

        return $code;
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_a_correct_password_alone_does_not_log_you_in(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'));

        $this->assertGuest();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $this->sentCode($user));
    }

    public function test_users_log_in_with_the_emailed_code(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/login/code')->assertOk()->assertSee('Masukkan kode');

        $this->post('/login/code', ['code' => $this->sentCode($user)])
            ->assertRedirect(route('wirechat.chats.chats', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_code_is_rejected_and_locks_after_five_tries(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $code = $this->sentCode($user);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/code', ['code' => $wrong])->assertSessionHasErrors('code');
        }

        $this->post('/login/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_code_page_needs_a_password_step_first(): void
    {
        $this->get('/login/code')->assertRedirect(route('login'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');

        $this->assertGuest();
        Notification::assertNothingSent();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
