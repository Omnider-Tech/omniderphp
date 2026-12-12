<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/callRoutes.js */
final class Calls
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /calls
     *
     * @param array{
     *   page?: int,
     *   limit?: int,
     *   channel_id?: string,
     *   direction?: string,
     *   status?: string,
     *   from?: string,
     *   to?: string
     * } $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $query = [];
        foreach (['page', 'limit', 'channel_id', 'direction', 'status', 'from', 'to'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        return $this->http->get('/calls', $query);
    }

    /**
     * GET /calls/:id
     *
     * @return array<string, mixed>
     */
    public function retrieve(string $id): array
    {
        return $this->http->get('/calls/' . rawurlencode($id));
    }

    /**
     * POST /calls/dial
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function dial(array $body): array
    {
        return $this->http->post('/calls/dial', $body);
    }
}
