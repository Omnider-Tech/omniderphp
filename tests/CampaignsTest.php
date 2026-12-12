<?php

declare(strict_types=1);

namespace Omnider\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Omnider\Client;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class CampaignsTest extends TestCase
{
    /** @var list<array{request: RequestInterface, options: array<string, mixed>}> */
    private array $history = [];

    /**
     * @param list<Response> $responses
     */
    private function clientWithMocks(array $responses): Client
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

        return new Client('od_test', [
            'base_uri' => 'https://rest.example.test',
            'guzzle' => $guzzle,
        ]);
    }

    public function test_list_sends_get_campaigns_with_filters(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => [['id' => 'c1', 'name' => 'Promo']],
                'meta' => ['total' => 1, 'page' => 1, 'limit' => 500, 'pages' => 1],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $res = $client->campaigns()->list([
            'page' => 2,
            'search' => 'promo',
            'channel_id' => 'ch1',
            'status' => 'running',
            'is_active' => true,
        ]);

        $request = $this->history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('/campaigns', $request->getUri()->getPath());
        parse_str($request->getUri()->getQuery(), $query);
        $this->assertSame('2', $query['page']);
        $this->assertSame('promo', $query['search']);
        $this->assertSame('ch1', $query['channel_id']);
        $this->assertSame('running', $query['status']);
        $this->assertSame('true', $query['is_active']);
        $this->assertSame('c1', $res['data'][0]['id']);
    }
}
