<?php

namespace App\Providers;

use App\Jobs\SendMessagePush;
use Illuminate\Support\Facades\URL;
use Wirechat\Wirechat\Models\Message;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (request()->header('x-forwarded-proto') === 'https' || str_contains(request()->getHost(), 'ngrok')) {
            URL::forceScheme('https');
        }

        Message::created(function (Message $message) {
            SendMessagePush::dispatchAfterResponse($message->id);
        });

        VerifyEmail::toMailUsing(function ($notifiable, $url) {
            return (new MailMessage)
                ->subject('Verifikasi Email - ' . config('app.name'))
                ->greeting('Halo, ' . $notifiable->name . '!')
                ->line('Klik tombol di bawah untuk verifikasi email Anda.')
                ->action('Verifikasi Email', $url)
                ->line('Jika Anda tidak mendaftar, abaikan email ini.')
                ->salutation('Salam, ' . config('app.name'));
        });
    }
}
