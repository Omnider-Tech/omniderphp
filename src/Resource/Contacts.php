<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/**
 * Contacts resource — mirrors omniderrest `/contacts` routes.
 *
 * @see omniderrest/routes/contactRoutes.js
 */
final class Contacts
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /contacts
     *
     * @param array{page?: int, search?: string, channel_id?: string, platform?: string} $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $query = [];
        foreach (['page', 'search', 'channel_id', 'platform'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        return $this->http->get('/contacts', $query);
    }

    /**
     * GET /contacts/find
     *
     * @param array{phone?: string|list<string>, whatsapp?: string|list<string>, email?: string|list<string>} $params
     * @return array<string, mixed>
     */
    public function find(array $params = []): array
    {
        $query = [];
        foreach (['phone', 'whatsapp', 'email'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        return $this->http->get('/contacts/find', $query);
    }

    /**
     * GET /contacts/:id
     *
     * @return array<string, mixed>
     */
    public function retrieve(string $id): array
    {
        return $this->http->get('/contacts/' . rawurlencode($id));
    }

    /**
     * POST /contacts
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function create(array $body): array
    {
        return $this->http->post('/contacts', $body);
    }

    /**
     * POST /contacts/capture
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function capture(array $body): array
    {
        return $this->http->post('/contacts/capture', $body);
    }

    /**
     * PUT /contacts/:id
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function update(string $id, array $body): array
    {
        return $this->http->put('/contacts/' . rawurlencode($id), $body);
    }

    /**
     * PUT /contacts/update (upsert by identity)
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function upsert(array $body): array
    {
        return $this->http->put('/contacts/update', $body);
    }
}
