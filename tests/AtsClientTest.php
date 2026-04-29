<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient\Tests;

use Ashampoo\AtsClient\AtsClient;
use Ashampoo\AtsClient\Exceptions\AtsRequestException;
use Ashampoo\AtsClient\Exceptions\MissingQueryParamException;
use Ashampoo\AtsClient\Requests\TranslationImportRequest;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class AtsClientTest extends TestCase
{
    private AtsClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new AtsClient('https://ats.test', 'test-token', 'test-project');
    }

    public function test_get_translations_builds_url_with_project_id_and_appends_query(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->client->getTranslations('de-DE', filter: 'untranslated', contextSplitting: true);

        Http::assertSent(fn($r) => $r->method() === 'GET'
            && str_contains($r->url(), 'https://ats.test/api/project/test-project/translations')
            && str_contains($r->url(), 'language=de-DE')
            && str_contains($r->url(), 'filter=untranslated')
            && str_contains($r->url(), 'contextSplitting=1')
            && $r->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_get_translations_throws_when_required_language_missing(): void
    {
        $this->expectException(MissingQueryParamException::class);
        $this->expectExceptionMessage('"language"');

        $this->client->getTranslations('');
    }

    public function test_import_translations_posts_json_body_and_keeps_query_in_url(): void
    {
        Http::fake(['*' => Http::response([])]);

        $body = [
            'id-1' => 'Hallo Welt',
            'id-2' => 'Guten Tag',
        ];

        $this->client->importTranslations(new TranslationImportRequest(
            language: 'de',
            importIds: true,
            importTranslations: true,
            overWriteTranslations: false,
            body: $body,
        ));

        Http::assertSent(fn($r) => $r->method() === 'POST'
            && str_contains($r->url(), '/api/project/test-project/import?')
            && str_contains($r->url(), 'language=de')
            && str_contains($r->url(), 'importIds=true')
            && str_contains($r->url(), 'overWriteTranslations=false')
            && $r->hasHeader('Content-Type', 'application/json')
            && $r->data() === $body);
    }

    public function test_request_error_is_wrapped_and_response_is_exposed(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Not Found'], 404)]);

        try {
            $this->client->getAllTranslations();
            $this->fail('Expected AtsRequestException');
        } catch (AtsRequestException $e) {
            $this->assertSame(404, $e->getResponse()->status());
            $this->assertSame(['error' => 'Not Found'], $e->getResponse()->json());
        }
    }

    public function test_generate_machine_translation_omits_language_when_null(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->client->generateMachineTranslation();

        Http::assertSent(fn($r) => $r->method() === 'POST'
            && $r->url() === 'https://ats.test/api/machinetranslations/test-project/generate');
    }
}
