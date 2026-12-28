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

    /**
     * Satu kanal per penulis: kanal terbit yang paling awal dibuat.
     */
    public function scopePublicPrimary($query)
    {
        return $query->whereIn('id', self::query()->published()->selectRaw('min(id)')->groupBy('user_id'));
    }

    /**
     * Kanal yang mewakili penulis di halaman publik dan langganan.
     */
    public function resolvePublicPrimary(): self
    {
        return self::query()->publicPrimary()->where('user_id', $this->user_id)->first() ?? $this;
    }
}
