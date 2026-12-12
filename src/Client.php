<?php

declare(strict_types=1);

namespace Omnider;

use GuzzleHttp\Client as GuzzleClient;
use Omnider\Http\HttpClient;
use Omnider\Resource\Contacts;
use Omnider\Resource\OAuth;

/**
 * Omnider REST API client.
 *
 * Usage:
 *   $omnider = new \Omnider\Client(apiKey: 'od_...');
 *   $omnider->contacts()->list(['page' => 1]);
 *
 * OAuth bootstrap (no access token yet):
 *   $omnider = new \Omnider\Client('');
 *   $auth = $omnider->oauth()->createAuthorizationUrl([...]);
 */
final class Client
{
    public const DEFAULT_BASE_URI = 'https://rest.omnider.com';

    private string $apiKey;

    private string $baseUri;

    private HttpClient $http;

    private ?Contacts $contacts = null;

    private ?OAuth $oauth = null;

    /**
     * @param array{base_uri?: string, timeout?: float, guzzle?: GuzzleClient} $options
     */
    public function __construct(string $apiKey = '', array $options = [])
    {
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

    public function oauth(): OAuth
    {
        return $this->oauth ??= new OAuth($this->http);
    }
}
