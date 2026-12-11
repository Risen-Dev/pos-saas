<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Discount;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WithdrawlRequest;
use App\Observers\SensitiveChangeObserver;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton('growpos.icons', fn () => json_decode(file_get_contents(resource_path('icons/fontawesome.json')), true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('platform-admin', fn (User $user) => $user->is_platform_admin === true);
        Gate::define('access-backoffice', fn (User $user) => in_array($user->role, ['admin', 'manager'], true) && $user->tenant_id !== null);
        // Money leaves the platform only on the business owner's say-so. Staff admins run the
        // shop but must never be able to redirect payouts to their own account.
        Gate::define('manage-finance', fn (User $user) => $user->isTenantOwner());

        // Audit trail for money, access, price and delete actions.
        foreach ([Product::class, ProductVariant::class, User::class, Subscription::class,
            WithdrawlRequest::class, Discount::class, Setting::class, Customer::class] as $audited) {
            $audited::observe(SensitiveChangeObserver::class);
        }

        // Business modules (goods, wholesale, services, food): one check for PHP, policies and Blade.
        Gate::define('use-module', fn (User $user, string ...$modules) => (bool) $user->tenant?->hasModule(...$modules));
        Blade::if('module', fn (string ...$modules) => (bool) auth()->user()?->tenant?->hasModule(...$modules));

        // 1. Gate Fitur QRIS (Khusus Growth & Scale)
        Gate::define('feature-qris', function (User $user) {
            $plan = $user->tenant?->currentPlan();

            return $plan && in_array($plan->slug, ['growth', 'scale']);
        });

        // 2. Gate Fitur CRM / Pelanggan & Member (Khusus Growth & Scale)
        Gate::define('feature-crm', function (User $user) {
            $plan = $user->tenant?->currentPlan();

            return $plan !== null;
        });

        Gate::define('feature-loyalty', fn (User $user) => in_array($user->tenant?->currentPlan()?->slug, ['growth', 'scale'], true));

        // 3. Gate Fitur Multi-Outlet / Cabang (Khusus Growth & Scale)
        Gate::define('feature-multi-outlet', function (User $user) {
            $plan = $user->tenant?->currentPlan();

            return $plan && in_array($plan->slug, ['growth', 'scale']);
        });

        // 4. Gate Fitur Analitik AI Eksklusif (Khusus Scale)
        Gate::define('feature-ai-analytics', function (User $user) {
            $plan = $user->tenant?->currentPlan();

            return $plan && $plan->slug === 'scale';
        });
    }
}
