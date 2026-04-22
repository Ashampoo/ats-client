<?php

namespace Ashampoo\AtsClient\Tests;

use Ashampoo\AtsClient\Enums\AtsEndpoint;
use PHPUnit\Framework\TestCase;

class AtsEndpointTest extends TestCase
{
    public function test_resolve_replaces_named_placeholders(): void
    {
        $path = AtsEndpoint::LangInfo->resolve(['projectId' => 'abc-123']);

        $this->assertSame('/api/project/abc-123/language/info', $path);
    }

    public function test_resolve_leaves_unmatched_placeholders_intact(): void
    {
        $path = AtsEndpoint::LangInfo->resolve([]);

        $this->assertStringContainsString('{projectId}', $path);
    }
}
