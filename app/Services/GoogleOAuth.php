<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Google's OAuth 2.0 web-server flow with PKCE, used by Settings > Integrations
 * and by every sync that runs on a stored refresh token.
 */
class GoogleOAuth
{
    public const SCOPES = [
        'gsc' => 'https://www.googleapis.com/auth/webmasters.readonly',
        'ads' => 'https://www.googleapis.com/auth/adwords',
    ];

    private const AUTHORIZE = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN = 'https://oauth2.googleapis.com/token';

    private const REVOKE = 'https://oauth2.googleapis.com/revoke';

    /** @return array{client_id: string, client_secret: string} */
    public function client(): array
    {
        return [
            'client_id' => (string) config('google-marketing.oauth.client_id'),
            'client_secret' => (string) config('google-marketing.oauth.client_secret'),
        ];
    }

    public function isConfigured(): bool
    {
        return ! in_array('', $this->client(), true);
    }

    public function redirectUri(): string
    {
        return (string) (config('google-marketing.oauth.redirect_uri') ?: route('integrations.callback'));
    }

    public function authorizationUrl(string $source, string $state, string $verifier): string
    {
        return self::AUTHORIZE.'?'.http_build_query([
            'client_id' => $this->client()['client_id'],
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email '.self::SCOPES[$source],
            'access_type' => 'offline',
            // Without consent Google omits the refresh token on a repeat sign-in.
            'prompt' => 'consent select_account',
            'include_granted_scopes' => 'false',
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{refresh_token: string, access_token: string, email: ?string, scopes: list<string>} */
    public function exchange(string $code, string $verifier): array
    {
        $response = Http::asForm()->connectTimeout(10)->timeout(30)->post(self::TOKEN, $this->client() + [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $verifier,
            'redirect_uri' => $this->redirectUri(),
        ]);
        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            throw new RuntimeException('Google could not complete the sign-in. Check the OAuth client ID, secret and redirect URI, then try again.');
        }
        $refresh = $response->json('refresh_token');
        if (! is_string($refresh) || $refresh === '') {
            throw new RuntimeException('Google did not grant offline access. Remove this app at myaccount.google.com/permissions, then connect again.');
        }

        // The ID token came straight from Google's token endpoint over TLS, so
        // its claims can be read without verifying the signature.
        $claims = json_decode(base64_decode(strtr(explode('.', (string) $response->json('id_token'))[1] ?? '', '-_', '+/')), true);

        return [
            'refresh_token' => $refresh,
            'access_token' => $response->json('access_token'),
            'email' => is_string($claims['email'] ?? null) ? $claims['email'] : null,
            'scopes' => array_values(array_filter(explode(' ', (string) $response->json('scope')))),
        ];
    }

    /** @param  array{client_id: string, client_secret: string}|null  $client */
    public function accessToken(string $refreshToken, ?array $client = null): string
    {
        $response = Http::asForm()->connectTimeout(10)->timeout(30)->post(self::TOKEN, ($client ?? $this->client()) + [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);
        if ($response->json('error') === 'invalid_grant') {
            throw new GoogleReauthRequired;
        }
        $token = $response->json('access_token');
        if (! $response->successful() || ! is_string($token) || $token === '') {
            throw new RuntimeException('Could not refresh Google access.', $response->status());
        }

        return $token;
    }

    /** Best effort: a token Google already dropped needs no revoking. */
    public function revoke(string $token): void
    {
        try {
            Http::asForm()->connectTimeout(5)->timeout(10)->post(self::REVOKE, ['token' => $token]);
        } catch (Throwable) {
        }
    }
}
