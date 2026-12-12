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

final class CallsTest extends TestCase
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

    public function test_list_retrieve_dial(): void
    {
        $ok = static fn (array $payload, int $status = 200): Response => new Response(
            $status,
            ['Content-Type' => 'application/json'],
            json_encode(['success' => true, ...$payload], JSON_THROW_ON_ERROR),
        );

        $client = $this->clientWithMocks([
            $ok(['data' => [['id' => 'c1']], 'meta' => ['total' => 1]]),
            $ok(['data' => ['id' => 'c1', 'status' => 'completed']]),
            $ok(['data' => ['call_id' => 'c2', 'status' => 'ringing']], 201),
        ]);

        $client->calls()->list([
            'page' => 1,
            'limit' => 25,
            'channel_id' => 'ch1',
            'direction' => 'outbound',
            'status' => 'completed',
            'from' => '2026-01-01',
            'to' => '2026-12-31',
        ]);
        $this->assertSame('/calls', $this->history[0]['request']->getUri()->getPath());
        parse_str($this->history[0]['request']->getUri()->getQuery(), $q);
        $this->assertSame('1', $q['page']);
        $this->assertSame('ch1', $q['channel_id']);
        $this->assertSame('outbound', $q['direction']);

        $client->calls()->retrieve('c1');
        $this->assertSame('/calls/c1', $this->history[1]['request']->getUri()->getPath());

        $client->calls()->dial(['phone' => '+905551112233', 'channel_id' => 'ch1']);
        $req = $this->history[2]['request'];
        $this->assertSame('POST', $req->getMethod());
        $this->assertSame('/calls/dial', $req->getUri()->getPath());
        $body = json_decode((string) $req->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('+905551112233', $body['phone']);
    }
}
