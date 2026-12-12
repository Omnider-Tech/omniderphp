<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/conversationRoutes.js */
final class Conversations
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /conversations
     *
     * @param array{
     *   page?: int,
     *   channel_id?: string,
     *   contact_id?: string,
     *   platform?: string,
     *   status?: string,
     *   unread?: bool|string,
     *   search?: string
     * } $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->http->get('/conversations', $this->listQuery($params));
    }

    /**
     * GET /conversations/find
     *
     * @param array{contact_id?: string, phone?: string, channel_id?: string} $params
     * @return array<string, mixed>
     */
    public function find(array $params = []): array
    {
        $query = [];
        foreach (['contact_id', 'phone', 'channel_id'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        return $this->http->get('/conversations/find', $query);
    }

    /**
     * GET /conversations/:id/messages
     *
     * @param array{page?: int} $params
     * @return array<string, mixed>
     */
    public function messages(string $id, array $params = []): array
    {
        $query = [];
        if (array_key_exists('page', $params) && $params['page'] !== null) {
            $query['page'] = $params['page'];
        }

        return $this->http->get('/conversations/' . rawurlencode($id) . '/messages', $query);
    }

    /**
     * POST /conversations/send
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function send(array $body): array
    {
        return $this->http->post('/conversations/send', $body);
    }

    /**
     * PATCH /conversations/:id/assign
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function assign(string $id, array $body): array
    {
        return $this->http->patch('/conversations/' . rawurlencode($id) . '/assign', $body);
    }

    /**
     * PATCH /conversations/:id/close
     *
     * @return array<string, mixed>
     */
    public function close(string $id): array
    {
        return $this->http->patch('/conversations/' . rawurlencode($id) . '/close');
    }

    /**
     * PATCH /conversations/:id/reopen
     *
     * @return array<string, mixed>
     */
    public function reopen(string $id): array
    {
        return $this->http->patch('/conversations/' . rawurlencode($id) . '/reopen');
    }

    /**
     * PUT /conversations/:id/labels/:labelId
     *
     * @return array<string, mixed>
     */
    public function addLabel(string $id, string $labelId): array
    {
        return $this->http->put(
            '/conversations/' . rawurlencode($id) . '/labels/' . rawurlencode($labelId)
        );
    }

    /**
     * DELETE /conversations/:id/labels/:labelId
     *
     * @return array<string, mixed>
     */
    public function removeLabel(string $id, string $labelId): array
    {
        return $this->http->delete(
            '/conversations/' . rawurlencode($id) . '/labels/' . rawurlencode($labelId)
        );
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function listQuery(array $params): array
    {
        $query = [];
        foreach (['page', 'channel_id', 'contact_id', 'platform', 'status', 'search'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        if (array_key_exists('unread', $params) && $params['unread'] !== null) {
            $unread = $params['unread'];
            if (is_bool($unread)) {
                $query['unread'] = $unread ? 'true' : 'false';
            } else {
                $query['unread'] = $unread;
            }
        }

        return $query;
    }
}
