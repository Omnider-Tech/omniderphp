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

final class MessagesTest extends TestCase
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

    public function test_status(): void
    {
        $client = $this->clientWithMocks([
            new Response(
                200,
                ['Content-Type' => 'application/json'],
                json_encode([
                    'success' => true,
                    'data' => ['id' => 'm1', 'send_status' => 'delivered'],
                ], JSON_THROW_ON_ERROR),
            ),
        ]);

        $res = $client->messages()->status('m1');
        $this->assertSame('/messages/m1/status', $this->history[0]['request']->getUri()->getPath());
        $this->assertSame('delivered', $res['data']['send_status']);
    }
}
