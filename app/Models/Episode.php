<?php

namespace App\Models;

use App\Enums\EpisodeStatus;
use App\Support\EpisodeHtml;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Episode extends Model
{
    protected $fillable = [
        'story_id',
        'number',
        'title',
        'body',
        'access',
        'status',
        'editor_note',
        'editor_id',
        'scheduled_at',
        'published_at',
        'word_count',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => EpisodeStatus::class,
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
            'word_count' => 'integer',
        ];
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function responsibilityAcceptances(): MorphMany
    {
        return $this->morphMany(ResponsibilityAcceptance::class, 'subject');
    }

    public function isFree(Story $story): bool
    {
        return $story->isFree() || $this->access === 'free' || $this->number <= $story->free_episode_count;
    }

    public function isVisible(): bool
    {
        if ($this->status === EpisodeStatus::Published) {
            return true;
        }

        return $this->status === EpisodeStatus::Scheduled
            && $this->scheduled_at !== null
            && $this->scheduled_at->lte(now());
    }

    public function teaser(): string
    {
        return Str::limit(EpisodeHtml::plainText($this->body), 420);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil($this->word_count / 180));
    }

    public function scopeVisible($query)
    {
        return $query->where(function ($query): void {
            $query->where('status', EpisodeStatus::Published->value)
                ->orWhere(function ($query): void {
                    $query->where('status', EpisodeStatus::Scheduled->value)
                        ->whereNotNull('scheduled_at')
                        ->where('scheduled_at', '<=', now());
                });
        });
    }

    public static function countWords(string $body): int
    {
        $parts = preg_split('/\s+/u', EpisodeHtml::plainText($body), -1, PREG_SPLIT_NO_EMPTY);

        return is_array($parts) ? count($parts) : 0;
    }
}
