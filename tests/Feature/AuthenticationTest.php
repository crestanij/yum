<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_user_registers_as_admin_and_closes_public_registration(): void
    {
        $this->get('/register')->assertOk();

        $response = $this->post('/register', [
            'name' => 'Jeremy',
            'email' => 'Jeremy@Example.COM',
            'password' => 'secret-password-123',
            'password_confirmation' => 'secret-password-123',
        ]);

        $response->assertRedirect('/');
        $this->assertDatabaseHas('users', [
            'email' => 'jeremy@example.com',
            'is_admin' => true,
        ]);

        $this->post('/logout');

        // Public registration is now closed (invite-only mode).
        $this->get('/register')->assertForbidden();
        $this->post('/register', [
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
    }

    public function test_users_can_authenticate_with_mixed_case_email(): void
    {
        $user = User::factory()->create([
            'email' => 'baker@example.com',
            'password' => Hash::make('fresh-scones-99'),
        ]);

        $response = $this->withHeaders(['CF-Connecting-IP' => '198.51.100.7'])->post('/login', [
            'email' => '  Baker@Example.COM  ',
            'password' => 'fresh-scones-99',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('login_attempts', [
            'email' => 'baker@example.com',
            'status' => 'success',
            'ip_address' => '198.51.100.7',
        ]);
    }

    public function test_admin_routes_enforce_admin_middleware(): void
    {
        $member = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($member)->get('/admin')->assertForbidden();
        $this->actingAs($member)->get('/admin/users')->assertForbidden();
        $this->actingAs($member)->get('/admin/settings')->assertForbidden();
        $this->actingAs($member)->get('/admin/login-logs')->assertForbidden();
        $this->actingAs($member)->get('/admin/about')->assertForbidden();

        $this->actingAs($admin)->get('/admin')->assertRedirect('/admin/users');
        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/login-logs')->assertOk();
        $this->actingAs($admin)->get('/admin/about')->assertOk();
    }

    public function test_headless_artisan_user_cli_commands_work(): void
    {
        $this->artisan('user:create', [
            '--name' => 'First Admin',
            '--email' => 'Admin@Family.Test',
            '--password' => 'strongpass123',
        ])->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@family.test',
            'is_admin' => true,
        ]);

        $this->artisan('user:create', [
            '--name' => 'Aunty Sue',
            '--email' => 'sue@family.test',
            '--password' => 'strongpass123',
        ])->assertExitCode(0);

        $this->artisan('user:admin', ['email' => 'sue@family.test'])->assertExitCode(0);
        $this->assertTrue((bool) User::query()->where('email', 'sue@family.test')->value('is_admin'));

        $this->artisan('user:reset-password', [
            'email' => 'sue@family.test',
            '--password' => 'newpass12345',
        ])->assertExitCode(0);

        $this->artisan('user:list')->assertExitCode(0);
        $this->artisan('user:delete', ['email' => 'sue@family.test', '--force' => true])->assertExitCode(0);
        $this->assertDatabaseMissing('users', ['email' => 'sue@family.test']);
    }
}
