<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/labelRoutes.js */
final class Labels
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /labels
     *
     * @param array{page?: int} $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $query = [];
        if (array_key_exists('page', $params) && $params['page'] !== null) {
            $query['page'] = $params['page'];
        }

        return $this->http->get('/labels', $query);
    }
}
