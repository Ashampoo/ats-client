<?php

namespace Ashampoo\AtsClient\Tests;

use Ashampoo\AtsClient\AtsServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [AtsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('ats.base_url', 'https://ats.test');
        $app['config']->set('ats.token', 'test-token');
        $app['config']->set('ats.project_id', 'test-project');
    }
}
