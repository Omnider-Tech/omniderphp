<?php

declare(strict_types=1);

namespace Omnider\Tests;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Omnider\Client;
use Omnider\Exception\ApiException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class ContactsTest extends TestCase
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

    public function test_list_sends_get_contacts_with_query_and_auth(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => [['id' => 'c1', 'name' => 'Ayşe']],
                'meta' => ['total' => 1, 'page' => 1, 'limit' => 100, 'pages' => 1],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $res = $client->contacts()->list([
            'page' => 2,
            'search' => 'Ayşe',
            'platform' => 'whatsappbusiness',
            'channel_id' => 'ch1',
        ]);

        $request = $this->lastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('/contacts', $request->getUri()->getPath());

        parse_str($request->getUri()->getQuery(), $query);
        $this->assertSame('2', $query['page']);
        $this->assertSame('Ayşe', $query['search']);
        $this->assertSame('whatsappbusiness', $query['platform']);
        $this->assertSame('ch1', $query['channel_id']);

        $this->assertSame('Bearer od_test', $request->getHeaderLine('Authorization'));
        $this->assertSame('od_test', $request->getHeaderLine('X-API-Token'));
        $this->assertSame('c1', $res['data'][0]['id']);
        $this->assertSame(1, $res['meta']['total']);
    }

    public function test_find_repeats_query_keys(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], '{"success":true,"data":[]}'),
        ]);

        $client->contacts()->find([
            'phone' => ['905551112233', '905559998877'],
            'whatsapp' => '905551112233',
            'email' => 'a@example.com',
        ]);

        $query = $this->lastRequest()->getUri()->getQuery();
        $this->assertSame('/contacts/find', $this->lastRequest()->getUri()->getPath());
        $this->assertStringContainsString('phone=905551112233', $query);
        $this->assertStringContainsString('phone=905559998877', $query);
        $this->assertStringContainsString('whatsapp=905551112233', $query);
        $this->assertStringContainsString('email=a%40example.com', $query);
    }

    public function test_retrieve_gets_contact_by_id(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => ['id' => 'abc', 'name' => 'Ayşe'],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $res = $client->contacts()->retrieve('abc');

        $this->assertSame('GET', $this->lastRequest()->getMethod());
        $this->assertSame('/contacts/abc', $this->lastRequest()->getUri()->getPath());
        $this->assertSame('abc', $res['data']['id']);
    }

    public function test_create_posts_contacts(): void
    {
        $client = $this->clientWithMocks([
            new Response(201, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => ['id' => 'new1', 'phone' => '905551112233'],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $body = [
            'channel_id' => 'ch1',
            'phone' => '905551112233',
            'name' => 'Ayşe',
        ];
        $res = $client->contacts()->create($body);

        $request = $this->lastRequest();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/contacts', $request->getUri()->getPath());
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame($body, json_decode((string) $request->getBody(), true));
        $this->assertSame('new1', $res['data']['id']);
    }

    public function test_capture_posts_contacts_capture(): void
    {
        $client = $this->clientWithMocks([
            new Response(201, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => ['created' => [['id' => 'c1']], 'updated' => []],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $res = $client->contacts()->capture([
            'phones' => ['905551112233'],
            'name' => 'Ayşe',
        ]);

        $this->assertSame('POST', $this->lastRequest()->getMethod());
        $this->assertSame('/contacts/capture', $this->lastRequest()->getUri()->getPath());
        $this->assertSame('c1', $res['data']['created'][0]['id']);
    }

    public function test_update_puts_contacts_id(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => ['id' => 'abc', 'name' => 'Yeni'],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $res = $client->contacts()->update('abc', ['name' => 'Yeni']);

        $request = $this->lastRequest();
        $this->assertSame('PUT', $request->getMethod());
        $this->assertSame('/contacts/abc', $request->getUri()->getPath());
        $this->assertSame(['name' => 'Yeni'], json_decode((string) $request->getBody(), true));
        $this->assertSame('Yeni', $res['data']['name']);
    }

    public function test_upsert_puts_contacts_update(): void
    {
        $client = $this->clientWithMocks([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'success' => true,
                'data' => ['created' => [], 'updated' => [['id' => 'abc']]],
            ], JSON_THROW_ON_ERROR)),
        ]);

        $payload = [
            'filter' => ['phone' => '905551112233', 'channel_id' => 'ch1'],
            'payload' => ['name' => 'Ayşe', 'lead_status' => 'interested'],
        ];
        $res = $client->contacts()->upsert($payload);

        $request = $this->lastRequest();
        $this->assertSame('PUT', $request->getMethod());
        $this->assertSame('/contacts/update', $request->getUri()->getPath());
        $this->assertSame($payload, json_decode((string) $request->getBody(), true));
        $this->assertSame('abc', $res['data']['updated'][0]['id']);
    }

    public function test_throws_api_exception_on_error(): void
    {
        $client = $this->clientWithMocks([
            new Response(404, ['Content-Type' => 'application/json'], json_encode([
                'success' => false,
                'error' => 'not found',
                'code' => 'CONTACT_NOT_FOUND',
            ], JSON_THROW_ON_ERROR)),
        ]);

        try {
            $client->contacts()->retrieve('missing');
            $this->fail('Expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(404, $e->statusCode());
            $body = $e->body();
            $this->assertIsArray($body);
            $this->assertSame('CONTACT_NOT_FOUND', $body['code']);
        }
    }
}
