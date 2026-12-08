<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\AuthCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Kirim kode');
    }

    public function test_a_reset_code_is_emailed(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect(route('password.code'));

        Notification::assertSentTo($user, AuthCode::class, fn (AuthCode $n) => $n->purpose === 'reset');
    }

    public function test_unknown_emails_get_the_same_answer(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertRedirect(route('password.code'));
        $this->get('/forgot-password/code')->assertOk();

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_the_code_and_login_still_needs_a_code(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);

        $code = null;
        Notification::assertSentTo($user, AuthCode::class, function (AuthCode $n) use (&$code) {
            $code = $n->code;

            return true;
        });

        $this->get('/forgot-password/code')->assertOk()->assertSee('Lanjut')->assertDontSee('Kata sandi baru');
        $this->get('/forgot-password/new')->assertRedirect(route('password.code'));

        $this->post('/forgot-password/code', ['code' => $code])->assertSessionHasNoErrors()->assertRedirect(route('password.reset'));
        $this->get('/forgot-password/new')->assertOk()->assertSee('Kata sandi baru')->assertDontSee('name="code"', false);

        $this->post('/forgot-password/new', [
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));
        $this->get('/forgot-password/new')->assertRedirect(route('password.request'));

        $this->assertTrue(Hash::check('kata-sandi-baru', $user->fresh()->password));
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'kata-sandi-baru'])->assertRedirect(route('login.code'));
        $this->assertGuest();
    }

    public function test_a_wrong_reset_code_keeps_the_old_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);

        $this->post('/forgot-password/code', ['code' => '000001'])->assertSessionHasErrors('code');
        $this->post('/forgot-password/new', [
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertRedirect(route('password.code'));

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_the_new_password_step_expires(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);

        $code = null;
        Notification::assertSentTo($user, AuthCode::class, function (AuthCode $n) use (&$code) {
            $code = $n->code;

            return true;
        });

        $this->post('/forgot-password/code', ['code' => $code])->assertRedirect(route('password.reset'));
        $this->travel(11)->minutes();

        $this->post('/forgot-password/new', [
            'password' => 'kata-sandi-baru',
            'password_confirmation' => 'kata-sandi-baru',
        ])->assertRedirect(route('password.code'));

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
