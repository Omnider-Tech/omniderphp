<?php

declare(strict_types=1);

namespace Omnider\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Omnider\Client;
use Omnider\Exception\OmniderException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class OAuthTest extends TestCase
{
    /** @var list<array{request: RequestInterface, options: array<string, mixed>}> */
    private array $history = [];

    /**
     * @param list<Response> $responses
     */
    private function clientWithMocks(array $responses, string $apiKey = ''): Client
    {
        $this->history = [];
        $mock = new MockHandler($responses);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));

        $guzzle = new GuzzleClient([
            'handler' => $stack,
            'base_uri' => 'https://rest.example.test/',
            'http_errors' => false,
        ]);

        return new Client($apiKey, [
            'base_uri' => 'https://rest.example.test',
            'guzzle' => $guzzle,
        ]);
    }

    private function lastRequest(): RequestInterface
    {
        $this->assertNotEmpty($this->history);

        return $this->history[array_key_last($this->history)]['request'];
    }

    public function test_create_authorization_url_builds_pkce_s256_link(): void
    {
        $client = new Client('', ['base_uri' => 'https://rest.example.test']);

        // RFC 7636 appendix B
        $verifier = 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk';
        $expectedChallenge = 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM';

        $result = $client->oauth()->createAuthorizationUrl([
            'client_id' => 'omnider-mcp',
            'redirect_uri' => 'https://app.example.com/oauth/callback',
            'scope' => ['contacts:list', 'messages:send'],
            'state' => 'demo-state',
            'code_verifier' => $verifier,
        ]);

        $this->assertSame($verifier, $result['code_verifier']);
        $this->assertSame($expectedChallenge, $result['code_challenge']);
        $this->assertSame('demo-state', $result['state']);

        $parts = parse_url($result['url']);
        $this->assertSame('https', $parts['scheme']);
        $this->assertSame('rest.example.test', $parts['host']);
        $this->assertSame('/oauth/authorize', $parts['path']);

        parse_str($parts['query'] ?? '', $query);
        $this->assertSame('code', $query['response_type']);
        $this->assertSame('omnider-mcp', $query['client_id']);
        $this->assertSame('https://app.example.com/oauth/callback', $query['redirect_uri']);
        $this->assertSame('contacts:list messages:send', $query['scope']);
        $this->assertSame('demo-state', $query['state']);
        $this->assertSame($expectedChallenge, $query['code_challenge']);
        $this->assertSame('S256', $query['code_challenge_method']);
    }

    public function test_create_authorization_url_generates_state_and_verifier(): void
    {
        $client = new Client('', ['base_uri' => 'https://rest.example.test']);

        $result = $client->oauth()->createAuthorizationUrl([
            'client_id' => 'my-app',
            'redirect_uri' => 'https://app.example.com/cb',
        ]);

        $this->assertNotSame('', $result['state']);
        $this->assertGreaterThanOrEqual(43, strlen($result['code_verifier']));
        $this->assertLessThanOrEqual(128, strlen($result['code_verifier']));
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-._~]+$/', $result['code_verifier']);
        $this->assertStringContainsString('code_challenge=', $result['url']);
    }

    public function test_create_authorization_url_requires_client_and_redirect(): void
    {
        $client = new Client('', ['base_uri' => 'https://rest.example.test']);

        $this->expectException(OmniderException::class);
        $client->oauth()->createAuthorizationUrl([
            'client_id' => '',
            'redirect_uri' => 'https://app.example.com/cb',
        ]);
    }

    public function test_exchange_code_posts_token_without_auth_headers(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'access_token' => 'access-1',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'refresh_token' => 'refresh-1',
                'scope' => 'contacts:list',
            ], JSON_THROW_ON_ERROR)),
        ]);

        $res = $client->oauth()->exchangeCode([
            'code' => 'auth-code',
            'redirect_uri' => 'https://app.example.com/oauth/callback',
            'client_id' => 'omnider-mcp',
            'code_verifier' => 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk',
        ]);

        $request = $this->lastRequest();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/oauth/token', $request->getUri()->getPath());
        $this->assertSame('', $request->getHeaderLine('Authorization'));
        $this->assertSame('', $request->getHeaderLine('X-API-Token'));

        $body = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('authorization_code', $body['grant_type']);
        $this->assertSame('auth-code', $body['code']);
        $this->assertSame('https://app.example.com/oauth/callback', $body['redirect_uri']);
        $this->assertSame('omnider-mcp', $body['client_id']);
        $this->assertSame('dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk', $body['code_verifier']);
        $this->assertSame('access-1', $res['access_token']);
    }

    public function test_refresh_posts_refresh_token_grant(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'access_token' => 'access-2',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'refresh_token' => 'refresh-2',
                'scope' => 'contacts:list',
            ], JSON_THROW_ON_ERROR)),
        ]);

        $res = $client->oauth()->refresh([
            'refresh_token' => 'refresh-1',
            'client_id' => 'omnider-mcp',
        ]);

        $request = $this->lastRequest();
        $this->assertSame('/oauth/token', $request->getUri()->getPath());
        $body = json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('refresh_token', $body['grant_type']);
        $this->assertSame('refresh-1', $body['refresh_token']);
        $this->assertSame('omnider-mcp', $body['client_id']);
        $this->assertSame('access-2', $res['access_token']);
    }

    public function test_client_allows_empty_api_key_for_oauth_bootstrap(): void
    {
        $client = new Client('', ['base_uri' => 'https://rest.example.test']);
        $this->assertSame('', $client->apiKey());
        $this->assertNotNull($client->oauth());
    }
}
