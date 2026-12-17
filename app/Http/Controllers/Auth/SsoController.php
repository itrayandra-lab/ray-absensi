<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SsoUserProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Login SSO Raycorp (OIDC authorization code + PKCE S256). Login password lokal tetap dipakai sebagai fallback.
 * Lihat dokumentasi "SSO OIDC — RAYCORP".
 */
class SsoController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $config = config('services.ssoraycorp');

        $state = Str::random(40);
        $nonce = Str::random(40);

        // PKCE: verifier disimpan di session, hanya challenge SHA-256 yang dikirim ke IdP.
        $verifier = Str::random(80);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $request->session()->put('sso_state', $state);
        $request->session()->put('sso_nonce', $nonce);
        $request->session()->put('sso_pkce_verifier', $verifier);

        $query = http_build_query([
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        return redirect()->away(rtrim($config['issuer'], '/').'/oauth/authorize?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $config = config('services.ssoraycorp');

        if ($request->query('error')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'SSO login was canceled or failed: '.$request->query('error')]);
        }

        $state = $request->query('state');
        if (! $state || ! hash_equals((string) $request->session()->get('sso_state'), $state)) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Invalid SSO state. Please try signing in again.']);
        }

        $verifier = $request->session()->pull('sso_pkce_verifier');
        $nonce = $request->session()->pull('sso_nonce');
        $request->session()->forget('sso_state');

        $tokenRequest = Http::asForm();
        $tokenData = [
            'grant_type' => 'authorization_code',
            'code' => $request->query('code'),
            'redirect_uri' => $config['redirect_uri'],
            'code_verifier' => $verifier,
        ];

        if (! empty($config['client_secret'])) {
            // Confidential client
            $tokenRequest->withBasicAuth($config['client_id'], $config['client_secret']);
        } else {
            // Public client: client_id di body, bukti kepemilikan = PKCE verifier
            $tokenData['client_id'] = $config['client_id'];
        }

        $tokenResponse = $tokenRequest->post(rtrim($config['issuer'], '/').'/oauth/token', $tokenData);

        if ($tokenResponse->failed() || ! $tokenResponse->json('access_token')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'SSO token exchange failed. Please try again.']);
        }

        $accessToken = $tokenResponse->json('access_token');

        if ($tokenResponse->json('id_token')) {
            $this->verifyIdToken($tokenResponse->json('id_token'), $config, $nonce);
        }

        $profileResponse = Http::withToken($accessToken)
            ->get(rtrim($config['issuer'], '/').'/oauth/userinfo');

        if ($profileResponse->failed() || ! $profileResponse->json('email')) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Could not retrieve your profile from SSO Raycorp.']);
        }

        $profile = $profileResponse->json();

        $user = app(SsoUserProvisioner::class)->provision($profile);

        Auth::login($user, false);
        $request->session()->regenerate();

        return redirect()->intended(route('home', absolute: false));
    }

    /** Verifikasi signature id_token dengan JWKS issuer, plus iss/aud/exp/nonce. */
    protected function verifyIdToken(string $idToken, array $config, ?string $nonce): void
    {
        $parts = explode('.', $idToken);
        abort_if(count($parts) !== 3, 401, 'Invalid id_token format');

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $payload = json_decode($this->base64UrlDecode($payloadB64), true);

        abort_if(($payload['iss'] ?? null) !== rtrim($config['issuer'], '/'), 401, 'Invalid id_token issuer');
        abort_if(($payload['aud'] ?? null) !== $config['client_id'], 401, 'Invalid id_token audience');
        abort_if(($payload['exp'] ?? 0) < time(), 401, 'id_token expired');
        abort_if(! $nonce || ($payload['nonce'] ?? null) !== $nonce, 401, 'Invalid id_token nonce');

        $jwks = Http::get(rtrim($config['issuer'], '/').'/oauth/jwks')->json('keys', []);

        foreach ($jwks as $jwk) {
            if (($jwk['kty'] ?? null) !== 'RSA') {
                continue;
            }
            if (! empty($header['kid']) && ($jwk['kid'] ?? null) && $jwk['kid'] !== $header['kid']) {
                continue;
            }

            $pem = $this->jwkToPem($jwk['n'], $jwk['e']);
            $signature = $this->base64UrlDecode($signatureB64);
            $valid = openssl_verify($headerB64.'.'.$payloadB64, $signature, openssl_pkey_get_public($pem), OPENSSL_ALGO_SHA256);

            abort_if($valid !== 1, 401, 'Invalid id_token signature');

            return;
        }

        abort(401, 'No matching JWKS key for id_token');
    }

    /** Ubah JWK RSA (n, e) jadi PEM public key via DER manual. */
    protected function jwkToPem(string $n, string $e): string
    {
        $derInt = function (string $bytes) {
            if (strlen($bytes) > 0 && (ord($bytes[0]) & 0x80)) {
                $bytes = "\x00".$bytes;
            }

            return "\x02".$this->derLength(strlen($bytes)).$bytes;
        };

        $modulus = $derInt($this->base64UrlDecode($n));
        $exponent = $derInt($this->base64UrlDecode($e));
        $rsaKey = "\x30".$this->derLength(strlen($modulus) + strlen($exponent)).$modulus.$exponent;

        $algId = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $bitString = "\x03".$this->derLength(strlen($rsaKey) + 1)."\x00".$rsaKey;
        $spki = "\x30".$this->derLength(strlen($algId) + strlen($bitString)).$algId.$bitString;

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($spki), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    protected function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = '';
        while ($length > 0) {
            $bytes = chr($length & 0x7F).$bytes;
            $length >>= 8;
        }

        return chr(0x80 | strlen($bytes)).$bytes;
    }

    protected function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'), true) ?: '';
    }
}
