<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Story extends Model
{
    use HasUniqueSlug;

    protected $fillable = [
        'channel_id',
        'category_id',
        'title',
        'slug',
        'synopsis',
        'price',
        'free_episode_count',
        'status',
        'is_featured',
        'cover_from',
        'cover_to',
        'cover_type',
        'cover_path',
        'cover_url',
        'reads_count',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'free_episode_count' => 'integer',
            'is_featured' => 'boolean',
            'reads_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('number');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function likes(): HasMany
    {
        return $this->hasMany(StoryLike::class);
    }

    public function isLikedBy(?User $user): bool
    {
        return $user !== null && $this->likes()->where('user_id', $user->id)->exists();
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereHas('channel', fn ($channel) => $channel->where('status', 'published'));
    }

    public function publishToCatalog(): void
    {
        if ($this->status !== 'published') {
            $this->status = 'published';
            $this->save();
        }

        $this->loadMissing('channel');

        if ($this->channel && $this->channel->status === 'draft') {
            $this->channel->status = 'published';
            $this->channel->save();
        }
    }

    public function isFree(): bool
    {
        return $this->price === 0;
    }

    public function coverKind(): string
    {
        return in_array($this->cover_type, ['upload', 'link'], true) ? $this->cover_type : 'gradient';
    }

    public function coverImageUrl(): ?string
    {
        if ($this->coverKind() === 'link' && filled($this->cover_url)) {
            return $this->cover_url;
        }

        if ($this->coverKind() === 'upload' && filled($this->cover_path)) {
            return asset($this->cover_path);
        }

        return null;
    }

    public function usesImageCover(): bool
    {
        return $this->coverImageUrl() !== null;
    }
}
