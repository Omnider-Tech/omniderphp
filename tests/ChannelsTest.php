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

    public function test_ai_settings(): void
    {
        $ok = static fn (): Response => new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'success' => true,
            'data' => ['channel_id' => 'ch1'],
        ], JSON_THROW_ON_ERROR));
        $client = $this->clientWithMocks([$ok(), $ok(), $ok(), $ok(), $ok(), $ok(), $ok(), $ok()]);
        $channels = $client->channels();
        $channels->ai('ch1');
        $channels->updateAi('ch1', ['ai_persona' => ['bot_name' => 'Ada']]);
        $channels->persona('ch1');
        $channels->updatePersona('ch1', ['bot_name' => 'Ada']);
        $channels->autoLabel('ch1');
        $channels->updateAutoLabel('ch1', ['enabled' => true]);
        $channels->sessionReminder('ch1');
        $channels->updateSessionReminder('ch1', ['enabled' => true, 'mode' => 'fixed', 'message' => 'Merhaba']);

        $expected = [
            ['GET', '/channels/ch1/ai', null],
            ['PATCH', '/channels/ch1/ai', ['ai_persona' => ['bot_name' => 'Ada']]],
            ['GET', '/channels/ch1/ai/persona', null],
            ['PATCH', '/channels/ch1/ai/persona', ['bot_name' => 'Ada']],
            ['GET', '/channels/ch1/ai/auto-label', null],
            ['PATCH', '/channels/ch1/ai/auto-label', ['enabled' => true]],
            ['GET', '/channels/ch1/ai/session-reminder', null],
            ['PATCH', '/channels/ch1/ai/session-reminder', ['enabled' => true, 'mode' => 'fixed', 'message' => 'Merhaba']],
        ];
        foreach ($expected as $index => [$method, $path, $body]) {
            $request = $this->history[$index]['request'];
            $this->assertSame($method, $request->getMethod());
            $this->assertSame($path, $request->getUri()->getPath());
            if ($body !== null) {
                $this->assertSame($body, json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR));
            }
        }
    }
}
