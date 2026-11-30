<?php

namespace Wolf\Api;

use GuzzleHttp\Client;

/**
 * Access token of the website for the club API: OAuth client_credentials
 * grant of the auth server (client "wordpress", scope "api"). The token
 * carries the permissions of the client's roles (role "Site web").
 *
 * Cached in a transient until shortly before it expires.
 */
class TokenProvider
{
    private const TRANSIENT = 'wolf_api_access_token';
    /** Renew the token this many seconds before it expires. */
    private const MARGIN = 60;

    public function __construct(
        private readonly string $tokenEndpoint,
        private readonly string $clientId,
        private readonly string $clientSecret,
    ) {
    }

    /**
     * Client id and secret of the wolf-api settings, or by default those of the
     * OpenID Connect login plugin (same "wordpress" client).
     */
    public static function fromSettings(string $authBaseUri): self
    {
        $oidc = get_option('openid_connect_generic_settings', []);
        $oidc = is_array($oidc) ? $oidc : [];

        $clientId = (string) get_option('wolf_api_client_id', '');
        $clientSecret = (string) get_option('wolf_api_client_secret', '');

        return new self(
            rtrim($authBaseUri, '/') . '/oidc/token',
            $clientId !== '' ? $clientId : (string) ($oidc['client_id'] ?? 'wordpress'),
            $clientSecret !== '' ? $clientSecret : (string) ($oidc['client_secret'] ?? ''),
        );
    }

    public function token(): string
    {
        $token = get_transient(self::TRANSIENT);
        if (is_string($token) && $token !== '') {
            return $token;
        }

        $response = (new Client(['timeout' => 10]))->post($this->tokenEndpoint, [
            'form_params' => [
                'grant_type' => 'client_credentials',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'scope' => 'api',
            ],
        ]);
        $data = json_decode((string) $response->getBody(), true);
        if (!is_array($data) || empty($data['access_token'])) {
            throw new \RuntimeException('The auth server returned no access token.');
        }

        $ttl = max(1, (int) ($data['expires_in'] ?? 300) - self::MARGIN);
        set_transient(self::TRANSIENT, $data['access_token'], $ttl);

        return $data['access_token'];
    }

    /** Forgets the cached token (expired, revoked or credentials changed). */
    public static function forget(): void
    {
        delete_transient(self::TRANSIENT);
    }
}
