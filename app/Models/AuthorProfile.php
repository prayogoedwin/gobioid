<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthorProfile extends Model
{
    protected $fillable = [
        'user_id',
        'pen_name',
        'bio',
        'photo_path',
        'province',
        'bank_name',
        'account_number',
        'account_holder',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'activated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photoUrl(): ?string
    {
        return filled($this->photo_path) ? asset($this->photo_path) : null;
    }

    public function maskedAccount(): string
    {
        $number = (string) $this->account_number;

        if ($number === '') {
            return 'Belum diisi';
        }

        $bank = $this->bank_name ?: 'Rekening';

        return $bank.' •••• '.substr($number, -4);
    }
}
