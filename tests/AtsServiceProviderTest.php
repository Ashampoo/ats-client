<?php

namespace Ashampoo\AtsClient\Tests;

use Ashampoo\AtsClient\AtsClient;
use Ashampoo\AtsClient\Contracts\AtsClientInterface;
use Ashampoo\AtsClient\Facades\Ats;
use InvalidArgumentException;

class AtsServiceProviderTest extends TestCase
{
    public function test_container_resolves_client_from_interface(): void
    {
        $client = $this->app->make(AtsClientInterface::class);

        $this->assertInstanceOf(AtsClient::class, $client);
    }

    public function test_interface_binding_is_a_singleton(): void
    {
        $a = $this->app->make(AtsClientInterface::class);
        $b = $this->app->make(AtsClientInterface::class);

        $this->assertSame($a, $b);
    }

    public function test_facade_resolves_to_same_binding(): void
    {
        $fromFacade = Ats::getFacadeRoot();
        $fromContainer = $this->app->make(AtsClientInterface::class);

        $this->assertSame($fromContainer, $fromFacade);
    }

    public function test_missing_token_throws_with_helpful_message(): void
    {
        $this->app['config']->set('ats.token', null);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ATS_TOKEN');

        $this->app->make(AtsClientInterface::class);
    }

    public function test_missing_project_id_throws_with_helpful_message(): void
    {
        $this->app['config']->set('ats.project_id', '');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('ATS_PROJECT_ID');

        $this->app->make(AtsClientInterface::class);
    }
}
