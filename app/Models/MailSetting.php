<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MailSetting extends Model
{
    protected $fillable = [
        'host',
        'port',
        'encryption',
        'username',
        'password',
        'from_address',
        'from_name',
        'is_enabled',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'is_enabled' => 'boolean',
            'port' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'port' => 587,
            'encryption' => 'tls',
            'from_name' => config('app.name'),
            'is_enabled' => false,
        ]);
    }

    public function hasPassword(): bool
    {
        return filled($this->password);
    }

    public function scheme(): ?string
    {
        return $this->encryption === 'ssl' ? 'smtps' : null;
    }
}
