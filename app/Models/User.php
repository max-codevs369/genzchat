<?php

namespace App\Models;


use App\Support\OneTimeCode;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Illuminate\Support\Facades\Storage;
use Wirechat\Wirechat\Contracts\WirechatUser;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Traits\InteractsWithWirechat;

class User extends Authenticatable implements MustVerifyEmailContract, WirechatUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, InteractsWithWirechat, MustVerifyEmail, HasPushSubscriptions;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function sendEmailVerificationNotification(): void
    {
        OneTimeCode::issueIfDue($this, 'verify');
    }

    public function canAccessWirechatPanel(Panel $panel): bool
    {
        return true;
    }

    public function canCreateGroups(): bool
    {
        return true;
    }

    public function canCreateChats(): bool
    {
        return true;
    }

    public function getAvatarUrl(): ?string
    {
        return $this->avatar ? Storage::disk('public')->url($this->avatar) : null;
    }

    public function getWirechatAvatarUrlAttribute(): ?string
    {
        return $this->getAvatarUrl() ?? $this->initialsAvatar();
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];

        return mb_strtoupper(implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
    }

    private function initialsAvatar(): string
    {
        $palettes = [
            ['#8b5cf6', '#d946ef'], ['#6366f1', '#8b5cf6'], ['#ec4899', '#f97316'], ['#0ea5e9', '#6366f1'],
            ['#10b981', '#0ea5e9'], ['#f59e0b', '#ef4444'], ['#14b8a6', '#22c55e'], ['#a855f7', '#ec4899'],
        ];
        [$from, $to] = $palettes[crc32((string) $this->id) % count($palettes)];
        $text = htmlspecialchars($this->initials(), ENT_XML1);
        $svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0' stop-color='{$from}'/><stop offset='1' stop-color='{$to}'/></linearGradient></defs><rect width='64' height='64' fill='url(#g)'/><text x='32' y='33' dy='.35em' text-anchor='middle' font-family='Figtree,Segoe UI,Roboto,Arial,sans-serif' font-size='24' font-weight='600' fill='#fff'>{$text}</text></svg>";

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
