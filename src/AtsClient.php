<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient;

use Ashampoo\AtsClient\Contracts\AtsClientInterface;
use Ashampoo\AtsClient\Enums\AtsEndpoint;
use Ashampoo\AtsClient\Exceptions\AtsRequestException;
use Ashampoo\AtsClient\Exceptions\MissingQueryParamException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class AtsClient implements AtsClientInterface
{
    public function __construct(
        protected string $baseUrl,
        protected string $token,
        protected string $projectId,
    ) {}

    public function send(
        AtsEndpoint $endpoint,
        array $path = [],
        array $query = [],
        array $body = [],
    ): Response {
        $this->validateRequiredQueryParams($endpoint, $query);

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

    public function upload(
        AtsEndpoint $endpoint,
        string $filePath,
        string $fieldName = 'file',
        array $path = [],
        array $query = [],
        array $formFields = [],
    ): Response {
        if (! \is_file($filePath) || ! \is_readable($filePath)) {
            throw new InvalidArgumentException(\sprintf('File "%s" does not exist or is not readable.', $filePath));
        }

        $this->validateRequiredQueryParams($endpoint, $query);

        $url = $this->buildUrl($endpoint, $path, $query);

        try {
            return $this->request()
                ->attach($fieldName, \file_get_contents($filePath), \basename($filePath))
                ->post($url, $formFields);
        } catch (RequestException $e) {
            throw new AtsRequestException($e);
        }
    }

    protected function request(): PendingRequest
    {
        return Http::withToken($this->token)
            ->acceptJson()
            ->throw();
    }

    protected function buildUrl(AtsEndpoint $endpoint, array $path, array $query = []): string
    {
        $url = $this->baseUrl . $endpoint->resolve(['projectId' => $this->projectId, ...$path]);

        if ($query !== []) {
            $url .= (\str_contains($url, '?') ? '&' : '?') . \http_build_query($query);
        }

        return $url;
    }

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
