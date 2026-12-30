<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\LoginAttemptService;
use App\Services\UserManagementService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class VerifyCloudflareAccess
{
    public function __construct(
        private readonly UserManagementService $userManagement,
        private readonly LoginAttemptService $loginAttempts,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('services.cloudflare_access.enabled') || $request->is('up')) {
            return $next($request);
        }

        $jwt = $request->header('Cf-Access-Jwt-Assertion')
            ?: $request->cookie('CF_Authorization');

        if (! is_string($jwt) || trim($jwt) === '') {
            $this->loginAttempts->record($request, 'unknown', 'failed', 'cloudflare_access', 'missing_jwt');
            abort(401, 'Cloudflare Access token missing.');
        }

        $teamDomain = rtrim((string) config('services.cloudflare_access.team_domain', ''), '/');
        $expectedAud = (string) config('services.cloudflare_access.aud', '');

        if ($teamDomain === '' || $expectedAud === '') {
            abort(500, 'Cloudflare Access is enabled but team_domain or aud is not configured.');
        }

        $claims = $this->verifyJwt($jwt, $teamDomain, $expectedAud);
        if ($claims === null) {
            $this->loginAttempts->record($request, 'unknown', 'failed', 'cloudflare_access', 'invalid_jwt');
            abort(401, 'Invalid Cloudflare Access token.');
        }

        $email = mb_strtolower(trim((string) ($claims['email'] ?? '')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->loginAttempts->record($request, $email ?: 'unknown', 'failed', 'cloudflare_access', 'missing_email_claim');
            abort(401, 'Cloudflare Access token is missing a valid email claim.');
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            if (! User::query()->exists()) {
                $displayName = trim((string) ($claims['name'] ?? '')) ?: Str::headline(Str::before($email, '@'));
                $user = $this->userManagement->createUser(
                    name: $displayName,
                    email: $email,
                    password: Str::password(32),
                    isAdmin: true,
                );
            } else {
                $this->loginAttempts->record($request, $email, 'failed', 'cloudflare_access', 'invite_only_unregistered');
                abort(401, 'Your email is not registered for this invite-only cookbook.');
            }
        }

        if (! Auth::check() || Auth::id() !== $user->id) {
            Auth::login($user, remember: true);
            $this->loginAttempts->record($request, $email, 'success', 'cloudflare_access', null, $user->id);
        }

        return $next($request);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function verifyJwt(string $jwt, string $teamDomain, string $expectedAud): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;

        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $claims = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($signatureB64);

        if (! is_array($header) || ! is_array($claims) || $signature === '') {
            return null;
        }

        if (($header['alg'] ?? null) !== 'RS256') {
            return null;
        }

        // Strictly require exp claim and ensure token is not expired.
        if (! isset($claims['exp']) || ! is_numeric($claims['exp']) || (int) $claims['exp'] <= time()) {
            return null;
        }

        if (isset($claims['nbf']) && is_numeric($claims['nbf']) && (int) $claims['nbf'] > time() + 30) {
            return null;
        }

        $iss = rtrim((string) ($claims['iss'] ?? ''), '/');
        if ($iss !== $teamDomain) {
            return null;
        }

        $aud = $claims['aud'] ?? null;
        $audMatches = is_array($aud) ? in_array($expectedAud, $aud, true) : $aud === $expectedAud;
        if (! $audMatches) {
            return null;
        }

        $kid = isset($header['kid']) && is_string($header['kid']) ? $header['kid'] : null;
        $jwks = $this->fetchJwks($teamDomain, forceRefresh: false);
        $jwk = $this->findJwk($jwks, $kid);

        // One-time refresh on key rotation when kid is not found in cached JWKS.
        if ($jwk === null && $kid !== null) {
            $jwks = $this->fetchJwks($teamDomain, forceRefresh: true);
            $jwk = $this->findJwk($jwks, $kid);
        }

        if ($jwk === null) {
            return null;
        }

        $pem = $this->jwkToPem($jwk);
        if ($pem === null) {
            return null;
        }

        $verified = openssl_verify("{$headerB64}.{$payloadB64}", $signature, $pem, OPENSSL_ALGO_SHA256);

        return $verified === 1 ? $claims : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchJwks(string $teamDomain, bool $forceRefresh): array
    {
        if ($forceRefresh) {
            Cache::forget('cf_access_jwks');
        }

        return Cache::remember('cf_access_jwks', 3600, function () use ($teamDomain): array {
            $response = Http::timeout(5)->acceptJson()->get("{$teamDomain}/cdn-cgi/access/certs");
            if (! $response->successful()) {
                return [];
            }

            $keys = $response->json('keys');

            return is_array($keys) ? $keys : [];
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $jwks
     * @return array<string, mixed>|null
     */
    private function findJwk(array $jwks, ?string $kid): ?array
    {
        foreach ($jwks as $key) {
            if (! is_array($key) || ($key['kty'] ?? null) !== 'RSA') {
                continue;
            }
            if ($kid === null || ($key['kid'] ?? null) === $kid) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $jwk
     */
    private function jwkToPem(array $jwk): ?string
    {
        if (! isset($jwk['n'], $jwk['e']) || ! is_string($jwk['n']) || ! is_string($jwk['e'])) {
            return null;
        }

        $modulus = $this->base64UrlDecode($jwk['n']);
        $exponent = $this->base64UrlDecode($jwk['e']);

        if ($modulus === '' || $exponent === '') {
            return null;
        }

        $rsaPublicKey = $this->encodeDerSequence(
            $this->encodeDerInteger($modulus).$this->encodeDerInteger($exponent)
        );

        $bitString = "\x03".$this->encodeDerLength(strlen($rsaPublicKey) + 1)."\x00".$rsaPublicKey;
        $algorithmIdentifier = hex2bin('300d06092a864886f70d0101010500');
        if ($algorithmIdentifier === false) {
            return null;
        }

        $spki = $this->encodeDerSequence($algorithmIdentifier.$bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($spki), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
    }

    private function encodeDerSequence(string $data): string
    {
        return "\x30".$this->encodeDerLength(strlen($data)).$data;
    }

    private function encodeDerInteger(string $bytes): string
    {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '') {
            $bytes = "\x00";
        }
        if ((ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00".$bytes;
        }

        return "\x02".$this->encodeDerLength(strlen($bytes)).$bytes;
    }

    private function encodeDerLength(int $length): string
    {
        if ($length < 128) {
            return chr($length);
        }

        $temp = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($temp)).$temp;
    }

    private function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($input, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }
}
