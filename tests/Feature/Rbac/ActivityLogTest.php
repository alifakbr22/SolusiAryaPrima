<?php

namespace Tests\Feature\Rbac;

use App\Models\News;
use App\Models\User;
use App\Support\RbacPermissions;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_content_changes_and_user_changes_are_logged_without_passwords(): void
    {
        $admin = User::factory()->create([
            'name' => 'Super Tester',
            'email' => 'super@example.com',
            'password' => 'VerySecretPass123!',
            'is_active' => true,
        ]);
        $admin->assignRole(RbacPermissions::ROLE_SUPER_ADMIN);

        $this->actingAs($admin);

        $news = News::create([
            'title' => 'Berita Awal',
            'slug' => 'berita-awal',
            'content' => '<p>Isi awal</p>',
            'published_at' => now(),
            'is_active' => true,
        ]);

        $news->update(['title' => 'Berita Revisi']);
        $news->delete();

        $userLog = Activity::where('subject_type', User::class)
            ->where('subject_id', $admin->id)
            ->first();

        $this->assertNotNull($userLog);
        $props = $userLog->properties->toArray();
        $this->assertArrayNotHasKey('password', $props['attributes'] ?? []);
        $this->assertArrayNotHasKey('remember_token', $props['attributes'] ?? []);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'news',
            'event' => 'created',
        ]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'news',
            'event' => 'updated',
        ]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'news',
            'event' => 'deleted',
        ]);
    }

    public function test_login_and_logout_events_are_logged(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        event(new Login('web', $user, false));
        event(new Logout('web', $user));

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'auth',
            'event' => 'login',
            'causer_id' => $user->id,
        ]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'auth',
            'event' => 'logout',
            'causer_id' => $user->id,
        ]);
    }

    public function test_activity_log_is_strictly_read_only(): void
    {
        $superAdmin = User::factory()->create(['is_active' => true]);
        $superAdmin->assignRole(RbacPermissions::ROLE_SUPER_ADMIN);

        $log = activity('rbac')->log('Test log');

        $this->assertTrue($superAdmin->can('viewAny', Activity::class));
        $this->assertTrue($superAdmin->can('view', $log));
        $this->assertFalse($superAdmin->can('create', Activity::class));
        $this->assertFalse($superAdmin->can('update', $log));
        $this->assertFalse($superAdmin->can('delete', $log));
    }
}
