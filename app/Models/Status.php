<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Status extends Model
{
    protected $table = 'gz_statuses';

    protected $fillable = ['user_id', 'type', 'body', 'background', 'media_path', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(function (Status $status) {
            if ($status->media_path) {
                Storage::disk('local')->delete($status->media_path);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'gz_status_views', 'status_id', 'user_id')->withPivot('viewed_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }
}
