<?php

namespace Ashampoo\AtsClient;

use Ashampoo\AtsClient\Enums\AtsEndpoint;
use Ashampoo\AtsClient\Exceptions\MissingQueryParamException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class AtsClient
{
    public function __construct(
        protected string $baseUrl,
        protected string $token,
        protected string $projectId,
    ) {}

    /**
     * @throws MissingQueryParamException
     */
    public function send(AtsEndpoint $endpoint, array $params = [], array $data = []): Response
    {
        $params = array_merge(['projectId' => $this->projectId], $params);

        $this->validateRequiredQueryParams($endpoint, $params);

        $path = $endpoint->resolve($params);
        $method = strtolower($endpoint->method());

        return $this->request()->{$method}($this->baseUrl . $path, $data);
    }

    public function upload(AtsEndpoint $endpoint, string $filePath, string $fieldName = 'file', array $params = [], array $data = []): Response
    {
        $params = array_merge(['projectId' => $this->projectId], $params);
        $path = $endpoint->resolve($params);

        return $this->request()
            ->attach($fieldName, file_get_contents($filePath), basename($filePath))
            ->post($this->baseUrl . $path, $data);
    }

    protected function request(): PendingRequest
    {
        return Http::withToken($this->token)
            ->acceptJson()
            ->throw();
    }

    private function validateRequiredQueryParams(AtsEndpoint $endpoint, array $params): void
    {
        foreach ($endpoint->queryParams() as $queryParam) {
            if ($queryParam->required && empty($params[$queryParam->name])) {
                throw new MissingQueryParamException($queryParam->name, $endpoint);
            }
        }
    }
}
