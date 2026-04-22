<?php

namespace Ashampoo\AtsClient\Enums;

use Ashampoo\AtsClient\QueryParam;

enum AtsEndpoint: string
{
    // ProjectEndpoints
    case Translations = '/api/project/{projectId}/translations';
    case LangInfo = '/api/project/{projectId}/language/info';
    case TranslationsAll = '/api/project/{projectId}/translations/all';
    case TranslationImport = '/api/project/{projectId}/import';

    // MachineTranslationEndpoints
    case MachineTranslation = '/api/machinetranslations/{projectId}/generate';
    case MachineTranslationAll = '/api/machinetranslations/{projectId}/generate/all';

    // TranslationMemoryEndpoints
    case MemoryTranslation = '/api/translationmemory/{projectId}/generate';
    case MemoryTranslationAll = '/api/translationmemory/{projectId}/generate/all';

    public function method(): string
    {
        return match ($this) {
            self::TranslationImport,
            self::MachineTranslation,
            self::MachineTranslationAll,
            self::MemoryTranslation,
            self::MemoryTranslationAll => 'POST',
            default                    => 'GET',
        };
    }

    public function resolve(array $params = []): string
    {
        $path = $this->value;

        foreach ($params as $key => $value) {
            $path = str_replace("{{$key}}", $value, $path);
        }

        return $path;
    }

    /** @return QueryParam[] */
    public function queryParams(): array
    {
        return match ($this) {
            self::Translations => [
                new QueryParam('language', required: true),
                new QueryParam('filter'),
                new QueryParam('formatId'),
                new QueryParam('contextSplitting'),
            ],
            self::TranslationsAll => [
                new QueryParam('filter'),
                new QueryParam('formatId'),
                new QueryParam('contextSplitting'),
            ],
            self::LangInfo => [
                new QueryParam('language', required: true),
            ],
            self::MachineTranslation,
            self::MachineTranslationAll,
            self::MemoryTranslation,
            self::MemoryTranslationAll => [
                new QueryParam('language'),
            ],
            self::TranslationImport => [],
        };
    }
}
