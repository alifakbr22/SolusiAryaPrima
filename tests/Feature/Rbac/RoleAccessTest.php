<?php

namespace Tests\Feature\Rbac;

use App\Filament\Pages\ManageHeroBanner;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Messages\MessageResource;
use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\Portfolios\PortfolioResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Settings\SettingResource;
use App\Filament\Resources\Sliders\SliderResource;
use App\Filament\Resources\Stats\StatResource;
use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Contact;
use App\Models\News;
use App\Models\Setting;
use App\Models\User;
use App\Support\RbacPermissions;
use Database\Seeders\RolePermissionSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $adminKonten;
    protected User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->superAdmin = User::factory()->create(['is_active' => true]);
        $this->superAdmin->assignRole(RbacPermissions::ROLE_SUPER_ADMIN);

        $this->adminKonten = User::factory()->create(['is_active' => true]);
        $this->adminKonten->assignRole(RbacPermissions::ROLE_ADMIN_KONTEN);

        $this->editor = User::factory()->create(['is_active' => true]);
        $this->editor->assignRole(RbacPermissions::ROLE_EDITOR);
    }

    public function test_super_admin_can_access_all_admin_urls_and_resources(): void
    {
        $this->actingAs($this->superAdmin);

        $urls = [
            '/admin',
            UserResource::getUrl('index'),
            RoleResource::getUrl('index'),
            PermissionResource::getUrl('index'),
            ActivityLogResource::getUrl('index'),
            SettingResource::getUrl('index'),
            MenuResource::getUrl('index'),
            MessageResource::getUrl('index'),
            NewsResource::getUrl('index'),
            ServiceResource::getUrl('index'),
            PortfolioResource::getUrl('index'),
            BranchResource::getUrl('index'),
            SliderResource::getUrl('index'),
            StatResource::getUrl('index'),
            TestimonialResource::getUrl('index'),
            ManageHeroBanner::getUrl(),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_admin_konten_has_content_access_only_and_view_only_messages(): void
    {
        $this->actingAs($this->adminKonten);

        $allowed = [
            '/admin',
            SettingResource::getUrl('index'),
            NewsResource::getUrl('index'),
            ServiceResource::getUrl('index'),
            PortfolioResource::getUrl('index'),
            BranchResource::getUrl('index'),
            SliderResource::getUrl('index'),
            StatResource::getUrl('index'),
            TestimonialResource::getUrl('index'),
            MessageResource::getUrl('index'),
            ManageHeroBanner::getUrl(),
        ];

        foreach ($allowed as $url) {
            $this->get($url)->assertOk();
        }

        $forbidden = [
            UserResource::getUrl('index'),
            RoleResource::getUrl('index'),
            PermissionResource::getUrl('index'),
            ActivityLogResource::getUrl('index'),
            MenuResource::getUrl('index'),
        ];

        foreach ($forbidden as $url) {
            $this->get($url)->assertForbidden();
        }

        $contact = Contact::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'whatsapp' => '08123456789',
            'message' => 'Halo',
        ]);

        $this->assertTrue($this->adminKonten->can('view', $contact));
        $this->assertFalse($this->adminKonten->can('create', Contact::class));
        $this->assertFalse($this->adminKonten->can('update', $contact));
        $this->assertFalse($this->adminKonten->can('delete', $contact));
    }

    public function test_editor_follows_default_permissions_and_cannot_delete_or_manage_users(): void
    {
        $this->actingAs($this->editor);

        $allowed = [
            '/admin',
            NewsResource::getUrl('index'),
            ServiceResource::getUrl('index'),
            PortfolioResource::getUrl('index'),
            BranchResource::getUrl('index'),
            SliderResource::getUrl('index'),
            StatResource::getUrl('index'),
            TestimonialResource::getUrl('index'),
        ];

        foreach ($allowed as $url) {
            $this->get($url)->assertOk();
        }

        $forbidden = [
            UserResource::getUrl('index'),
            RoleResource::getUrl('index'),
            PermissionResource::getUrl('index'),
            ActivityLogResource::getUrl('index'),
            SettingResource::getUrl('index'),
            MenuResource::getUrl('index'),
            MessageResource::getUrl('index'),
            ManageHeroBanner::getUrl(),
        ];

        foreach ($forbidden as $url) {
            $this->get($url)->assertForbidden();
        }

        $news = News::create([
            'title' => 'Berita Uji',
            'slug' => 'berita-uji',
            'content' => '<p>Konten berita</p>',
            'published_at' => now(),
            'is_active' => true,
        ]);

        $this->assertTrue($this->editor->can('view', $news));
        $this->assertTrue($this->editor->can('create', News::class));
        $this->assertTrue($this->editor->can('update', $news));
        $this->assertFalse($this->editor->can('delete', $news));
    }

    public function test_editor_permissions_can_be_changed_dynamically(): void
    {
        $news = News::create([
            'title' => 'Berita Dinamis',
            'slug' => 'berita-dinamis',
            'content' => '<p>Konten</p>',
            'published_at' => now(),
            'is_active' => true,
        ]);

        $this->assertFalse($this->editor->can('delete', $news));

        $editorRole = Role::findByName(RbacPermissions::ROLE_EDITOR, 'web');
        $editorRole->givePermissionTo('delete_news');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertTrue($this->editor->fresh()->can('delete', $news));
    }

    public function test_inactive_user_and_user_without_role_cannot_access_panel(): void
    {
        $panel = Filament::getPanel('admin');

        $inactiveAdmin = User::factory()->create(['is_active' => false]);
        $inactiveAdmin->assignRole(RbacPermissions::ROLE_ADMIN_KONTEN);

        $noRoleUser = User::factory()->create(['is_active' => true]);

        $this->assertFalse($inactiveAdmin->canAccessPanel($panel));
        $this->assertFalse($noRoleUser->canAccessPanel($panel));

        $this->actingAs($inactiveAdmin)->get('/admin')->assertForbidden();
        $this->actingAs($noRoleUser)->get('/admin')->assertForbidden();
    }

    public function test_super_admin_safety_invariants_are_enforced(): void
    {
        $superRole = Role::findByName(RbacPermissions::ROLE_SUPER_ADMIN, 'web');
        $editorRole = Role::findByName(RbacPermissions::ROLE_EDITOR, 'web');
        $emptyRole = Role::create(['name' => 'role_kosong', 'guard_name' => 'web']);

        $this->assertFalse($this->superAdmin->can('delete', $this->superAdmin));
        $this->assertFalse($this->superAdmin->can('delete', $superRole));
        $this->assertFalse($this->superAdmin->can('delete', $editorRole));
        $this->assertTrue($this->superAdmin->can('delete', $emptyRole));

        Setting::create(['site_title' => 'SAP', 'company_name' => 'CV Solusi Arya Prima']);
        $this->assertFalse($this->superAdmin->can('create', Setting::class));
    }

    public function test_public_routes_still_work_and_live_migration_route_is_removed(): void
    {
        $this->get('/run-migrations-live')->assertNotFound();

        View::share('siteSettings', Setting::first());
        View::share('navMenus', collect());

        foreach (['/', '/about', '/services', '/portfolio', '/cabang', '/certification', '/kontak', '/news'] as $route) {
            $this->get($route)->assertOk();
        }
    }

    public function test_assign_super_admin_command_assigns_role_to_existing_user(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->artisan('rbac:assign-super-admin', ['email' => $user->email])
            ->assertSuccessful();

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole(RbacPermissions::ROLE_SUPER_ADMIN));
    }
}
