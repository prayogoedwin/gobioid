<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    use HasUniqueSlug;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'bio',
        'color',
        'status',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function authorName(): string
    {
        return $this->user?->authorProfile?->pen_name ?: ($this->user?->name ?: 'Penulis');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }
}
