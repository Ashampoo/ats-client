<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Tests\Translations;

use Ashampoo\AtsClient\Exceptions\InvalidTranslationArchiveException;
use Ashampoo\AtsClient\Tests\TestCase;
use Ashampoo\AtsClient\Translations\TranslationArchive;
use Illuminate\Http\Client\Factory as HttpFactory;
use ZipArchive;

class TranslationArchiveTest extends TestCase
{
    /** @var list<string> */
    private array $tempPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->tempPaths as $path) {
            if (\is_file($path)) {
                @\unlink($path);
            }
        }
        $this->tempPaths = [];

        parent::tearDown();
    }

    public function test_from_path_loads_locales_and_translations(): void
    {
        $zipPath = $this->makeZip([
            'de.json'    => ['greeting' => 'Hallo', 'farewell' => 'Tschüss'],
            'en-us.json' => ['greeting' => 'Hello', 'farewell' => 'Bye'],
            'en-150.json' => ['greeting' => 'Hello', 'farewell' => 'Cheerio'],
        ]);

        $archive = TranslationArchive::fromPath($zipPath);

        $this->assertSame(['de', 'en-150', 'en-us'], $archive->locales());
        $this->assertCount(3, $archive);
        $this->assertTrue($archive->has('de'));
        $this->assertFalse($archive->has('fr'));
        $this->assertSame(['greeting' => 'Hallo', 'farewell' => 'Tschüss'], $archive->get('de'));
        $this->assertNull($archive->get('fr'));
    }

    public function test_from_binary_decodes_in_memory_zip(): void
    {
        $zipPath = $this->makeZip([
            'de.json' => ['key' => 'Wert'],
        ]);

        $archive = TranslationArchive::fromBinary((string) \file_get_contents($zipPath));

        $this->assertSame(['de'], $archive->locales());
        $this->assertSame(['key' => 'Wert'], $archive->get('de'));
    }

    public function test_from_response_unwraps_response_body(): void
    {
        $zipPath = $this->makeZip([
            'de.json' => ['x' => 'y'],
        ]);

        $factory = new HttpFactory();
        $factory->fake(['*' => $factory->response((string) \file_get_contents($zipPath))]);
        $response = $factory->get('https://archive.test/all');

        $archive = TranslationArchive::fromResponse($response);

        $this->assertSame(['x' => 'y'], $archive->get('de'));
    }

    public function test_iteration_yields_locale_keyed_pairs(): void
    {
        $zipPath = $this->makeZip([
            'de.json' => ['a' => '1'],
            'en.json' => ['b' => '2'],
        ]);

        $archive = TranslationArchive::fromPath($zipPath);

        $collected = [];
        foreach ($archive as $locale => $entries) {
            $collected[$locale] = $entries;
        }

        $this->assertSame(['de' => ['a' => '1'], 'en' => ['b' => '2']], $collected);
    }

    public function test_non_json_and_nested_entries_are_ignored(): void
    {
        $zipPath = $this->makeZipRaw([
            'de.json'            => '{"a":"1"}',
            'README.md'          => 'just docs',
            'subdir/'            => null,
            'subdir/inside.json' => '{"b":"2"}',
        ]);

        $archive = TranslationArchive::fromPath($zipPath);

        $this->assertSame(['de'], $archive->locales());
        $this->assertSame(['a' => '1'], $archive->get('de'));
    }

    public function test_empty_binary_throws(): void
    {
        $this->expectException(InvalidTranslationArchiveException::class);
        $this->expectExceptionMessage('empty');

        TranslationArchive::fromBinary('');
    }

    public function test_invalid_zip_throws(): void
    {
        $this->expectException(InvalidTranslationArchiveException::class);

        TranslationArchive::fromBinary('not a zip file at all');
    }

    public function test_missing_path_throws(): void
    {
        $this->expectException(InvalidTranslationArchiveException::class);
        $this->expectExceptionMessage('does not exist');

        TranslationArchive::fromPath('/var/tmp/does-not-exist-' . \uniqid() . '.zip');
    }

    public function test_invalid_json_inside_zip_throws(): void
    {
        $zipPath = $this->makeZipRaw([
            'de.json' => '{not json',
        ]);

        $this->expectException(InvalidTranslationArchiveException::class);
        $this->expectExceptionMessage('locale "de"');

        TranslationArchive::fromPath($zipPath);
    }

    public function test_non_object_json_inside_zip_throws(): void
    {
        $zipPath = $this->makeZipRaw([
            'de.json' => '"just a string"',
        ]);

        $this->expectException(InvalidTranslationArchiveException::class);
        $this->expectExceptionMessage('Expected JSON object');

        TranslationArchive::fromPath($zipPath);
    }

    public function test_non_string_value_inside_locale_throws(): void
    {
        $zipPath = $this->makeZipRaw([
            'de.json' => '{"a": 42}',
        ]);

        $this->expectException(InvalidTranslationArchiveException::class);
        $this->expectExceptionMessage('non-string value');

        TranslationArchive::fromPath($zipPath);
    }

    /**
     * @param array<string, array<string, string>> $files Locale-named entries → translation maps
     */
    private function makeZip(array $files): string
    {
        $raw = [];
        foreach ($files as $name => $map) {
            $raw[$name] = (string) \json_encode($map, \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
        }

        return $this->makeZipRaw($raw);
    }

    /**
     * @param array<string, string|null> $entries Filename → raw contents (null marks a directory entry)
     */
    private function makeZipRaw(array $entries): string
    {
        $path = (string) \tempnam(\sys_get_temp_dir(), 'ats-archive-test-');
        $this->tempPaths[] = $path;

        $zip = new ZipArchive();
        $opened = $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $this->assertTrue($opened === true, 'Could not create test ZIP');

        foreach ($entries as $name => $contents) {
            if ($contents === null) {
                $zip->addEmptyDir(\rtrim($name, '/'));
                continue;
            }
            $zip->addFromString($name, $contents);
        }

        $zip->close();

        return $path;
    }
}
