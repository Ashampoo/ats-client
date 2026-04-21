<?php

namespace Ashampoo\AtsClient\Enums;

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
            self::TranslationImport => 'POST',
            self::MachineTranslation => 'POST',
            self::MachineTranslationAll => 'POST',
            default => 'GET',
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

    public function queryParams(): array
    {
        return match ($this) {
            self::Translations    => ['language', 'contextSplitting'],
            self::TranslationsAll => ['contextSplitting'],
            self::LangInfo        => [],
            self::TranslationImport => [],
            self::MachineTranslation, self::MachineTranslationAll => ['language'],
            self::MemoryTranslation, self::MemoryTranslationAll   => ['language'],
        };
    }
}
