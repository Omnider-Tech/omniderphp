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

    /**
     * GET /channels/:id/ai
     *
     * @return array<string, mixed>
     */
    public function ai(string $id): array
    {
        return $this->http->get($this->aiPath($id));
    }

    /**
     * PATCH /channels/:id/ai — all sections or any subset.
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function updateAi(string $id, array $body): array
    {
        return $this->http->patch($this->aiPath($id), $body);
    }

    /**
     * GET /channels/:id/ai/persona
     *
     * @return array<string, mixed>
     */
    public function persona(string $id): array
    {
        return $this->http->get($this->personaPath($id));
    }

    /**
     * PATCH /channels/:id/ai/persona — persona fields, unwrapped.
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function updatePersona(string $id, array $body): array
    {
        return $this->http->patch($this->personaPath($id), $body);
    }

    /**
     * GET /channels/:id/ai/auto-label
     *
     * @return array<string, mixed>
     */
    public function autoLabel(string $id): array
    {
        return $this->http->get($this->autoLabelPath($id));
    }

    /**
     * PATCH /channels/:id/ai/auto-label — enabled and on_transfer, unwrapped.
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function updateAutoLabel(string $id, array $body): array
    {
        return $this->http->patch($this->autoLabelPath($id), $body);
    }

    /**
     * GET /channels/:id/ai/session-reminder
     *
     * @return array<string, mixed>
     */
    public function sessionReminder(string $id): array
    {
        return $this->http->get($this->sessionReminderPath($id));
    }

    /**
     * PATCH /channels/:id/ai/session-reminder — gap and reminder fields, unwrapped.
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function updateSessionReminder(string $id, array $body): array
    {
        return $this->http->patch($this->sessionReminderPath($id), $body);
    }

    private function aiPath(string $id): string
    {
        return '/channels/' . rawurlencode($id) . '/ai';
    }

    private function personaPath(string $id): string
    {
        return $this->aiPath($id) . '/persona';
    }

    private function autoLabelPath(string $id): string
    {
        return $this->aiPath($id) . '/auto-label';
    }

    private function sessionReminderPath(string $id): string
    {
        return $this->aiPath($id) . '/session-reminder';
    }
}
