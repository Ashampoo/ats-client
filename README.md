# Ashampoo ATS Client

Laravel client for the **Ashampoo Translation Studio (ATS)** API.

Wraps the ATS HTTP endpoints in a typed, testable client with declarative
endpoint definitions, query-parameter validation, and wrapped exceptions.

- **PHP:** `^8.3`
- **Laravel:** `^12.0 || ^13.0`

## Installation

The package is auto-discovered once it's in the `packages/` tree and declared
in the root `composer.json` repositories/require sections:

```bash
composer require ashampoo/ats-client
```

Publish the config (optional — the package ships with sensible defaults):

```bash
php artisan vendor:publish --tag=ats-config
```

## Configuration

Set in `.env`:

```
ATS_BASEURL=https://translationstudio.ashampoo.com
ATS_TOKEN=your-bearer-token
ATS_PROJECT_ID=019d8ab7-bacb-7427-8ca9-bca0ccde7566
```

All three keys are required when resolving the client from the container;
the service provider throws `InvalidArgumentException` early with a clear
message if one is missing.

## Usage

### Via dependency injection

```php
use Ashampoo\AtsClient\Contracts\AtsClientInterface;
use Ashampoo\AtsClient\Enums\AtsEndpoint;

class ExportController
{
    public function __construct(private AtsClientInterface $ats) {}

    public function __invoke()
    {
        $response = $this->ats->send(
            AtsEndpoint::Translations,
            query: ['language' => 'de'],
        );

        return $response->json();
    }
}
```

### Via facade

```php
use Ashampoo\AtsClient\Facades\Ats;
use Ashampoo\AtsClient\Enums\AtsEndpoint;

$response = Ats::send(AtsEndpoint::LangInfo, query: ['language' => 'de']);
```

### Request anatomy

Every call distinguishes three concepts:

| Parameter | Where it goes             | When to use                                            |
| --------- | ------------------------- | ------------------------------------------------------ |
| `$path`   | `{placeholder}` in URL    | Usually empty — `projectId` is injected automatically. |
| `$query`  | `?key=value` query string | Declared per endpoint; validated (see below).          |
| `$body`   | JSON request body         | Only for POST endpoints that accept a payload.         |

### GET example

```php
Ats::send(AtsEndpoint::Translations, query: [
    'language' => 'de',
    'filter'   => 'untranslated',
    'formatId' => 'xliff',
]);
```

### POST with query + JSON body (TranslationImport)

```php
Ats::send(
    AtsEndpoint::TranslationImport,
    query: [
        'language'              => 'de',
        'importIds'             => '1,2,3',
        'importTranslations'    => 'true',
        'overWriteTranslations' => 'false',
    ],
    body: [
        'id-1' => 'Hallo Welt',
        'id-2' => 'Guten Tag',
    ],
);
```

### File upload

```php
Ats::upload(
    AtsEndpoint::TranslationImport,
    filePath: storage_path('app/import.zip'),
    query:    ['language' => 'de'],
);
```

## Endpoints

Defined in [`AtsEndpoint`](src/Enums/AtsEndpoint.php):

| Case                   | Method | Path                                                  |
| ---------------------- | ------ | ----------------------------------------------------- |
| `Translations`         | GET    | `/api/project/{projectId}/translations`               |
| `TranslationsAll`      | GET    | `/api/project/{projectId}/translations/all`           |
| `LangInfo`             | GET    | `/api/project/{projectId}/language/info`              |
| `TranslationImport`    | POST   | `/api/project/{projectId}/import`                     |
| `MachineTranslation`   | POST   | `/api/machinetranslations/{projectId}/generate`       |
| `MachineTranslationAll`| POST   | `/api/machinetranslations/{projectId}/generate/all`   |
| `MemoryTranslation`    | POST   | `/api/translationmemory/{projectId}/generate`         |
| `MemoryTranslationAll` | POST   | `/api/translationmemory/{projectId}/generate/all`     |

Each case also declares its allowed query parameters via
`AtsEndpoint::queryParams()`. Required parameters are enforced by the client
before any HTTP call is made.

## Exceptions

All exceptions extend the abstract [`AtsException`](src/Exceptions/AtsException.php)
and are in `Ashampoo\AtsClient\Exceptions\`:

| Exception                       | When                                                          |
| ------------------------------- | ------------------------------------------------------------- |
| `MissingQueryParamException`    | Required query parameter not provided before the HTTP call.   |
| `AtsRequestException`           | Server returned 4xx/5xx. `getResponse(): Response` exposes it.|
| `InvalidArgumentException` (PHP core) | `upload()` called with non-existent/unreadable file.    |

Typical handling:

```php
try {
    $response = Ats::send($endpoint, query: $query, body: $body);
} catch (MissingQueryParamException $e) {
    // caller bug — log, surface to user
} catch (AtsRequestException $e) {
    $status = $e->getResponse()->status();
    $body   = $e->getResponse()->json();
    // decide: retry, surface, escalate
}
```

## Development

```bash
composer install       # dependencies
composer test          # PHPUnit
composer analyse       # PHPStan (Larastan), level 8
composer check         # analyse + test
```

Tests use `Http::fake()` throughout — no network calls.

## License

Proprietary. See [LICENSE](LICENSE).
