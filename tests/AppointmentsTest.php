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

final class AppointmentsTest extends TestCase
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

    public function test_availability_create_retrieve_cancel(): void
    {
        $ok = static fn (array $payload): Response => new Response(
            200,
            ['Content-Type' => 'application/json'],
            json_encode(['success' => true, ...$payload], JSON_THROW_ON_ERROR),
        );

        $client = $this->clientWithMocks([
            $ok(['data' => ['date' => '2026-12-14', 'slots' => []]]),
            $ok(['data' => ['id' => 'a1', 'status' => 'confirmed']]),
            $ok(['data' => ['id' => 'a1', 'status' => 'confirmed']]),
            $ok(['data' => ['id' => 'a1', 'status' => 'cancelled']]),
        ]);

        $client->appointments()->availability(['date' => '2026-12-14']);
        $this->assertSame('/appointments/availability', $this->history[0]['request']->getUri()->getPath());
        parse_str($this->history[0]['request']->getUri()->getQuery(), $q);
        $this->assertSame('2026-12-14', $q['date']);

        $client->appointments()->create([
            'contact_id' => 'c1',
            'starts_at' => '2026-12-14T06:00:00.000Z',
            'request_id' => 'appt-1',
        ]);
        $this->assertSame('POST', $this->history[1]['request']->getMethod());
        $this->assertSame('/appointments', $this->history[1]['request']->getUri()->getPath());

        $client->appointments()->retrieve('a1');
        $this->assertSame('/appointments/a1', $this->history[2]['request']->getUri()->getPath());

        $client->appointments()->cancel('a1');
        $req = $this->history[3]['request'];
        $this->assertSame('PATCH', $req->getMethod());
        $this->assertSame('/appointments/a1', $req->getUri()->getPath());
        $body = json_decode((string) $req->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('cancelled', $body['status']);
    }
}
