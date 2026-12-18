<?php

namespace App\Providers;

use App\Models\Permission;
use App\Services\MikroTik\RouterConnectionService;
use App\Services\SettingService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SettingService::class, fn () => new SettingService);
        $this->app->singleton(TenantContext::class, fn () => new TenantContext);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ── RBAC: Super Admin implicit full access via Gate::before ──────────────
        // Super Admins bypass every Gate / @can / policy check automatically.
        // Permission checks via hasPermission() on the User model also short-circuit
        // for super_admin user_type, so this covers both layers.
        Gate::before(function ($user, $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }
            if (method_exists($user, 'isStaff') && $user->isStaff() && ! str_ends_with($ability, '.view')) {
                return false;
            }
        });

        // Register every permission slug as a named Gate ability backed by
        // the role→permission pivot table. This enables @can('customers.view'),
        // Gate::allows(), and $this->authorize() in controllers.
        try {
            $permissions = Permission::pluck('slug');
        } catch (\Throwable) {
            $permissions = collect();
        }

        foreach ($permissions as $slug) {
            Gate::define($slug, function ($user) use ($slug) {
                return $user->hasPermission($slug);
            });
        }

        // Share dynamic branding and real MikroTik core status with all views safely (memoized per-request)
        View::composer('*', function ($view) {
            static $sharedViewData = [];
            $tenantId = app(TenantContext::class)->id() ?? 0;

            if (! isset($sharedViewData[$tenantId])) {
                try {
                    $settingService = app(SettingService::class);
                    $routerConnService = app(RouterConnectionService::class);
                    $mikrotikStatus = $routerConnService->getGlobalStatus();

                    $sharedViewData[$tenantId] = [
                        'systemSettings' => $settingService->all(),
                        'ispName' => $settingService->get('isp_name', 'Rongdhonu.net'),
                        'developerCredit' => $settingService->get('developer_credit', '© Tarek Rahaman'),
                        'mikrotikStatus' => $mikrotikStatus,
                    ];
                } catch (\Throwable) {
                    $sharedViewData[$tenantId] = [
                        'systemSettings' => [],
                        'ispName' => 'Rongdhonu.net',
                        'developerCredit' => '© Tarek Rahaman',
                        'mikrotikStatus' => [
                            'state' => 'not_configured',
                            'label' => 'MikroTik: Not Configured',
                            'badge_class' => 'badge-neutral',
                            'dot_color' => 'var(--warning, #f59e0b)',
                            'dot_shadow' => 'rgba(245, 158, 11, 0.4)',
                            'tooltip' => 'MikroTik status not available',
                            'total' => 0,
                            'online' => 0,
                        ],
                    ];
                }
            }

            $view->with($sharedViewData[$tenantId]);
        });

        // Blade Directives — ISP branding helpers
        Blade::directive('setting', function ($expression) {
            return "<?php echo e(setting({$expression})); ?>";
        });

        Blade::directive('isp_name', function () {
            return '<?php echo e(isp_name()); ?>';
        });

        Blade::directive('developer_credit', function () {
            return '<?php echo e(developer_credit()); ?>';
        });

        Blade::directive('isp_logo', function () {
            return '<?php echo e(isp_logo()); ?>';
        });

        Blade::directive('isp_favicon', function () {
            return '<?php echo e(isp_favicon()); ?>';
        });

        // Blade Directives — RBAC helpers
        // Usage: @hasPermission('customers.create') ... @endHasPermission
        Blade::directive('hasPermission', function ($expression) {
            return "<?php if(auth()->check() && auth()->user()->hasPermission({$expression})): ?>";
        });

        Blade::directive('endHasPermission', function () {
            return '<?php endif; ?>';
        });

        // Usage: @cannotDo('customers.delete') ... @endCannotDo
        Blade::directive('cannotDo', function ($expression) {
            return "<?php if(!auth()->check() || !auth()->user()->hasPermission({$expression})): ?>";
        });

        Blade::directive('endCannotDo', function () {
            return '<?php endif; ?>';
        });

        // Usage: @superAdmin ... @endSuperAdmin
        Blade::directive('superAdmin', function () {
            return '<?php if(auth()->check() && auth()->user()->isSuperAdmin()): ?>';
        });

        Blade::directive('endSuperAdmin', function () {
            return '<?php endif; ?>';
        });
    }
}
