<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient;

use Ashampoo\AtsClient\Contracts\AtsClientInterface;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AtsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ats.php', 'ats');

        $this->app->singleton(AtsClientInterface::class, function (Application $app): AtsClient {
            $config = $app->make('config');
            $baseUrl = $config->get('ats.base_url');
            $token = $config->get('ats.token');
            $projectId = $config->get('ats.project_id');
            $timeout = $config->get('ats.timeout', 30);

            if (! \is_string($baseUrl) || $baseUrl === '') {
                throw new InvalidArgumentException('ATS config "base_url" is missing. Set ATS_BASEURL in your .env.');
            }
            if (! \is_string($token) || $token === '') {
                throw new InvalidArgumentException('ATS config "token" is missing. Set ATS_TOKEN in your .env.');
            }
            if (! \is_string($projectId) || $projectId === '') {
                throw new InvalidArgumentException('ATS config "project_id" is missing. Set ATS_PROJECT_ID in your .env.');
            }

            return new AtsClient(
                baseUrl: \rtrim($baseUrl, '/'),
                token: $token,
                projectId: $projectId,
                timeout: \is_numeric($timeout) ? (int) $timeout : 30,
            );
        });

        $this->app->alias(AtsClientInterface::class, AtsClient::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/ats.php' => config_path('ats.php'),
            ], 'ats-config');
        }
    }
}
