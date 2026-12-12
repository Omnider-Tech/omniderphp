<?php

declare(strict_types=1);

namespace Omnider\Resource;

use Omnider\Http\HttpClient;

/** @see omniderrest/routes/whatsappTemplateRoutes.js */
final class WhatsappTemplates
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * GET /whatsapp-templates
     *
     * @param array{
     *   channel_id?: string,
     *   page?: int,
     *   search?: string,
     *   language?: string,
     *   meta_status?: string,
     *   local_status?: string
     * } $params
     * @return array<string, mixed>
     */
    public function list(array $params = []): array
    {
        $query = [];
        foreach (['channel_id', 'page', 'search', 'language', 'meta_status', 'local_status'] as $key) {
            if (array_key_exists($key, $params) && $params[$key] !== null) {
                $query[$key] = $params[$key];
            }
        }

        return $this->http->get('/whatsapp-templates', $query);
    }

    /**
     * GET /whatsapp-templates/:id
     *
     * @return array<string, mixed>
     */
    public function retrieve(string $id): array
    {
        return $this->http->get('/whatsapp-templates/' . rawurlencode($id));
    }
}
