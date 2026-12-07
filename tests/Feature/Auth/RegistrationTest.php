<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\AuthCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk();
    }

    public function test_new_users_activate_their_account_with_a_code(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('login.code'));

        $this->assertGuest();
        $user = User::where('email', 'test@example.com')->first();
        $this->assertFalse($user->hasVerifiedEmail());

        $code = null;
        Notification::assertSentTo($user, AuthCode::class, function (AuthCode $n) use (&$code) {
            $code = $n->code;

            return true;
        });

        $this->get('/login/code')->assertSee('Aktifkan akun');
        $this->post('/login/code', ['code' => $code])->assertRedirect(route('wirechat.chats.chats', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_letter_case_does_not_matter(): void
    {
        $this->post('/register', [
            'name' => '  Citra Lestari ',
            'email' => ' Citra.Lestari@Example.TEST ',
            'password' => 'password-yang-panjang',
            'password_confirmation' => 'password-yang-panjang',
        ])->assertRedirect(route('login.code'));

        $this->assertDatabaseHas('users', ['name' => 'Citra Lestari', 'email' => 'citra.lestari@example.test']);

        auth()->logout();
        $this->post('/register', [
            'name' => 'Citra Lagi',
            'email' => 'CITRA.LESTARI@example.test',
            'password' => 'password-yang-panjang',
            'password_confirmation' => 'password-yang-panjang',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, \App\Models\User::count());
    }
}
