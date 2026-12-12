<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/appointmentRoutes.js */
final class Appointments
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /appointments/availability
     *
     * @param array{date?: string} $params
     * @return array<string, mixed>
     */
    public function availability(array $params = []): array
    {
        $query = [];
        if (array_key_exists('date', $params) && $params['date'] !== null) {
            $query['date'] = $params['date'];
        }

        return $this->http->get('/appointments/availability', $query);
    }

    /**
     * POST /appointments
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function create(array $body): array
    {
        return $this->http->post('/appointments', $body);
    }

    /**
     * GET /appointments/:id
     *
     * @return array<string, mixed>
     */
    public function retrieve(string $id): array
    {
        return $this->http->get('/appointments/' . rawurlencode($id));
    }

    /**
     * PATCH /appointments/:id
     *
     * @param array<string, mixed> $body Defaults to status=cancelled
     * @return array<string, mixed>
     */
    public function cancel(string $id, array $body = ['status' => 'cancelled']): array
    {
        return $this->http->patch('/appointments/' . rawurlencode($id), $body);
    }
}
