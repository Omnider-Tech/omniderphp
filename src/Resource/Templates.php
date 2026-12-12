<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/templateRoutes.js */
final class Templates
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /templates
     *
     * @param array{
     *   page?: int,
     *   search?: string,
     *   message_type?: string,
     *   tag?: string,
     *   is_active?: bool|string
     * } $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $query = [];
        foreach (['page', 'search', 'message_type', 'tag'] as $key) {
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

        return $this->http->get('/templates', $query);
    }

    /**
     * GET /templates/:id
     *
     * @return array<string, mixed>
     */
    public function retrieve(string $id): array
    {
        return $this->http->get('/templates/' . rawurlencode($id));
    }
}
