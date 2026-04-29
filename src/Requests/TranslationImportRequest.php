<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Requests;

final readonly class TranslationImportRequest
{
    /**
     * @param array<string, mixed> $body
     */
    public function __construct(
        public string $language,
        public bool $importIds,
        public bool $importTranslations,
        public bool $overWriteTranslations,
        public ?string $sourceLanguage = null,
        public ?string $formatId = null,
        public ?bool $removeNotFoundIds = null,
        public array $body = [],
    ) {}
}
