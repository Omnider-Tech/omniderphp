<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/channelRoutes.js */
final class Channels
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /channels
     *
     * @param array{page?: int, platform?: string, is_active?: bool|string} $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $query = [];
        foreach (['page', 'platform'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        if (array_key_exists('is_active', $params) && $params['is_active'] !== null) {
            $active = $params['is_active'];
            if (is_bool($active)) {
                $query['is_active'] = $active ? 'true' : 'false';
            } else {
                $query['is_active'] = $active;
            }
        }

        return $this->http->get('/channels', $query);
    }

    /**
     * GET /channels/:id/connection
     *
     * @return array<string, mixed>
     */
    public function connection(string $id): array
    {
        return $this->http->get('/channels/' . rawurlencode($id) . '/connection');
    }
}
