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

final class ChannelsTest extends TestCase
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

    public function test_list_and_connection(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => [['id' => 'ch1', 'platform' => 'whatsappbusiness']],
                'meta' => ['total' => 1, 'page' => 1, 'limit' => 100, 'pages' => 1],
            ], JSON_THROW_ON_ERROR)),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => ['channel_id' => 'ch1', 'is_connected' => true],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $client->channels()->list([
            'page' => 1,
            'platform' => 'whatsappbusiness',
            'is_active' => true,
        ]);
        $req = $this->history[0]['request'];
        $this->assertSame('/channels', $req->getUri()->getPath());
        parse_str($req->getUri()->getQuery(), $q);
        $this->assertSame('whatsappbusiness', $q['platform']);
        $this->assertSame('true', $q['is_active']);

        $detail = $client->channels()->connection('ch1');
        $req2 = $this->history[1]['request'];
        $this->assertSame('/channels/ch1/connection', $req2->getUri()->getPath());
        $this->assertTrue($detail['data']['is_connected']);
    }
}
