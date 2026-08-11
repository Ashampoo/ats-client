<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Facades;

use Ashampoo\AtsClient\Contracts\AtsClientInterface;
use Ashampoo\AtsClient\Requests\TranslationImportRequest;
use Ashampoo\AtsClient\Requests\TranslationUploadRequest;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Http\Client\Response getTranslations(string $language, ?string $filter = null, ?string $formatId = null, ?bool $contextSplitting = null, ?string $updatedSince = null)
 * @method static \Illuminate\Http\Client\Response getLangInfo(string $language)
 * @method static \Illuminate\Http\Client\Response getAllTranslations(?string $filter = null, ?string $formatId = null, ?bool $contextSplitting = null)
 * @method static \Illuminate\Http\Client\Response importTranslations(TranslationImportRequest $request)
 * @method static \Illuminate\Http\Client\Response generateMachineTranslation(?string $language = null)
 * @method static \Illuminate\Http\Client\Response generateAllMachineTranslations(?string $language = null)
 * @method static \Illuminate\Http\Client\Response generateMemoryTranslation(?string $language = null)
 * @method static \Illuminate\Http\Client\Response generateAllMemoryTranslations(?string $language = null)
 *
 * @see \Ashampoo\AtsClient\AtsClient
 */
class Ats extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AtsClientInterface::class;
    }
}
