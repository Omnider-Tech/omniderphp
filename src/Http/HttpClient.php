<?php

declare(strict_types=1);

namespace Omnider\Http;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Omnider\Exception\ApiException;
use Omnider\Exception\OmniderException;
use Psr\Http\Message\ResponseInterface;

final class HttpClient
{
    private GuzzleClient $guzzle;

    /**
     * @param array{timeout?: float, guzzle?: GuzzleClient} $options
     */
    public function __construct(
        private readonly string $baseUri,
        private readonly string $apiKey,
        array $options = [],
    ) {
        $this->guzzle = $options['guzzle'] ?? new GuzzleClient([
            'base_uri' => rtrim($baseUri, '/') . '/',
            'timeout' => $options['timeout'] ?? 30.0,
            'http_errors' => false,
        ]);
    }

    public function baseUri(): string
    {
        return rtrim($this->baseUri, '/');
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->request('GET', $path, query: $query);
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public function post(string $path, ?array $body = null): array
    {
        return $this->request('POST', $path, body: $body);
    }

    /**
     * POST without Authorization / X-API-Token (OAuth token endpoint).
     *
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public function postPublic(string $path, ?array $body = null): array
    {
        return $this->request('POST', $path, body: $body, public: true);
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public function put(string $path, ?array $body = null): array
    {
        return $this->request('PUT', $path, body: $body);
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public function patch(string $path, ?array $body = null): array
    {
        return $this->request('PATCH', $path, body: $body);
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function delete(string $path, array $query = []): array
    {
        return $this->request('DELETE', $path, query: $query);
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        bool $public = false,
    ): array {
        $uri = ltrim($path, '/');
        $queryString = $this->buildQuery($query);
        if ($queryString !== '') {
            $uri .= (str_contains($uri, '?') ? '&' : '?') . $queryString;
        }

        $headers = [
            'Accept' => 'application/json',
        ];
        if (!$public && $this->apiKey !== '') {
            $headers['Authorization'] = 'Bearer ' . $this->apiKey;
            $headers['X-API-Token'] = $this->apiKey;
        }

        $options = [
            'headers' => $headers,
        ];

        if ($body !== null) {
            $options['headers']['Content-Type'] = 'application/json';
            $options['json'] = $body;
        }

        try {
            $response = $this->guzzle->request($method, $uri, $options);
        } catch (RequestException $e) {
            if ($e->hasResponse()) {
                return $this->decodeOrThrow($e->getResponse());
            }
            throw new OmniderException($e->getMessage(), 0, $e);
        } catch (GuzzleException $e) {
            throw new OmniderException($e->getMessage(), 0, $e);
        }

        return $this->decodeOrThrow($response);
    }

    /**
     * @param array<string, mixed> $query
     */
    private function buildQuery(array $query): string
    {
        $parts = [];

        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    if ($item === null) {
                        continue;
                    }
                    $parts[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $item);
                }
                continue;
            }

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            $parts[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }

        return implode('&', $parts);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeOrThrow(ResponseInterface $response): array
    {
        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $parsed = null;

        if ($raw !== '') {
            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                $parsed = is_array($decoded) ? $decoded : $raw;
            } catch (\JsonException) {
                $parsed = $raw;
            }
        }

        if ($status < 200 || $status >= 300) {
            throw new ApiException(
                $this->messageFromBody($parsed, $status),
                $status,
                $parsed,
            );
        }

        if ($parsed === null) {
            return [];
        }

        if (is_string($parsed)) {
            return ['raw' => $parsed];
        }

        /** @var array<string, mixed> $parsed */
        return $parsed;
    }

    /**
     * @param array<string, mixed>|string|null $body
     */
    private function messageFromBody(array|string|null $body, int $status): string
    {
        if (is_array($body)) {
            if (isset($body['error']) && is_string($body['error']) && $body['error'] !== '') {
                return $body['error'];
            }
            if (isset($body['message']) && is_string($body['message']) && $body['message'] !== '') {
                return $body['message'];
            }
        }

        if (is_string($body) && $body !== '') {
            return $body;
        }

        return "Omnider API request failed with status {$status}";
    }
}
