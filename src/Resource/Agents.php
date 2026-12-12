<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/agentRoutes.js */
final class Agents
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /agents
     *
     * @param array{page?: int, department_id?: string} $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $query = [];
        foreach (['page', 'department_id'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        return $this->http->get('/agents', $query);
    }
}
