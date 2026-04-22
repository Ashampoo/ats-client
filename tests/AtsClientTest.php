<?php

namespace Ashampoo\AtsClient\Tests;

use Ashampoo\AtsClient\AtsClient;
use Ashampoo\AtsClient\Enums\AtsEndpoint;
use Ashampoo\AtsClient\Exceptions\AtsRequestException;
use Ashampoo\AtsClient\Exceptions\MissingQueryParamException;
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

    public function test_send_builds_url_with_project_id_and_appends_query_for_get(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->client->send(AtsEndpoint::Translations, query: ['language' => 'de-DE']);

        Http::assertSent(fn ($r) => $r->method() === 'GET'
            && str_contains($r->url(), 'https://ats.test/api/project/test-project/translations')
            && str_contains($r->url(), 'language=de-DE')
            && $r->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_send_throws_when_required_query_param_missing(): void
    {
        $this->expectException(MissingQueryParamException::class);
        $this->expectExceptionMessage('"language"');

        $this->client->send(AtsEndpoint::Translations);
    }

    public function test_send_posts_json_body_and_keeps_query_in_url_for_translation_import(): void
    {
        Http::fake(['*' => Http::response([])]);

        $query = [
            'language'              => 'de',
            'importIds'             => '1,2,3',
            'importTranslations'    => 'true',
            'overWriteTranslations' => 'false',
        ];
        $body = [
            'id-1' => 'Hallo Welt',
            'id-2' => 'Guten Tag',
        ];

        $this->client->send(AtsEndpoint::TranslationImport, query: $query, body: $body);

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && str_contains($r->url(), '/api/project/test-project/import?')
            && str_contains($r->url(), 'language=de')
            && str_contains($r->url(), 'importIds=1%2C2%2C3')
            && $r->hasHeader('Content-Type', 'application/json')
            && $r->data() === $body);
    }

    public function test_send_wraps_http_error_and_exposes_response(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Not Found'], 404)]);

        try {
            $this->client->send(AtsEndpoint::TranslationsAll);
            $this->fail('Expected AtsRequestException');
        } catch (AtsRequestException $e) {
            $this->assertSame(404, $e->getResponse()->status());
            $this->assertSame(['error' => 'Not Found'], $e->getResponse()->json());
        }
    }

    public function test_upload_throws_when_file_does_not_exist(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->client->upload(AtsEndpoint::TranslationImport, '/tmp/does-not-exist-'.uniqid());
    }

    public function test_upload_posts_multipart_body_with_query_string(): void
    {
        Http::fake(['*' => Http::response([])]);

        $path = tempnam(sys_get_temp_dir(), 'ats-upload-');
        file_put_contents($path, 'payload');

        $query = [
            'language'              => 'de',
            'importIds'             => '1,2,3',
            'importTranslations'    => 'true',
            'overWriteTranslations' => 'false',
        ];

        try {
            $this->client->upload(AtsEndpoint::TranslationImport, $path, query: $query);
        } finally {
            @unlink($path);
        }

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && str_contains($r->url(), '/api/project/test-project/import?')
            && str_contains($r->url(), 'language=de')
            && str_contains($r->header('Content-Type')[0] ?? '', 'multipart/form-data'));
    }
}
