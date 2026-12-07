<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupCallMember extends Model
{
    protected $table = 'gz_group_call_members';

    protected $fillable = ['call_id', 'user_id', 'status', 'joined_at', 'seen_at'];

    protected function casts(): array
    {
        return ['joined_at' => 'datetime', 'seen_at' => 'datetime'];
    }

    public function call(): BelongsTo
    {
        return $this->belongsTo(GroupCall::class, 'call_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
