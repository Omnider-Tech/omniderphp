<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Exception\OmniderException;
use Omnider\Http\HttpClient;

/**
 * OAuth 2.1 Authorization Code + PKCE (S256).
 *
 * @see routes/oauthRoutes.js
 */
final class OAuth
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Build GET /oauth/authorize URL and PKCE material for a Connect button.
     *
     * @param array{
     *   client_id: string,
     *   redirect_uri: string,
     *   scope?: string|list<string>,
     *   state?: string,
     *   code_verifier?: string
     * } $params
     * @return array{url: string, state: string, code_verifier: string, code_challenge: string}
     */
    public function createAuthorizationUrl(array $params): array
    {
        $clientId = trim((string) ($params['client_id'] ?? ''));
        $redirectUri = trim((string) ($params['redirect_uri'] ?? ''));

        if ($clientId === '') {
            throw new OmniderException('client_id is required.');
        }
        if ($redirectUri === '') {
            throw new OmniderException('redirect_uri is required.');
        }

        $state = isset($params['state']) && is_string($params['state']) && $params['state'] !== ''
            ? $params['state']
            : $this->randomUrlSafe(32);

        $verifier = isset($params['code_verifier']) && is_string($params['code_verifier']) && $params['code_verifier'] !== ''
            ? $params['code_verifier']
            : $this->generateCodeVerifier();

        $this->assertValidCodeVerifier($verifier);
        $challenge = $this->codeChallengeS256($verifier);

        $query = [
            'response_type' => 'code',
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ];

        if (array_key_exists('scope', $params) && $params['scope'] !== null && $params['scope'] !== '') {
            $query['scope'] = $this->normalizeScope($params['scope']);
        }

        $url = $this->http->baseUri() . '/oauth/authorize?' . $this->buildQuery($query);

        return [
            'url' => $url,
            'state' => $state,
            'code_verifier' => $verifier,
            'code_challenge' => $challenge,
        ];
    }

    /**
     * POST /oauth/token (grant_type=authorization_code).
     *
     * @param array{
     *   code: string,
     *   redirect_uri: string,
     *   client_id: string,
     *   code_verifier: string
     * } $params
     * @return array<string, mixed>
     */
    public function exchangeCode(array $params): array
    {
        $code = trim((string) ($params['code'] ?? ''));
        $redirectUri = trim((string) ($params['redirect_uri'] ?? ''));
        $clientId = trim((string) ($params['client_id'] ?? ''));
        $verifier = (string) ($params['code_verifier'] ?? '');

        if ($code === '' || $redirectUri === '' || $clientId === '' || $verifier === '') {
            throw new OmniderException(
                'code, redirect_uri, client_id, and code_verifier are required.',
            );
        }

        return $this->http->postPublic('/oauth/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'client_id' => $clientId,
            'code_verifier' => $verifier,
        ]);
    }

    /**
     * POST /oauth/token (grant_type=refresh_token).
     *
     * @param array{refresh_token: string, client_id: string} $params
     * @return array<string, mixed>
     */
    public function refresh(array $params): array
    {
        $refreshToken = trim((string) ($params['refresh_token'] ?? ''));
        $clientId = trim((string) ($params['client_id'] ?? ''));

        if ($refreshToken === '' || $clientId === '') {
            throw new OmniderException('refresh_token and client_id are required.');
        }

        return $this->http->postPublic('/oauth/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id' => $clientId,
        ]);
    }

    /**
     * @param string|list<string> $scope
     */
    private function normalizeScope(string|array $scope): string
    {
        if (is_array($scope)) {
            $parts = [];
            foreach ($scope as $item) {
                $item = trim((string) $item);
                if ($item !== '') {
                    $parts[] = $item;
                }
            }

            return implode(' ', $parts);
        }

        return trim($scope);
    }

    private function generateCodeVerifier(): string
    {
        // 64 chars from unreserved set → within 43–128
        return $this->randomUrlSafe(64);
    }

    private function assertValidCodeVerifier(string $verifier): void
    {
        $len = strlen($verifier);
        if ($len < 43 || $len > 128 || preg_match('/^[A-Za-z0-9\-._~]+$/', $verifier) !== 1) {
            throw new OmniderException(
                'code_verifier must be 43–128 characters from [A-Za-z0-9-._~].',
            );
        }
    }

    private function codeChallengeS256(string $verifier): string
    {
        $hash = hash('sha256', $verifier, true);

        return rtrim(strtr(base64_encode($hash), '+/', '-_'), '=');
    }

    private function randomUrlSafe(int $length): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-._~';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }

    /**
     * @param array<string, string> $query
     */
    private function buildQuery(array $query): string
    {
        $parts = [];
        foreach ($query as $key => $value) {
            $parts[] = rawurlencode($key) . '=' . rawurlencode($value);
        }

        return implode('&', $parts);
    }
}
