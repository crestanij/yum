<?php

namespace Tests\Feature\Core;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudflareAccessTest extends TestCase
{
    use RefreshDatabase;

    private function generateRsaPair(): array
    {
        $key = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);

        // Fallback config path for Windows OpenSSL if default fails
        if ($key === false) {
            $this->markTestSkipped('OpenSSL RSA key generation is unavailable in this environment.');
        }

        $details = openssl_pkey_get_details($key);

        return [
            'private' => $key,
            'n' => $this->base64UrlEncode($details['rsa']['n']),
            'e' => $this->base64UrlEncode($details['rsa']['e']),
        ];
    }

    private function signJwt(array $payload, $privateKey, string $kid = 'kid-1'): string
    {
        $header = ['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $kid];
        $segments = [
            $this->base64UrlEncode(json_encode($header)),
            $this->base64UrlEncode(json_encode($payload)),
        ];
        $signature = '';
        openssl_sign(implode('.', $segments), $signature, $privateKey, OPENSSL_ALGO_SHA256);
        $segments[] = $this->base64UrlEncode($signature);

        return implode('.', $segments);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public function test_valid_jwt_authenticates_and_rotates_kid(): void
    {
        $pair1 = $this->generateRsaPair();
        $pair2 = $this->generateRsaPair();

        config([
            'services.cloudflare_access.enabled' => true,
            'services.cloudflare_access.team_domain' => 'https://example.cloudflareaccess.com',
            'services.cloudflare_access.aud' => 'test-aud',
        ]);

        Cache::forget('cf_access_jwks');

        Http::fakeSequence()
            ->push(['keys' => [['kty' => 'RSA', 'kid' => 'kid-1', 'n' => $pair1['n'], 'e' => $pair1['e']]]])
            ->push(['keys' => [['kty' => 'RSA', 'kid' => 'kid-2', 'n' => $pair2['n'], 'e' => $pair2['e']]]]);

        $jwt1 = $this->signJwt([
            'iss' => 'https://example.cloudflareaccess.com',
            'aud' => ['test-aud'],
            'email' => 'Admin@Example.com',
            'name' => 'First Admin',
            'exp' => time() + 300,
        ], $pair1['private'], 'kid-1');

        $this->withHeader('Cf-Access-Jwt-Assertion', $jwt1)
            ->get('/settings/profile')
            ->assertOk();

        $user = User::query()->where('email', 'admin@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->is_admin);

        // Rotate kid to force JWKS refresh
        $jwt2 = $this->signJwt([
            'iss' => 'https://example.cloudflareaccess.com',
            'aud' => 'test-aud',
            'email' => 'admin@example.com',
            'exp' => time() + 300,
        ], $pair2['private'], 'kid-2');

        $this->withHeader('Cf-Access-Jwt-Assertion', $jwt2)
            ->get('/settings/profile')
            ->assertOk();
    }

    public function test_jwt_missing_exp_is_rejected(): void
    {
        $pair = $this->generateRsaPair();

        config([
            'services.cloudflare_access.enabled' => true,
            'services.cloudflare_access.team_domain' => 'https://example.cloudflareaccess.com',
            'services.cloudflare_access.aud' => 'test-aud',
        ]);

        Cache::forget('cf_access_jwks');
        Http::fake([
            'https://example.cloudflareaccess.com/cdn-cgi/access/certs' => Http::response([
                'keys' => [['kty' => 'RSA', 'kid' => 'kid-1', 'n' => $pair['n'], 'e' => $pair['e']]],
            ]),
        ]);

        $jwt = $this->signJwt([
            'iss' => 'https://example.cloudflareaccess.com',
            'aud' => 'test-aud',
            'email' => 'admin@example.com',
        ], $pair['private'], 'kid-1');

        $this->withHeader('Cf-Access-Jwt-Assertion', $jwt)
            ->get('/settings/profile')
            ->assertStatus(401);
    }

    public function test_unregistered_email_is_rejected_in_invite_only_mode(): void
    {
        User::factory()->create(['email' => 'owner@example.com', 'is_admin' => true]);
        $pair = $this->generateRsaPair();

        config([
            'app_manifest.auth.mode' => 'invite_only',
            'services.cloudflare_access.enabled' => true,
            'services.cloudflare_access.team_domain' => 'https://example.cloudflareaccess.com',
            'services.cloudflare_access.aud' => 'test-aud',
        ]);

        Cache::forget('cf_access_jwks');
        Http::fake([
            'https://example.cloudflareaccess.com/cdn-cgi/access/certs' => Http::response([
                'keys' => [['kty' => 'RSA', 'kid' => 'kid-1', 'n' => $pair['n'], 'e' => $pair['e']]],
            ]),
        ]);

        $jwt = $this->signJwt([
            'iss' => 'https://example.cloudflareaccess.com',
            'aud' => 'test-aud',
            'email' => 'stranger@example.com',
            'exp' => time() + 300,
        ], $pair['private'], 'kid-1');

        $this->withHeader('Cf-Access-Jwt-Assertion', $jwt)
            ->get('/settings/profile')
            ->assertStatus(401);

        $this->assertDatabaseHas('login_attempts', [
            'email' => 'stranger@example.com',
            'failure_reason' => 'invite_only_unregistered',
        ]);
    }
}
