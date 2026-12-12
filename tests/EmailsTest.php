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

final class EmailsTest extends TestCase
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

    public function test_list_find_messages_send_reply_status(): void
    {
        $ok = static fn (array $payload, int $status = 200): Response => new Response(
            $status,
            ['Content-Type' => 'application/json'],
            json_encode(['success' => true, ...$payload], JSON_THROW_ON_ERROR),
        );

        $client = $this->clientWithMocks([
            $ok(['data' => [['id' => 'e1']], 'meta' => ['total' => 1]]),
            $ok(['data' => [['id' => 'e1']]]),
            $ok(['data' => [['id' => 'm1']], 'meta' => ['total' => 1]]),
            $ok(['data' => ['id' => 'm2', 'send_status' => 'pending']], 201),
            $ok(['data' => ['id' => 'm3', 'send_status' => 'pending']], 201),
            $ok(['data' => ['id' => 'm2', 'send_status' => 'delivered']]),
        ]);

        $client->emails()->list([
            'page' => 1,
            'channel_id' => 'ch1',
            'contact_id' => 'c1',
            'status' => 'open',
            'unread' => true,
            'search' => 'hello',
        ]);
        $this->assertSame('/emails', $this->history[0]['request']->getUri()->getPath());
        parse_str($this->history[0]['request']->getUri()->getQuery(), $q);
        $this->assertSame('true', $q['unread']);
        $this->assertSame('ch1', $q['channel_id']);

        $client->emails()->find(['email' => 'ayse@example.com', 'channel_id' => 'ch1']);
        $this->assertSame('/emails/find', $this->history[1]['request']->getUri()->getPath());

        $client->emails()->messages('e1', ['page' => 1]);
        $this->assertSame('/emails/e1/messages', $this->history[2]['request']->getUri()->getPath());

        $client->emails()->send([
            'channel_id' => 'ch1',
            'to' => 'ayse@example.com',
            'subject' => 'Hi',
            'message' => '<p>Hello</p>',
        ]);
        $this->assertSame('POST', $this->history[3]['request']->getMethod());
        $this->assertSame('/emails/send', $this->history[3]['request']->getUri()->getPath());

        $client->emails()->reply('e1', ['message' => '<p>Re</p>']);
        $this->assertSame('POST', $this->history[4]['request']->getMethod());
        $this->assertSame('/emails/e1/reply', $this->history[4]['request']->getUri()->getPath());

        $client->emails()->status('m2');
        $this->assertSame('/emails/m2/status', $this->history[5]['request']->getUri()->getPath());
    }
}
