<?php

declare(strict_types=1);

namespace Omnider\Tests;

use Omnider\Client;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    public function test_constructs_with_api_key(): void
    {
        $client = new Client('od_test_key');

        $this->assertSame('od_test_key', $client->apiKey());
        $this->assertSame(Client::DEFAULT_BASE_URI, $client->baseUri());
    }

    public function test_allows_empty_api_key_for_oauth_bootstrap(): void
    {
        $client = new Client('');
        $this->assertSame('', $client->apiKey());
        $this->assertNotNull($client->oauth());
    }
}
