<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupCall extends Model
{
    public const MAX_JOINED = 8;

    protected $table = 'gz_group_calls';

    protected $fillable = ['conversation_id', 'starter_id', 'video', 'status', 'ended_at'];

    protected function casts(): array
    {
        return ['video' => 'boolean', 'ended_at' => 'datetime'];
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'starter_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(GroupCallMember::class, 'call_id');
    }

    public function joined(): HasMany
    {
        return $this->members()->where('status', 'joined');
    }

    public function member(User $user): ?GroupCallMember
    {
        return $this->members()->where('user_id', $user->id)->first();
    }
}
