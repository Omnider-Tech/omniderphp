# Agent notes — omniderphp

## Amaç

Packagist paketi **`omnider/php`**: Omnider REST API için resmi PHP client. Framework’süz; WordPress, custom PHP ve Laravel uygulamaları doğrudan kullanabilir. Diğer SDK’lar için davranış referansı (canonical), ama kod paylaşılmaz.

## Bağımsızlık

- Kardeş klasörlere (`omniderlaravel`, vb.) **bağımlılık yok**.
- `omnider/laravel` bu paketi require etmez; Laravel kendi client’ına sahiptir.

## Kimlik

| | |
|--|--|
| Packagist | `omnider/php` |
| Namespace | `Omnider\` |
| PHP | `^8.2` |
| HTTP | Guzzle / PSR-18 |
| Base URI | `https://rest.omnider.com` |

## Superpowers

Orta/büyük işlerde brainstorm → plan → TDD. Küçük fix’te atlanabilir.

## Kaynak gerçek

- `omniderweb2` API reference (`endpoints.ts`)
- `omniderrest/routes/` + `rest/controller/`

## Hedef klasör yapısı

```
omniderphp/
  src/
    Client.php                 # $client->contacts(), ->conversations(), …
    Http/
      HttpClient.php           # get/post/put/patch/delete, JSON
    Exception/
      OmniderException.php
      ApiException.php         # HTTP status + decoded body
    Resource/
      Contacts.php
      Conversations.php
      Emails.php
      Messages.php
      Channels.php
      Labels.php
      Departments.php
      Agents.php
      Campaigns.php
      Calls.php
      Appointments.php
      Templates.php
      WhatsappTemplates.php
      OAuth.php                # gerekirse
  tests/
  composer.json
  README.md
  AGENTS.md
```

## Responses (v1)

- JSON decode → **PHP `array`** (assoc).
- Ağır DTO / Value Object katmanı **yok**.
- Liste cevapları API’nin döndürdüğü şekli koru (`data`, `meta`, …).
- Hatalar: exception + status + body array.

```php
$data = $omnider->contacts()->list(['page' => 1]);
$id = $data['data'][0]['id'] ?? null;
```

## Resource yazım sırası

1. `Http` + auth header + `ApiException`
2. `Contacts`
3. `Conversations` (incl. send)
4. `Emails`
5. Kalan `omniderrest/routes` grupları

## Kurallar

- Public method isimleri RestApiPage / route ile hizalı ve tutarlı olsun.
- Base URI ve API key client construct / options üzerinden.
- `composer test` kırılmasın; yeni resource’a smoke veya mock HTTP testi ekle.
- Secrets / gerçek API key commit etme.

## Commit

Kullanıcı istemeden commit/push yok.

## Integration tests

- Secrets: gitignored `.env` (see `.env.example`). Never commit tokens.
- Vars: `OMNIDER_BASE_URI`, `OMNIDER_API_TOKEN`, `OMNIDER_REFRESH_TOKEN`.
- Live tests skip when those vars are unset.
