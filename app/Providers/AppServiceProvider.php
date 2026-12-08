<?php

namespace App\Providers;

use App\Jobs\SendMessagePush;
use App\Livewire\Chat;
use App\Support\Receipts;
use Livewire\Livewire;
use Wirechat\Wirechat\Models\Participant;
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
        \Illuminate\Support\Facades\Event::listen(\NotificationChannels\WebPush\Events\NotificationFailed::class, function ($event) {
            \Illuminate\Support\Facades\Log::warning('push: gagal terkirim', [
                'user' => $event->subscription->subscribable_id,
                'status' => $event->report->getResponse()?->getStatusCode(),
                'reason' => \Illuminate\Support\Str::limit($event->report->getReason(), 200),
                'expired' => $event->report->isSubscriptionExpired(),
                'host' => parse_url($event->report->getEndpoint(), PHP_URL_HOST),
            ]);
        });

        if (request()->header('x-forwarded-proto') === 'https' || str_contains(request()->getHost(), 'ngrok')) {
            URL::forceScheme('https');
        }

        Message::created(function (Message $message) {
            if ($message->getAttribute('kind') === 'call-quiet') {
                return;
            }
            SendMessagePush::dispatch($message->id);
        });

        Participant::updated(function (Participant $participant) {
            if ($participant->wasChanged('conversation_read_at')) {
                Receipts::broadcast($participant);
            }
        });

        $this->app->booted(function () {
            Livewire::component('wirechat.chat', Chat::class);
            Livewire::component('wirechat.chats', \App\Livewire\Chats::class);
            Livewire::component('wirechat.chat.group.members', \App\Livewire\GroupMembers::class);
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
