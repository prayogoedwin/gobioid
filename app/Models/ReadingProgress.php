<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadingProgress extends Model
{
    protected $table = 'reading_progress';

    protected $fillable = [
        'user_id',
        'story_id',
        'episode_number',
    ];

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }
}
