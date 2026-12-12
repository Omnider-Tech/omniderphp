<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/campaignRoutes.js */
final class Campaigns
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /campaigns
     *
     * @param array{
     *   page?: int,
     *   search?: string,
     *   channel_id?: string,
     *   status?: string,
     *   is_active?: bool|string
     * } $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $query = [];
        foreach (['page', 'search', 'channel_id', 'status'] as $key) {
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

        return $this->http->get('/campaigns', $query);
    }
}
