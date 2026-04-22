<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Contracts;

use Ashampoo\AtsClient\Enums\AtsEndpoint;
use Ashampoo\AtsClient\Exceptions\AtsRequestException;
use Ashampoo\AtsClient\Exceptions\MissingQueryParamException;
use Illuminate\Http\Client\Response;

interface AtsClientInterface
{
    /**
     * @param array<string, scalar> $path  Path-placeholder values, e.g. ['projectId' => '…']
     * @param array<string, mixed>  $query Query-string parameters
     * @param array<string, mixed>  $body  JSON body (ignored for GET endpoints)
     *
     * @throws MissingQueryParamException
     * @throws AtsRequestException
     */
    public function send(
        AtsEndpoint $endpoint,
        array $path = [],
        array $query = [],
        array $body = [],
    ): Response;

    /**
     * @param array<string, scalar> $path       Path-placeholder values
     * @param array<string, mixed>  $query      Query-string parameters
     * @param array<string, mixed>  $formFields Extra multipart form fields sent alongside the file
     *
     * @throws MissingQueryParamException
     * @throws AtsRequestException
     * @throws \InvalidArgumentException when the file does not exist or is not readable
     */
    public function upload(
        AtsEndpoint $endpoint,
        string $filePath,
        string $fieldName = 'file',
        array $path = [],
        array $query = [],
        array $formFields = [],
    ): Response;
}
