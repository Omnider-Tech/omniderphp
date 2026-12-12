<?php

declare(strict_types=1);

namespace Omnider\Tests;

use Omnider\Client;
use PHPUnit\Framework\TestCase;

final class ContactsIntegrationTest extends TestCase
{
    public function testListContactsAgainstLiveApi(): void
    {
        $token = getenv('OMNIDER_API_TOKEN') ?: '';
        $baseUri = getenv('OMNIDER_BASE_URI') ?: '';
        if ($token === '' || $baseUri === '') {
            $this->markTestSkipped('Set OMNIDER_BASE_URI and OMNIDER_API_TOKEN in .env (see .env.example).');
        }

        $client = new Client($token, ['base_uri' => $baseUri]);
        $response = $client->contacts()->list(['page' => 1]);

        $this->assertTrue($response['success'] ?? false);
        $this->assertIsArray($response['data'] ?? null);
    }
}
