<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MayarSetting extends Model
{
    protected $fillable = [
        'environment',
        'api_key',
        'webhook_token',
        'is_enabled',
    ];

    protected $hidden = [
        'api_key',
        'webhook_token',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'webhook_token' => 'encrypted',
            'is_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'environment' => 'sandbox',
            'is_enabled' => false,
        ]);
    }

    public function hasApiKey(): bool
    {
        return filled($this->api_key);
    }

    public function hasWebhookToken(): bool
    {
        return filled($this->webhook_token);
    }

    public function baseUrl(): string
    {
        return $this->environment === 'production'
            ? 'https://api.mayar.id/hl/v2'
            : 'https://api.mayar.io/hl/v2';
    }

    public function tokenMatches(?string $presented): bool
    {
        $known = (string) $this->webhook_token;
        $presented = (string) $presented;

        if ($known === '' || $presented === '') {
            return false;
        }

        if (strlen($known) !== strlen($presented)) {
            return false;
        }

        return hash_equals($known, $presented);
    }
}
