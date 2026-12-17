# omnider/php

Official PHP SDK for the Omnider REST API.

## What is Omnider?

**[Omnider](https://omnider.com)** is an **omnichannel customer communication platform**. Teams run messaging, email, voice, social, and campaigns from one workspace — shared inbox, contacts, channels, templates, and automations — instead of bouncing between separate apps.

### Platforms Omnider supports

| Area | Channels |
|------|----------|
| **Messaging** | WhatsApp Business (Meta), WhatsApp Personal (QR), Instagram, Facebook Messenger, Telegram Bot / Personal, LINE, LinkedIn, SMS, Webchat |
| **Email** | Custom domain, Gmail (OAuth), Outlook (OAuth), IMAP/SMTP |
| **Call Center** | Inbound & outbound SIP / virtual numbers |
| **Campaigns** | Email, WhatsApp, SMS (recurring & one-off) |
| **Ops** | Contacts, labels, templates, FAQs, appointments, agent assignment |

<p align="center">
  <img src="docs/screenshots/inbox-chat.jpg" alt="Omnider shared inbox" width="900" />
</p>

<p align="center"><em>Shared inbox — WhatsApp and other channels in one place</em></p>

<p align="center">
  <img src="docs/screenshots/channel-messaging.png" alt="Omnider messaging channels" width="420" />
  &nbsp;
  <img src="docs/screenshots/channel-email.png" alt="Omnider email channels" width="420" />
</p>

<p align="center">
  <img src="docs/screenshots/channel-call-center.jpg" alt="Omnider call center channel" width="420" />
  &nbsp;
  <img src="docs/screenshots/campaigns.jpg" alt="Omnider campaigns" width="420" />
</p>

## Documentation

- **SDK guide & samples:** [https://omnider.com/developers/php](https://omnider.com/developers/php)
- **REST API reference:** [https://omnider.com/developers/rest](https://omnider.com/developers/rest)
- **All SDKs:** [https://omnider.com/developers](https://omnider.com/developers)

This package talks to the public REST API (`https://rest.omnider.com`) with your API key / Bearer token.

---

## Requirements

- PHP **8.2+**
- Composer 2
- ext-json (usually bundled)

## Install

```bash
composer require omnider/php
```

## Quick start

```php
<?php

use Omnider\Client;

$omnider = new Client(apiKey: getenv('OMNIDER_API_KEY') ?: 'od_...');

// GET /contacts
$list = $omnider->contacts()->list(['page' => 1, 'search' => 'Ayşe']);

// GET /contacts/find
$found = $omnider->contacts()->find(['phone' => '905551112233']);

// POST /contacts
$created = $omnider->contacts()->create([
    'channel_id' => '...',
    'phone' => '905551112233',
    'name' => 'Ayşe Yılmaz',
]);

// PUT /contacts/:id
$omnider->contacts()->update($created['data']['id'], ['lead_status' => 'interested']);

// PUT /contacts/update
$omnider->contacts()->upsert([
    'filter' => ['phone' => '905551112233', 'channel_id' => '...'],
    'payload' => ['name' => 'Ayşe Yılmaz'],
]);
```

Auth: `Authorization: Bearer <token>` and `X-API-Token` (same value).  
Base URI default: `https://rest.omnider.com`.

Responses are associative arrays matching the REST envelope (`success`, `data`, `meta`, …).

## Contacts API surface

| Method | HTTP |
|--------|------|
| `contacts()->list` | `GET /contacts` |
| `contacts()->find` | `GET /contacts/find` |
| `contacts()->retrieve` | `GET /contacts/:id` |
| `contacts()->create` | `POST /contacts` |
| `contacts()->capture` | `POST /contacts/capture` |
| `contacts()->update` | `PUT /contacts/:id` |
| `contacts()->upsert` | `PUT /contacts/update` |


## Catalog resources (GET)

| Method | HTTP |
|--------|------|
| `labels()->list` | `GET /labels` |
| `departments()->list` | `GET /departments` |
| `agents()->list` | `GET /agents` |
| `templates()->list` / `retrieve` | `GET /templates`, `GET /templates/:id` |
| `whatsappTemplates()->list` / `retrieve` | `GET /whatsapp-templates`, `GET /whatsapp-templates/:id` |

## Develop

```bash
composer install
composer test
```

## Package

| Field | Value |
|-------|-------|
| Packagist | `omnider/php` |
| Namespace | `Omnider\` |
| License | MIT |

## OAuth (Authorization Code + PKCE)

```text
createAuthorizationUrl / create_authorization_url  → GET /oauth/authorize (URL + PKCE)
exchangeCode / exchange_code                       → POST /oauth/token (authorization_code)
refresh                                            → POST /oauth/token (refresh_token)
```

Empty API key is allowed to bootstrap OAuth. Store `code_verifier` and `state` until the callback; then call `exchangeCode`.

`campaigns.list` → `GET /campaigns` (`page`, `search`, `channel_id`, `status`, `is_active`).

`channels.list` / `connection` → `GET /channels`, `GET /channels/:id/connection`. `ai` / `updateAi`, `persona` / `updatePersona`, `autoLabel` / `updateAutoLabel`, `sessionReminder` / `updateSessionReminder` → `GET|PATCH /channels/:id/ai`, `/ai/persona`, `/ai/auto-label`, `/ai/session-reminder`.

`appointments.availability` / `create` / `retrieve` / `cancel` → `GET /appointments/availability`, `POST /appointments`, `GET /appointments/:id`, `PATCH /appointments/:id`.

`calls.list` / `retrieve` / `dial` → `GET /calls`, `GET /calls/:id`, `POST /calls/dial`.

`messages.status` → `GET /messages/:id/status`.

`emails.list` / `find` / `messages` / `send` / `reply` / `status` → `GET /emails`, `GET /emails/find`, `GET /emails/:id/messages`, `POST /emails/send`, `POST /emails/:conversationId/reply`, `GET /emails/:id/status`.

`conversations.list` / `find` / `messages` / `send` / `assign` / `close` / `reopen` / `addLabel` / `removeLabel` → `GET /conversations`, `GET /conversations/find`, `GET /conversations/:id/messages`, `POST /conversations/send`, `PATCH /conversations/:id/assign`, `PATCH /conversations/:id/close`, `PATCH /conversations/:id/reopen`, `PUT /conversations/:id/labels/:labelId`, `DELETE /conversations/:id/labels/:labelId`.
