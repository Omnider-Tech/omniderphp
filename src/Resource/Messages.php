<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/messageRoutes.js */
final class Messages
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /messages/:id/status
     *
     * @return array<string, mixed>
     */
    public function status(string $id): array
    {
        return $this->http->get('/messages/' . rawurlencode($id) . '/status');
    }
}
