<?php

namespace App\Core\Http\Middleware;

use App\Core\Services\LoginAttemptService;
use App\Core\Services\UserManagementService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class VerifyCloudflareAccess
{
    public function __construct(
        private readonly UserManagementService $users,
        private readonly LoginAttemptService $loginAttempts,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('services.cloudflare_access.enabled')) {
            return $next($request);
        }

        $exempt = config('app_manifest.auth.cloudflare_exempt', ['up']);
        if (! is_array($exempt)) {
            $exempt = ['up'];
        }
        if (! in_array('up', $exempt, true)) {
            $exempt[] = 'up';
        }

        if ($request->is(...$exempt)) {
            return $next($request);
        }

        $jwt = $request->header('Cf-Access-Jwt-Assertion') ?: $request->cookie('CF_Authorization');
        if (! is_string($jwt) || trim($jwt) === '') {
            return response('Missing Cloudflare Access token.', 401);
        }

        $claims = $this->verifyJwt(trim($jwt));
        if ($claims === null) {
            return response('Invalid Cloudflare Access token.', 401);
        }

        $email = isset($claims['email']) && is_string($claims['email'])
            ? $this->users->normalizeEmail($claims['email'])
            : '';

        if ($email === '') {
            return response('Cloudflare Access token missing email claim.', 401);
        }

        $user = $this->users->findByEmail($email);

        if (! $user) {
            if ($this->users->isRegistrationOpen()) {
                $user = $this->users->createUser(
                    name: is_string($claims['name'] ?? null) ? $claims['name'] : $email,
                    email: $email,
                    isAdmin: null,
                    markEmailVerified: true,
                );
            } else {
                $this->loginAttempts->record(
                    request: $request,
                    email: $email,
                    status: 'failed',
                    authMethod: 'cloudflare_access',
                    failureReason: 'invite_only_unregistered',
                );

                return response('Account is not invited to this application.', 401);
            }
        }

        if (! Auth::check() || Auth::id() !== $user->id) {
            Auth::login($user, remember: true);
            $this->loginAttempts->record(
                request: $request,
                email: $email,
                status: 'success',
                authMethod: 'cloudflare_access',
                user: $user,
            );
        }

        return $next($request);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function verifyJwt(string $jwt): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $claims = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($sigB64);

        if (! is_array($header) || ! is_array($claims) || $signature === '') {
            return null;
        }

        if (($header['alg'] ?? null) !== 'RS256' || ! is_string($header['kid'] ?? null)) {
            return null;
        }

        $teamDomain = rtrim((string) config('services.cloudflare_access.team_domain'), '/');
        $aud = (string) config('services.cloudflare_access.aud');
        if ($teamDomain === '' || $aud === '') {
            return null;
        }

        // Strict claims validation: exp is required
        if (! isset($claims['exp']) || ! is_numeric($claims['exp']) || (int) $claims['exp'] <= time()) {
            return null;
        }

        if (isset($claims['nbf']) && is_numeric($claims['nbf']) && (int) $claims['nbf'] > time() + 30) {
            return null;
        }

        if (rtrim((string) ($claims['iss'] ?? ''), '/') !== $teamDomain) {
            return null;
        }

        $claimAud = $claims['aud'] ?? null;
        $audMatches = is_array($claimAud)
            ? in_array($aud, $claimAud, true)
            : $claimAud === $aud;

        if (! $audMatches) {
            return null;
        }

        $kid = $header['kid'];
        $jwk = $this->findJwk($teamDomain, $kid, forceRefresh: false)
            ?? $this->findJwk($teamDomain, $kid, forceRefresh: true);

        if (! is_array($jwk)) {
            return null;
        }

        $pem = $this->jwkToPem($jwk);
        if ($pem === null) {
            return null;
        }

        $verified = openssl_verify(
            "{$headerB64}.{$payloadB64}",
            $signature,
            $pem,
            OPENSSL_ALGO_SHA256,
        );

        return $verified === 1 ? $claims : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findJwk(string $teamDomain, string $kid, bool $forceRefresh): ?array
    {
        if ($forceRefresh) {
            Cache::forget('cf_access_jwks');
        }

        $keys = Cache::remember('cf_access_jwks', 3600, function () use ($teamDomain): array {
            $response = Http::timeout(8)->get("{$teamDomain}/cdn-cgi/access/certs");
            if (! $response->successful()) {
                return [];
            }

            $data = $response->json();

            return is_array($data['keys'] ?? null) ? $data['keys'] : [];
        });

        foreach ($keys as $key) {
            if (is_array($key) && ($key['kid'] ?? null) === $kid) {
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
        if (($jwk['kty'] ?? null) !== 'RSA' || ! is_string($jwk['n'] ?? null) || ! is_string($jwk['e'] ?? null)) {
            return null;
        }

        $modulus = $this->base64UrlDecode($jwk['n']);
        $exponent = $this->base64UrlDecode($jwk['e']);
        if ($modulus === '' || $exponent === '') {
            return null;
        }

        $rsaPublicKey = $this->asn1Sequence(
            $this->asn1Integer($modulus).$this->asn1Integer($exponent)
        );

        $algorithmIdentifier = $this->asn1Sequence(
            "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00"
        );

        $bitString = "\x03".$this->asn1Length(strlen($rsaPublicKey) + 1)."\x00".$rsaPublicKey;
        $spki = $this->asn1Sequence($algorithmIdentifier.$bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(base64_encode($spki), 64, "\n")
            ."-----END PUBLIC KEY-----\n";
    }

    private function asn1Sequence(string $data): string
    {
        return "\x30".$this->asn1Length(strlen($data)).$data;
    }

    private function asn1Integer(string $data): string
    {
        $data = ltrim($data, "\x00");
        if ($data === '') {
            $data = "\x00";
        }
        if ((ord($data[0]) & 0x80) !== 0) {
            $data = "\x00".$data;
        }

        return "\x02".$this->asn1Length(strlen($data)).$data;
    }

    private function asn1Length(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    private function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder > 0) {
            $input .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($input, '-_', '+/'), true);

        return is_string($decoded) ? $decoded : '';
    }
}
