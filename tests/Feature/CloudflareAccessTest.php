<?php

namespace Tests\Feature;

use App\Models\LoginAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudflareAccessTest extends TestCase
{
    use RefreshDatabase;

    private string $teamDomain = 'https://family-yum.cloudflareaccess.com';

    private string $aud = 'yum-test-audience-tag';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('cf_access_jwks');
        Config::set('services.cloudflare_access.enabled', true);
        Config::set('services.cloudflare_access.team_domain', $this->teamDomain);
        Config::set('services.cloudflare_access.aud', $this->aud);
    }

    public function test_valid_jwt_authenticates_existing_user_case_insensitively(): void
    {
        $key = $this->generateRsaKey('kid-1');
        $user = User::factory()->create(['email' => 'nana@example.com', 'is_admin' => true]);

        Http::fake([
            $this->teamDomain.'/cdn-cgi/access/certs' => Http::response(['keys' => [$key['jwk']]], 200),
        ]);

        $jwt = $this->signJwt($key['private'], 'kid-1', [
            'iss' => $this->teamDomain,
            'aud' => [$this->aud],
            'email' => 'Nana@Example.COM',
            'exp' => time() + 300,
        ]);

        $response = $this->withHeaders([
            'Cf-Access-Jwt-Assertion' => $jwt,
            'CF-Connecting-IP' => '203.0.113.42',
        ])->get('/');

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('login_attempts', [
            'email' => 'nana@example.com',
            'status' => 'success',
            'auth_method' => 'cloudflare_access',
            'ip_address' => '203.0.113.42',
        ]);
    }

    public function test_rotated_kid_triggers_one_time_jwks_refresh_and_succeeds(): void
    {
        $oldKey = $this->generateRsaKey('kid-old');
        $newKey = $this->generateRsaKey('kid-new');
        $user = User::factory()->create(['email' => 'chef@example.com']);

        Cache::put('cf_access_jwks', [$oldKey['jwk']], 3600);

        Http::fake([
            $this->teamDomain.'/cdn-cgi/access/certs' => Http::response(['keys' => [$oldKey['jwk'], $newKey['jwk']]], 200),
        ]);

        $jwt = $this->signJwt($newKey['private'], 'kid-new', [
            'iss' => $this->teamDomain,
            'aud' => [$this->aud],
            'email' => 'chef@example.com',
            'exp' => time() + 300,
        ]);

        $response = $this->withHeaders(['Cf-Access-Jwt-Assertion' => $jwt])->get('/');

        $response->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_token_missing_exp_claim_is_rejected_with_401(): void
    {
        $key = $this->generateRsaKey('kid-1');
        User::factory()->create(['email' => 'chef@example.com']);

        Http::fake([
            $this->teamDomain.'/cdn-cgi/access/certs' => Http::response(['keys' => [$key['jwk']]], 200),
        ]);

        $jwt = $this->signJwt($key['private'], 'kid-1', [
            'iss' => $this->teamDomain,
            'aud' => [$this->aud],
            'email' => 'chef@example.com',
        ]);

        $response = $this->withHeaders(['Cf-Access-Jwt-Assertion' => $jwt])->get('/');

        $response->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_unregistered_email_is_rejected_in_invite_only_mode(): void
    {
        $key = $this->generateRsaKey('kid-1');
        User::factory()->create(['email' => 'admin@example.com', 'is_admin' => true]);

        Http::fake([
            $this->teamDomain.'/cdn-cgi/access/certs' => Http::response(['keys' => [$key['jwk']]], 200),
        ]);

        $jwt = $this->signJwt($key['private'], 'kid-1', [
            'iss' => $this->teamDomain,
            'aud' => [$this->aud],
            'email' => 'stranger@example.com',
            'exp' => time() + 300,
        ]);

        $response = $this->withHeaders(['Cf-Access-Jwt-Assertion' => $jwt])->get('/');

        $response->assertUnauthorized();
        $this->assertGuest();
        $this->assertDatabaseHas('login_attempts', [
            'email' => 'stranger@example.com',
            'status' => 'failed',
            'auth_method' => 'cloudflare_access',
            'failure_reason' => 'invite_only_unregistered',
        ]);
    }

    /**
     * @return array{private: \OpenSSLAsymmetricKey, jwk: array<string, string>}
     */
    private function generateRsaKey(string $kid): array
    {
        $config = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $private = @openssl_pkey_new($config);
        if ($private === false) {
            $phpDir = dirname(PHP_BINARY);
            $candidates = [
                $phpDir.DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
                $phpDir.DIRECTORY_SEPARATOR.'openssl.cnf',
            ];
            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    $config['config'] = $candidate;
                    $private = @openssl_pkey_new($config);
                    if ($private !== false) {
                        break;
                    }
                }
            }
        }

        if ($private === false) {
            $tmpCnf = sys_get_temp_dir().DIRECTORY_SEPARATOR.'yum_test_openssl.cnf';
            file_put_contents($tmpCnf, "[req]\ndistinguished_name = req_dn\n[req_dn]\n");
            $config['config'] = $tmpCnf;
            $private = openssl_pkey_new($config);
        }

        $this->assertNotFalse($private, 'Failed to generate RSA test keypair: '.(openssl_error_string() ?: 'unknown error'));
        $details = openssl_pkey_get_details($private);
        $this->assertIsArray($details);

        return [
            'private' => $private,
            'jwk' => [
                'kty' => 'RSA',
                'kid' => $kid,
                'alg' => 'RS256',
                'use' => 'sig',
                'n' => $this->base64UrlEncode($details['rsa']['n']),
                'e' => $this->base64UrlEncode($details['rsa']['e']),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function signJwt(\OpenSSLAsymmetricKey $private, string $kid, array $claims): string
    {
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $kid]));
        $payload = $this->base64UrlEncode((string) json_encode($claims));
        $signature = '';
        openssl_sign("{$header}.{$payload}", $signature, $private, OPENSSL_ALGO_SHA256);

        return "{$header}.{$payload}.".$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
