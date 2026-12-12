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

final class ConversationsTest extends TestCase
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

    public function test_conversation_surface(): void
    {
        $ok = static fn (array $payload = [], int $status = 200): Response => new Response(
            $status,
            ['Content-Type' => 'application/json'],
            json_encode(['success' => true, 'data' => $payload['data'] ?? [], ...$payload], JSON_THROW_ON_ERROR),
        );

        $client = $this->clientWithMocks([
            $ok(['data' => [['id' => 'cv1']], 'meta' => ['total' => 1]]),
            $ok(['data' => [['id' => 'cv1']]]),
            $ok(['data' => [['id' => 'm1']]]),
            $ok(['data' => ['id' => 'm2']], 201),
            $ok(['data' => ['id' => 'cv1']]),
            $ok(['data' => ['id' => 'cv1', 'status' => 'closed']]),
            $ok(['data' => ['id' => 'cv1', 'status' => 'open']]),
            $ok(['data' => ['id' => 'cv1', 'labels' => ['l1']]]),
            $ok(['data' => ['id' => 'cv1', 'labels' => []]]),
        ]);

        $client->conversations()->list(['page' => 1, 'unread' => true, 'status' => 'open']);
        parse_str($this->history[0]['request']->getUri()->getQuery(), $q);
        $this->assertSame('/conversations', $this->history[0]['request']->getUri()->getPath());
        $this->assertSame('true', $q['unread']);

        $client->conversations()->find(['phone' => '905551112233']);
        $this->assertSame('/conversations/find', $this->history[1]['request']->getUri()->getPath());

        $client->conversations()->messages('cv1', ['page' => 1]);
        $this->assertSame('/conversations/cv1/messages', $this->history[2]['request']->getUri()->getPath());

        $client->conversations()->send(['contact_id' => 'c1', 'message' => 'hi']);
        $this->assertSame('POST', $this->history[3]['request']->getMethod());
        $this->assertSame('/conversations/send', $this->history[3]['request']->getUri()->getPath());

        $client->conversations()->assign('cv1', ['agent_id' => 'a1']);
        $this->assertSame('PATCH', $this->history[4]['request']->getMethod());
        $this->assertSame('/conversations/cv1/assign', $this->history[4]['request']->getUri()->getPath());

        $client->conversations()->close('cv1');
        $this->assertSame('PATCH', $this->history[5]['request']->getMethod());
        $this->assertSame('/conversations/cv1/close', $this->history[5]['request']->getUri()->getPath());

        $client->conversations()->reopen('cv1');
        $this->assertSame('/conversations/cv1/reopen', $this->history[6]['request']->getUri()->getPath());

        $client->conversations()->addLabel('cv1', 'l1');
        $this->assertSame('PUT', $this->history[7]['request']->getMethod());
        $this->assertSame('/conversations/cv1/labels/l1', $this->history[7]['request']->getUri()->getPath());

        $client->conversations()->removeLabel('cv1', 'l1');
        $this->assertSame('DELETE', $this->history[8]['request']->getMethod());
        $this->assertSame('/conversations/cv1/labels/l1', $this->history[8]['request']->getUri()->getPath());
    }
}
