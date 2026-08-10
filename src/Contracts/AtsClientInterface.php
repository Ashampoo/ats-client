<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Contracts;

use Ashampoo\AtsClient\Exceptions\AtsRequestException;
use Ashampoo\AtsClient\Exceptions\InvalidTranslationArchiveException;
use Ashampoo\AtsClient\Requests\TranslationImportRequest;
use Ashampoo\AtsClient\Translations\TranslationArchive;
use Illuminate\Http\Client\Response;

interface AtsClientInterface
{
    /** @throws AtsRequestException */
    public function getTranslations(
        string $language,
        ?string $filter = null,
        ?string $formatId = null,
        ?bool $contextSplitting = null,
        ?string $updatedSince = null,
    ): Response;

    /** @throws AtsRequestException */
    public function getLangInfo(string $language): Response;

    /** @throws AtsRequestException */
    public function getAllTranslations(
        ?string $filter = null,
        ?string $formatId = null,
        ?bool $contextSplitting = null,
        ?string $updatedSince = null,
    ): Response;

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
    ): TranslationArchive;

    /** @throws AtsRequestException */
    public function importTranslations(TranslationImportRequest $request): Response;


    /** @throws AtsRequestException */
    public function generateMachineTranslation(?string $language = null): Response;

    /** @throws AtsRequestException */
    public function generateAllMachineTranslations(?string $language = null): Response;

    /** @throws AtsRequestException */
    public function generateMemoryTranslation(?string $language = null): Response;

    /** @throws AtsRequestException */
    public function generateAllMemoryTranslations(?string $language = null): Response;
}
