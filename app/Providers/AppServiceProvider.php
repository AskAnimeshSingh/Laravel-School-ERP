<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SettingsService;
use App\Services\SidebarService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        Gate::before(function (?User $user, string $ability): ?bool {
            if (! $user) {
                return null;
            }

            if ($user->isManagement()) {
                return true;
            }

            return $user->hasPermission($ability) ? true : null;
        });

        Blade::stringable(fn (Money $money): string => (string) $money);

        Blade::directive('money', function (string $expression): string {
            return "<?php echo \\App\\Support\\Money::format($expression); ?>";
        });

        view()->composer('layouts.app', function ($view): void {
            /** @var SettingsService $settings */
            $settings = app(SettingsService::class);
            $data = [
                'schoolName' => $settings->schoolName(),
                'schoolLogo' => $settings->logoUrl(),
            ];

            if (Auth::check() && ! $view->offsetExists('sidebar')) {
                $data['sidebar'] = app(SidebarService::class)->forUser(Auth::user());
            }

            $data['whatsappBridgeStatus'] = (string) $settings->get('whatsapp', 'status', 'NOT LINKED');

            if (Auth::check()) {
                $data['unreadNotificationCount'] = Auth::user()->unreadNotifications()->count();
            } else {
                $data['unreadNotificationCount'] = 0;
            }

            $view->with($data);
        });
    }
}
