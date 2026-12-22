<?php

namespace App\Providers;

use App\Listeners\LogAuthenticationActivity;
use App\Models\Branch;
use App\Models\Contact;
use App\Models\Menu;
use App\Models\News;
use App\Models\Portfolio;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\Stat;
use App\Models\Testimonial;
use App\Models\User;
use App\Policies\ActivityPolicy;
use App\Policies\BranchPolicy;
use App\Policies\ContactPolicy;
use App\Policies\MenuPolicy;
use App\Policies\NewsPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\PortfolioPolicy;
use App\Policies\RolePolicy;
use App\Policies\ServicePolicy;
use App\Policies\SettingPolicy;
use App\Policies\SliderPolicy;
use App\Policies\StatPolicy;
use App\Policies\TestimonialPolicy;
use App\Policies\UserPolicy;
use App\Support\RbacPermissions;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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
        $this->registerPoliciesAndGates();
        $this->registerAuthActivityListeners();

        try {
            if (Schema::hasTable('settings')) {
                View::share('siteSettings', Setting::first());
            }
            if (Schema::hasTable('menus')) {
                View::share('navMenus', Menu::whereNull('parent_id')
                    ->where('is_active', true)
                    ->with(['children' => function ($query) {
                        $query->where('is_active', true)->orderBy('sort_order');
                    }])
                    ->orderBy('sort_order')
                    ->get());
            }
        } catch (\Exception $e) {
            // Do nothing if the database is not ready
        }
    }

    private function registerPoliciesAndGates(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(Contact::class, ContactPolicy::class);
        Gate::policy(Menu::class, MenuPolicy::class);
        Gate::policy(News::class, NewsPolicy::class);
        Gate::policy(Portfolio::class, PortfolioPolicy::class);
        Gate::policy(Service::class, ServicePolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(Slider::class, SliderPolicy::class);
        Gate::policy(Stat::class, StatPolicy::class);
        Gate::policy(Testimonial::class, TestimonialPolicy::class);

        // Super Admin otomatis lolos pengecekan permission langsung (string ability),
        // namun tetap melewati Policy model agar proteksi keamanan (anti hapus diri sendiri,
        // anti hapus super_admin terakhir, Activity Log read-only, Setting singleton) tetap aktif.
        Gate::before(function ($user, string $ability, array $arguments = []): ?bool {
            if (! $user instanceof User || ! empty($arguments)) {
                return null;
            }

            if ($user->is_active && $user->hasRole(RbacPermissions::ROLE_SUPER_ADMIN)) {
                return true;
            }

            return null;
        });
    }

    private function registerAuthActivityListeners(): void
    {
        Event::listen(Login::class, [LogAuthenticationActivity::class, 'handleLogin']);
        Event::listen(Logout::class, [LogAuthenticationActivity::class, 'handleLogout']);
    }
}
