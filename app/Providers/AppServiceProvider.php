<?php

namespace App\Providers;

use App\Models\Category;
use App\Services\Mail\MailConfigurator;
use App\Support\Money;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production') && filled(config('app.url'))) {
            URL::forceRootUrl(rtrim((string) config('app.url'), '/'));

            if (str_starts_with((string) config('app.url'), 'https://')) {
                URL::forceScheme('https');
            }
        }

        Blade::directive('rp', function (string $expression): string {
            return "<?php echo e(\\App\\Support\\Money::rp((int) {$expression})); ?>";
        });

        app(MailConfigurator::class)->apply();

        VerifyEmail::toMailUsing(function (object $notifiable, string $url): MailMessage {
            return (new MailMessage)
                ->subject('Aktifkan akun GOBIO Story')
                ->greeting('Halo '.$notifiable->name)
                ->line('Terima kasih sudah mendaftar. Klik tombol di bawah untuk mengaktifkan email Anda.')
                ->action('Aktifkan email', $url)
                ->line('Jika Anda tidak membuat akun ini, abaikan saja email ini.');
        });

        View::composer('layouts.public', function ($view): void {
            $view->with(
                'navCategories',
                Category::query()->orderBy('name')->get(['id', 'name', 'slug']),
            );
        });

        View::composer(['layouts.public', 'layouts.studio', 'layouts.console'], function ($view): void {
            $user = auth()->user();

            $view->with('unreadNotifications', $user?->unreadNotifications()->count() ?? 0);
            $view->with(
                'recentNotifications',
                $user ? $user->notifications()->limit(8)->get() : collect(),
            );
        });

        View::share('money', Money::class);
    }
}
