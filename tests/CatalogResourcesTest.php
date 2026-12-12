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

final class CatalogResourcesTest extends TestCase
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

    private function lastRequest(): RequestInterface
    {
        $this->assertNotEmpty($this->history);

        return $this->history[array_key_last($this->history)]['request'];
    }

    private function okList(): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'success' => true,
            'data' => [['id' => 'x1', 'name' => 'A']],
            'meta' => ['total' => 1, 'page' => 1, 'limit' => 500, 'pages' => 1],
        ], JSON_THROW_ON_ERROR));
    }

    public function test_labels_list(): void
    {
        $client = $this->clientWithMocks([$this->okList()]);
        $res = $client->labels()->list(['page' => 2]);
        $req = $this->lastRequest();
        $this->assertSame('GET', $req->getMethod());
        $this->assertSame('/labels', $req->getUri()->getPath());
        parse_str($req->getUri()->getQuery(), $q);
        $this->assertSame('2', $q['page']);
        $this->assertSame('x1', $res['data'][0]['id']);
    }

    public function test_departments_list(): void
    {
        $client = $this->clientWithMocks([$this->okList()]);
        $client->departments()->list(['page' => 1]);
        $req = $this->lastRequest();
        $this->assertSame('/departments', $req->getUri()->getPath());
    }

    public function test_agents_list_with_department(): void
    {
        $client = $this->clientWithMocks([$this->okList()]);
        $client->agents()->list([
            'page' => 1,
            'department_id' => 'dep1',
        ]);
        $req = $this->lastRequest();
        $this->assertSame('/agents', $req->getUri()->getPath());
        parse_str($req->getUri()->getQuery(), $q);
        $this->assertSame('dep1', $q['department_id']);
    }

    public function test_templates_list_and_retrieve(): void
    {
        $client = $this->clientWithMocks([
            $this->okList(),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => ['id' => 't1', 'title' => 'Hi'],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $client->templates()->list([
            'page' => 1,
            'search' => 'siparis',
            'message_type' => 'text',
            'is_active' => true,
            'tag' => 'order',
        ]);
        $req = $this->lastRequest();
        $this->assertSame('/templates', $req->getUri()->getPath());
        parse_str($req->getUri()->getQuery(), $q);
        $this->assertSame('siparis', $q['search']);
        $this->assertSame('text', $q['message_type']);
        $this->assertSame('true', $q['is_active']);
        $this->assertSame('order', $q['tag']);

        $detail = $client->templates()->retrieve('t1');
        $req2 = $this->lastRequest();
        $this->assertSame('/templates/t1', $req2->getUri()->getPath());
        $this->assertSame('t1', $detail['data']['id']);
    }

    public function test_whatsapp_templates_list_and_retrieve(): void
    {
        $client = $this->clientWithMocks([
            $this->okList(),
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => ['id' => 'wt1', 'name' => 'order'],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $client->whatsappTemplates()->list([
            'channel_id' => 'ch_wa',
            'page' => 1,
            'search' => 'siparis',
            'language' => 'tr',
            'meta_status' => 'APPROVED',
            'local_status' => 'SUBMITTED',
        ]);
        $req = $this->lastRequest();
        $this->assertSame('/whatsapp-templates', $req->getUri()->getPath());
        parse_str($req->getUri()->getQuery(), $q);
        $this->assertSame('ch_wa', $q['channel_id']);
        $this->assertSame('siparis', $q['search']);
        $this->assertSame('tr', $q['language']);
        $this->assertSame('APPROVED', $q['meta_status']);
        $this->assertSame('SUBMITTED', $q['local_status']);

        $detail = $client->whatsappTemplates()->retrieve('wt1');
        $req2 = $this->lastRequest();
        $this->assertSame('/whatsapp-templates/wt1', $req2->getUri()->getPath());
        $this->assertSame('wt1', $detail['data']['id']);
    }
}
