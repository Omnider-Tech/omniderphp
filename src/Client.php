<?php

declare(strict_types=1);

namespace Omnider;

use GuzzleHttp\Client as GuzzleClient;
use Omnider\Http\HttpClient;
use Omnider\Resource\Agents;
use Omnider\Resource\Appointments;
use Omnider\Resource\Calls;
use Omnider\Resource\Campaigns;
use Omnider\Resource\Channels;
use Omnider\Resource\Contacts;
use Omnider\Resource\Conversations;
use Omnider\Resource\Departments;
use Omnider\Resource\Emails;
use Omnider\Resource\Labels;
use Omnider\Resource\Messages;
use Omnider\Resource\OAuth;
use Omnider\Resource\Templates;
use Omnider\Resource\WhatsappTemplates;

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

    private ?Labels $labels = null;

    private ?Departments $departments = null;

    private ?Agents $agents = null;

    private ?Templates $templates = null;

    private ?WhatsappTemplates $whatsappTemplates = null;

    private ?Campaigns $campaigns = null;

    private ?Channels $channels = null;

    private ?Appointments $appointments = null;

    private ?Calls $calls = null;

    private ?Messages $messages = null;

    private ?Emails $emails = null;

    private ?Conversations $conversations = null;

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

    public function labels(): Labels
    {
        return $this->labels ??= new Labels($this->http);
    }

    public function departments(): Departments
    {
        return $this->departments ??= new Departments($this->http);
    }

    public function agents(): Agents
    {
        return $this->agents ??= new Agents($this->http);
    }

    public function templates(): Templates
    {
        return $this->templates ??= new Templates($this->http);
    }

    public function whatsappTemplates(): WhatsappTemplates
    {
        return $this->whatsappTemplates ??= new WhatsappTemplates($this->http);
    }

    public function campaigns(): Campaigns
    {
        return $this->campaigns ??= new Campaigns($this->http);
    }

    public function channels(): Channels
    {
        return $this->channels ??= new Channels($this->http);
    }

    public function appointments(): Appointments
    {
        return $this->appointments ??= new Appointments($this->http);
    }

    public function calls(): Calls
    {
        return $this->calls ??= new Calls($this->http);
    }

    public function messages(): Messages
    {
        return $this->messages ??= new Messages($this->http);
    }

    public function emails(): Emails
    {
        return $this->emails ??= new Emails($this->http);
    }

    public function conversations(): Conversations
    {
        return $this->conversations ??= new Conversations($this->http);
    }
}
