<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/emailRoutes.js */
final class Emails
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /emails
     *
     * @param array{
     *   page?: int,
     *   channel_id?: string,
     *   contact_id?: string,
     *   status?: string,
     *   unread?: bool|string,
     *   search?: string,
     *   platform?: string
     * } $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        return $this->http->get('/emails', $this->listQuery($params));
    }

    /**
     * GET /emails/find
     *
     * @param array{contact_id?: string, email?: string, channel_id?: string} $params
     * @return array<string, mixed>
     */
    public function find(array $params = []): array
    {
        $query = [];
        foreach (['contact_id', 'email', 'channel_id'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        return $this->http->get('/emails/find', $query);
    }

    /**
     * GET /emails/:id/messages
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

        return $this->http->get('/emails/' . rawurlencode($id) . '/messages', $query);
    }

    /**
     * POST /emails/send
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function send(array $body): array
    {
        return $this->http->post('/emails/send', $body);
    }

    /**
     * POST /emails/:conversationId/reply
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function reply(string $conversationId, array $body): array
    {
        return $this->http->post('/emails/' . rawurlencode($conversationId) . '/reply', $body);
    }

    /**
     * GET /emails/:id/status
     *
     * @return array<string, mixed>
     */
    public function status(string $id): array
    {
        return $this->http->get('/emails/' . rawurlencode($id) . '/status');
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function listQuery(array $params): array
    {
        $query = [];
        foreach (['page', 'channel_id', 'contact_id', 'status', 'search', 'platform'] as $key) {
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
