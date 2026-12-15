<?php

namespace App\Services\Mail;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Schema;

class MailConfigurator
{
    public function apply(): void
    {
        if (app()->environment('testing') || ! Schema::hasTable('mail_settings')) {
            return;
        }

        $setting = MailSetting::query()->first();

        if ($setting === null || ! $setting->is_enabled || blank($setting->host)) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $setting->host,
            'mail.mailers.smtp.port' => $setting->port ?: 587,
            'mail.mailers.smtp.username' => $setting->username,
            'mail.mailers.smtp.password' => $setting->password,
            'mail.mailers.smtp.scheme' => $setting->scheme(),
            'mail.mailers.smtp.encryption' => $setting->encryption === 'none' ? null : $setting->encryption,
            'mail.from.address' => $setting->from_address ?: config('mail.from.address'),
            'mail.from.name' => $setting->from_name ?: config('mail.from.name'),
        ]);
    }
}
