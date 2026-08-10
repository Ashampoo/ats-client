<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient;

use Ashampoo\AtsClient\Contracts\AtsClientInterface;
use Ashampoo\AtsClient\Enums\AtsEndpoint;
use Ashampoo\AtsClient\Exceptions\AtsRequestException;
use Ashampoo\AtsClient\Exceptions\InvalidTranslationArchiveException;
use Ashampoo\AtsClient\Exceptions\MissingBodyException;
use Ashampoo\AtsClient\Exceptions\MissingQueryParamException;
use Ashampoo\AtsClient\Exceptions\UnresolvedPathPlaceholderException;
use Ashampoo\AtsClient\Requests\TranslationImportRequest;
use Ashampoo\AtsClient\Translations\TranslationArchive;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AtsClient implements AtsClientInterface
{
    public function __construct(
        protected string $baseUrl,
        protected string $token,
        protected string $projectId,
        protected int $timeout = 30,
    ) {}

    public function getTranslations(
        string $language,
        ?string $filter = null,
        ?string $formatId = null,
        ?bool $contextSplitting = null,
        ?string $updatedSince = null,
    ): Response {
        return $this->send(AtsEndpoint::Translations, query: $this->compactQuery([
            'language' => $language,
            'filter' => $filter,
            'formatId' => $formatId,
            'contextSplitting' => $this->boolAsInt($contextSplitting),
            'updatedSince' => $updatedSince ?? null,
        ]));
    }

    public function getLangInfo(string $language): Response
    {
        return $this->send(AtsEndpoint::LangInfo, query: ['language' => $language]);
    }

    public function getAllTranslations(
        ?string $filter = null,
        ?string $formatId = null,
        ?bool $contextSplitting = null,
        ?string $updatedSince = null,
    ): Response {
        return $this->send(AtsEndpoint::TranslationsAll, query: $this->compactQuery([
            'filter' => $filter,
            'formatId' => $formatId,
            'contextSplitting' => $this->boolAsInt($contextSplitting),
            'updatedSince' => $updatedSince ?? null,
        ]));
    }

    /**
     * Convenience wrapper around {@see self::getAllTranslations()} that downloads
     * the ZIP and decodes its per-locale JSON files into a typed value object.
     *
     * @throws AtsRequestException                 On HTTP errors from the ATS API
     * @throws InvalidTranslationArchiveException  When the response body is not a valid ZIP or JSON payload
     */
    public function downloadAllTranslations(
        ?string $filter = null,
        ?string $formatId = null,
        ?bool $contextSplitting = null,
        ?string $updatedSince = null,
    ): TranslationArchive {
        return TranslationArchive::fromResponse(
            $this->getAllTranslations($filter, $formatId, $contextSplitting, $updatedSince),
        );
    }

    public function importTranslations(TranslationImportRequest $request): Response
    {
        return $this->send(
            AtsEndpoint::TranslationImport,
            query: $this->importQuery($request),
            body: $request->body,
        );
    }


    public function generateMachineTranslation(?string $language = null): Response
    {
        return $this->send(AtsEndpoint::MachineTranslation, query: $this->compactQuery([
            'language' => $language,
        ]));
    }

    public function generateAllMachineTranslations(?string $language = null): Response
    {
        return $this->send(AtsEndpoint::MachineTranslationAll, query: $this->compactQuery([
            'language' => $language,
        ]));
    }

    public function generateMemoryTranslation(?string $language = null): Response
    {
        return $this->send(AtsEndpoint::MemoryTranslation, query: $this->compactQuery([
            'language' => $language,
        ]));
    }

    public function generateAllMemoryTranslations(?string $language = null): Response
    {
        return $this->send(AtsEndpoint::MemoryTranslationAll, query: $this->compactQuery([
            'language' => $language,
        ]));
    }

    /**
     * Lower-level HTTP dispatch. Public callers should prefer the typed
     * methods above; this remains accessible for ad-hoc use of endpoints
     * that do not yet have a typed wrapper.
     *
     * @param array<string, scalar> $path  Values for path placeholders (e.g. ['projectId' => '…'])
     * @param array<string, mixed>  $query Query-string parameters, validated against {@see AtsEndpoint::queryParams()}
     * @param array<string, mixed>  $body  JSON body; ignored for GET endpoints
     *
     * @throws MissingQueryParamException When a required query parameter is absent
     * @throws MissingBodyException       When the endpoint requires a body but none was provided
     * @throws AtsRequestException        When the HTTP request returns a 4xx/5xx response
     */
    protected function send(
        AtsEndpoint $endpoint,
        array $path = [],
        array $query = [],
        array $body = [],
    ): Response {
        $this->validateRequiredQueryParams($endpoint, $query);
        $this->validateRequiredBody($endpoint, $body);

        $url = $this->buildUrl($endpoint, $path, $query);
        $method = \strtolower($endpoint->method());

        try {
            return $method === 'get'
                ? $this->request()->get($url)
                : $this->request()->asJson()->{$method}($url, $body);
        } catch (RequestException $e) {
            throw new AtsRequestException($e);
        }
    }

    protected function request(): PendingRequest
    {
        return Http::withToken($this->token)
            ->acceptJson()
            ->timeout($this->timeout)
            ->throw();
    }

    /**
     * @param array<string, scalar> $path
     * @param array<string, mixed>  $query
     *
     * @throws UnresolvedPathPlaceholderException
     */
    protected function buildUrl(AtsEndpoint $endpoint, array $path, array $query = []): string
    {
        $resolved = $endpoint->resolve(['projectId' => $this->projectId, ...$path]);

        if (\preg_match('/\{(\w+)\}/', $resolved, $matches) === 1) {
            throw new UnresolvedPathPlaceholderException($matches[1], $endpoint);
        }

        $url = $this->baseUrl . $resolved;

        if ($query !== []) {
            $url .= (\str_contains($url, '?') ? '&' : '?') . \http_build_query($query);
        }

        return $url;
    }

    /**
     * @return array<string, mixed>
     */
    private function importQuery(TranslationImportRequest $request): array
    {
        return $this->compactQuery([
            'language' => $request->language,
            'sourceLanguage' => $request->sourceLanguage,
            'formatId' => $request->formatId,
            'importIds' => $this->boolAsString($request->importIds),
            'importTranslations' => $this->boolAsString($request->importTranslations),
            'overWriteTranslations' => $this->boolAsString($request->overWriteTranslations),
            'removeNotFoundIds' => $this->boolAsString($request->removeNotFoundIds),
        ]);
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private function compactQuery(array $query): array
    {
        return \array_filter($query, fn($v) => $v !== null);
    }

    private function boolAsInt(?bool $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    private function boolAsString(?bool $value): ?string
    {
        return $value === null ? null : ($value ? 'true' : 'false');
    }

    /**
     * @param array<string, mixed> $body
     *
     * @throws MissingBodyException
     */
    private function validateRequiredBody(AtsEndpoint $endpoint, array $body): void
    {
        if ($endpoint->requiresBody() && $body === []) {
            throw new MissingBodyException($endpoint);
        }
    }

    /**
     * @param array<string, mixed> $query
     *
     * @throws MissingQueryParamException
     */
    private function validateRequiredQueryParams(AtsEndpoint $endpoint, array $query): void
    {
        foreach ($endpoint->queryParams() as $param) {
            if (! $param->required) {
                continue;
            }

            $value = $query[$param->name] ?? null;

            if ($value === null || $value === '') {
                throw new MissingQueryParamException($param->name, $endpoint);
            }
        }
    }
}
