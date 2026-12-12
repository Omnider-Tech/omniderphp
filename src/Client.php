<?php

declare(strict_types=1);

namespace Omnider;

use GuzzleHttp\Client as GuzzleClient;
use Omnider\Exception\OmniderException;
use Omnider\Http\HttpClient;
use Omnider\Resource\Contacts;

/**
 * Omnider REST API client.
 *
 * Usage:
 *   $omnider = new \Omnider\Client(apiKey: 'od_...');
 *   $omnider->contacts()->list(['page' => 1]);
 */
final class Client
{
    public const DEFAULT_BASE_URI = 'https://rest.omnider.com';

    private string $apiKey;

    private string $baseUri;

    private HttpClient $http;

    private ?Contacts $contacts = null;

    /**
     * @param array{base_uri?: string, timeout?: float, guzzle?: GuzzleClient} $options
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if ($apiKey === '') {
            throw new OmniderException('Omnider API key must not be empty.');
        }

        $this->apiKey = $apiKey;
        $this->baseUri = rtrim($options['base_uri'] ?? self::DEFAULT_BASE_URI, '/');

        $httpOptions = [
            'timeout' => $options['timeout'] ?? 30.0,
        ];
        if (isset($options['guzzle'])) {
            $httpOptions['guzzle'] = $options['guzzle'];
        }

        $this->http = new HttpClient($this->baseUri, $this->apiKey, $httpOptions);
    }

    public function apiKey(): string
    {
        return $this->apiKey;
    }

    public function baseUri(): string
    {
        return $this->baseUri;
    }

    public function contacts(): Contacts
    {
        return $this->contacts ??= new Contacts($this->http);
    }
}
