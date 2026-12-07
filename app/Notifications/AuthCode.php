<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuthCode extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $code, public string $purpose)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function viaQueues(): array
    {
        return ['mail' => 'high'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        [$subject, $intro, $ignore] = match ($this->purpose) {
            'reset' => [
                "{$this->code} kode ganti kata sandi GenZ Chat",
                'Ada yang minta ganti kata sandi akun GenZ Chat kamu. Masukkan kode ini di halaman ganti kata sandi:',
                'Kalau bukan kamu yang minta, abaikan saja email ini. Kata sandimu tetap aman.',
            ],
            'verify' => [
                "{$this->code} kode verifikasi email GenZ Chat",
                'Satu langkah lagi. Masukkan kode ini untuk memastikan email ini benar punyamu:',
                'Kalau kamu tidak merasa daftar di GenZ Chat, abaikan saja email ini.',
            ],
            default => [
                "{$this->code} kode masuk GenZ Chat",
                'Ada yang mencoba masuk ke akun GenZ Chat kamu. Kalau itu kamu, masukkan kode ini:',
                'Kalau bukan kamu, jangan bagikan kode ini ke siapa pun dan segera ganti kata sandimu.',
            ],
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Hai, '.strtok((string) $notifiable->name, ' ').'!')
            ->line($intro)
            ->line(new \Illuminate\Support\HtmlString('<p style="font-size:32px;font-weight:700;letter-spacing:10px;text-align:center;color:#1f6fc5;margin:24px 0">'.e($this->code).'</p>'))
            ->line('Kode ini berlaku 10 menit.')
            ->line($ignore)
            ->salutation('Salam, tim GenZ Chat');
    }
}
