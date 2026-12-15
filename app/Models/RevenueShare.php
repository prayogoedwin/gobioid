<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevenueShare extends Model
{
    protected $fillable = [
        'user_id',
        'story_id',
        'channel_id',
        'description',
        'gross',
        'author_amount',
        'platform_amount',
        'available_at',
        'payout_id',
    ];

    protected function casts(): array
    {
        return [
            'gross' => 'integer',
            'author_amount' => 'integer',
            'platform_amount' => 'integer',
            'available_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    public function scopeUnpaid($query)
    {
        return $query->whereNull('payout_id');
    }

    public function scopeAvailable($query)
    {
        return $query->unpaid()->where('available_at', '<=', now());
    }
}
