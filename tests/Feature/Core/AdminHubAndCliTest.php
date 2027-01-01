<?php

namespace Tests\Feature\Core;

use App\Core\Support\Timezone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminHubAndCliTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_is_forbidden_from_all_admin_hub_pages(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/backups')->assertForbidden();
        $this->actingAs($user)->get('/admin/system')->assertForbidden();
        $this->actingAs($user)->get('/admin/login-logs')->assertForbidden();
        $this->actingAs($user)->get('/admin/about')->assertForbidden();
    }

    public function test_admin_user_management_lifecycle_and_guards(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        // Cannot demote or delete the last admin
        $this->actingAs($admin)
            ->patch("/admin/users/{$admin->id}", [
                'name' => $admin->name,
                'email' => $admin->email,
                'is_admin' => false,
            ])->assertSessionHasErrors('is_admin');

        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertSessionHas('error');

        // Create second user (auto-verified)
        $this->actingAs($admin)
            ->post('/admin/users', [
                'name' => 'Helper User',
                'email' => 'HELPER@example.com',
                'password' => 'TempPass123!',
                'password_confirmation' => 'TempPass123!',
                'is_admin' => false,
            ])->assertRedirect();

        $helper = User::query()->where('email', 'helper@example.com')->first();
        $this->assertNotNull($helper);
        $this->assertNotNull($helper->email_verified_at);

        // Seed an active session row and confirm password reset revokes it
        DB::table('sessions')->insert([
            'id' => 'test-session-helper',
            'user_id' => $helper->id,
            'payload' => 'x',
            'last_activity' => time(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/users/{$helper->id}/reset-password", [
                'password' => 'RotatedPass456!',
                'password_confirmation' => 'RotatedPass456!',
            ])->assertRedirect();

        $this->assertTrue(Hash::check('RotatedPass456!', $helper->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'test-session-helper']);

        // Delete helper
        $this->actingAs($admin)
            ->delete("/admin/users/{$helper->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $helper->id]);
    }

    public function test_admin_hub_pages_and_user_cli_commands(): void
    {
        $admin = User::factory()->create(['email' => 'boss@example.com', 'is_admin' => true]);

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/backups')->assertOk();
        $this->actingAs($admin)->get('/admin/system')->assertOk();
        $this->actingAs($admin)->get('/admin/login-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/about')->assertOk();

        // Failed jobs flush route works cleanly
        DB::table('failed_jobs')->insert([
            'uuid' => '00000000-0000-0000-0000-000000000001',
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'TestJob']),
            'exception' => 'RuntimeException: Boom',
        ]);

        $this->actingAs($admin)->get('/admin/system')->assertOk();
        $this->actingAs($admin)->delete('/admin/system/failed-jobs')->assertRedirect();
        $this->assertSame(0, DB::table('failed_jobs')->count());

        // CLI lifecycle
        $this->artisan('user:list')->assertSuccessful();
        $this->artisan('user:create', [
            'email' => 'cli@example.com',
            '--name' => 'CLI User',
            '--password' => 'CliPass123!',
        ])->assertSuccessful();
        $this->artisan('user:admin', ['email' => 'cli@example.com'])->assertSuccessful();
        $this->artisan('user:reset-password', [
            'email' => 'cli@example.com',
            '--password' => 'CliPass999!',
        ])->assertSuccessful();
        $this->artisan('user:admin', ['email' => 'cli@example.com', '--revoke' => true])->assertSuccessful();
        $this->artisan('user:delete', ['email' => 'cli@example.com', '--force' => true])->assertSuccessful();
    }

    public function test_admin_timezone_defaults_to_auckland_and_validates_overrides(): void
    {
        config(['chassis.admin_timezone' => 'Pacific/Auckland']);
        $this->assertSame('Pacific/Auckland', Timezone::admin());

        config(['chassis.admin_timezone' => 'Australia/Sydney']);
        $this->assertSame('Australia/Sydney', Timezone::admin());

        config(['chassis.admin_timezone' => 'Invalid/Timezone']);
        $this->assertSame('Pacific/Auckland', Timezone::admin());
    }
}
