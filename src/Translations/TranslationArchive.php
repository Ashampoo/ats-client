<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Translations;

use Ashampoo\AtsClient\Exceptions\InvalidTranslationArchiveException;
use Countable;
use Generator;
use Illuminate\Http\Client\Response;
use IteratorAggregate;
use JsonException;
use ZipArchive;

/**
 * Immutable representation of the ZIP returned by the
 * "all translations" endpoint, keyed by locale.
 *
 * The archive is consumed eagerly: ZIP and JSON parsing happen during
 * construction, after which the underlying file is no longer needed.
 *
 * @implements IteratorAggregate<string, array<string, string>>
 */
final readonly class TranslationArchive implements IteratorAggregate, Countable
{
    /**
     * @param array<string, array<string, string>> $translations Locale code → translation map
     */
    private function __construct(private array $translations) {}

    /**
     * @throws InvalidTranslationArchiveException
     */
    public static function fromResponse(Response $response): self
    {
        return self::fromBinary($response->body());
    }

    /**
     * @throws InvalidTranslationArchiveException
     */
    public static function fromBinary(string $contents): self
    {
        if ($contents === '') {
            throw new InvalidTranslationArchiveException('Translation archive is empty.');
        }

        $tempPath = \tempnam(\sys_get_temp_dir(), 'ats-archive-');
        if ($tempPath === false) {
            throw new InvalidTranslationArchiveException('Unable to create a temporary file for ZIP extraction.');
        }

        if (\file_put_contents($tempPath, $contents) === false) {
            @\unlink($tempPath);
            throw new InvalidTranslationArchiveException('Unable to write ZIP contents to a temporary file.');
        }

        try {
            return self::fromPath($tempPath);
        } finally {
            @\unlink($tempPath);
        }
    }

    /**
     * @throws InvalidTranslationArchiveException
     */
    public static function fromPath(string $path): self
    {
        if (! \is_file($path) || ! \is_readable($path)) {
            throw new InvalidTranslationArchiveException(\sprintf(
                'ZIP file does not exist or is not readable: "%s".',
                $path,
            ));
        }

        $zip = new ZipArchive();
        $opened = $zip->open($path, ZipArchive::RDONLY);
        if ($opened !== true) {
            throw new InvalidTranslationArchiveException(\sprintf(
                'Unable to open ZIP archive (error code %d).',
                $opened,
            ));
        }

        try {
            $translations = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if ($name === false || $name === '' || \str_contains($name, '/') || \str_contains($name, '\\')) {
                    continue;
                }

                if (\strtolower(\pathinfo($name, \PATHINFO_EXTENSION)) !== 'json') {
                    continue;
                }

                $locale = \pathinfo($name, \PATHINFO_FILENAME);
                if ($locale === '') {
                    continue;
                }

                $raw = $zip->getFromIndex($i);
                if ($raw === false) {
                    throw new InvalidTranslationArchiveException(\sprintf(
                        'Unable to read entry "%s" from ZIP archive.',
                        $name,
                    ));
                }

                $translations[$locale] = self::decodeJson($locale, $raw);
            }
        } finally {
            $zip->close();
        }

        \ksort($translations);

        return new self($translations);
    }

    /** @return list<string> */
    public function locales(): array
    {
        return \array_keys($this->translations);
    }

    public function has(string $locale): bool
    {
        return isset($this->translations[$locale]);
    }

    /** @return array<string, string>|null */
    public function get(string $locale): ?array
    {
        return $this->translations[$locale] ?? null;
    }

    /** @return array<string, array<string, string>> */
    public function all(): array
    {
        return $this->translations;
    }

    public function count(): int
    {
        return \count($this->translations);
    }

    /** @return Generator<string, array<string, string>> */
    public function getIterator(): Generator
    {
        foreach ($this->translations as $locale => $entries) {
            yield $locale => $entries;
        }
    }

    /**
     * @return array<string, string>
     *
     * @throws InvalidTranslationArchiveException
     */
    private static function decodeJson(string $locale, string $raw): array
    {
        try {
            /** @var mixed $decoded */
            $decoded = \json_decode($raw, associative: true, flags: \JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidTranslationArchiveException(
                \sprintf('Failed to decode translations for locale "%s": %s', $locale, $e->getMessage()),
                previous: $e,
            );
        }

        if (! \is_array($decoded)) {
            throw new InvalidTranslationArchiveException(\sprintf(
                'Expected JSON object for locale "%s", got %s.',
                $locale,
                \get_debug_type($decoded),
            ));
        }

        $result = [];
        foreach ($decoded as $key => $value) {
            if (! \is_string($key)) {
                throw new InvalidTranslationArchiveException(\sprintf(
                    'Locale "%s" contains a non-string key.',
                    $locale,
                ));
            }
            if (! \is_string($value)) {
                throw new InvalidTranslationArchiveException(\sprintf(
                    'Locale "%s" contains a non-string value for key "%s".',
                    $locale,
                    $key,
                ));
            }
            $result[$key] = $value;
        }

        return $result;
    }
}
