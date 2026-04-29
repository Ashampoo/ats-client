<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Contracts;

use Ashampoo\AtsClient\Exceptions\AtsRequestException;
use Ashampoo\AtsClient\Requests\TranslationImportRequest;
use Ashampoo\AtsClient\Requests\TranslationUploadRequest;
use Illuminate\Http\Client\Response;

interface AtsClientInterface
{
    /** @throws AtsRequestException */
    public function getTranslations(
        string $language,
        ?string $filter = null,
        ?string $formatId = null,
        ?bool $contextSplitting = null,
    ): Response;

    /** @throws AtsRequestException */
    public function getLangInfo(string $language): Response;

    /** @throws AtsRequestException */
    public function getAllTranslations(
        ?string $filter = null,
        ?string $formatId = null,
        ?bool $contextSplitting = null,
    ): Response;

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
