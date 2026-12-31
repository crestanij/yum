<?php

namespace Tests\Feature\Core;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_user_registers_as_admin_and_closes_invite_only_registration(): void
    {
        config(['app_manifest.auth.mode' => 'invite_only']);

        $this->post('/register', [
            'name' => 'First Owner',
            'email' => 'Owner@Example.COM',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect('/');

        $user = User::query()->where('email', 'owner@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_admin);

        $this->post('/logout');

        // Public registration is now closed
        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', [
            'name' => 'Second User',
            'email' => 'second@example.com',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertForbidden();
    }

    public function test_users_can_authenticate_with_mixed_case_email(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'password' => Hash::make('SecretPass123!'),
        ]);

        $this->post('/login', [
            'email' => 'Member@EXAMPLE.com',
            'password' => 'SecretPass123!',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_update_profile_and_password_in_settings(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $this->actingAs($user)
            ->get('/settings/profile')
            ->assertOk();

        $this->actingAs($user)
            ->patch('/settings/profile', [
                'name' => 'Updated Name',
                'email' => 'UPDATED@example.com',
            ])->assertRedirect();

        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->assertSame('updated@example.com', $user->fresh()->email);

        $this->actingAs($user)
            ->put('/settings/password', [
                'current_password' => 'OldPassword123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ])->assertRedirect();

        $this->assertTrue(Hash::check('NewPassword456!', $user->fresh()->password));
    }
}
