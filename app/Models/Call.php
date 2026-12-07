<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Call extends Model
{
    protected $table = 'gz_calls';

    protected $fillable = ['conversation_id', 'caller_id', 'callee_id', 'video', 'status', 'offer', 'answer', 'answered_at', 'ended_at'];

    protected $hidden = ['offer', 'answer'];

    protected function casts(): array
    {
        return ['video' => 'boolean', 'answered_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function caller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'caller_id');
    }

    public function callee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'callee_id');
    }

    public function isLive(): bool
    {
        return in_array($this->status, ['ringing', 'active'], true) && $this->updated_at->gt(now()->subHours(3));
    }

    public function other(User $user): User
    {
        return $user->id === $this->caller_id ? $this->callee : $this->caller;
    }
}
