<?php

declare(strict_types=1);

namespace Ashampoo\AtsClient;

use Ashampoo\AtsClient\Contracts\AtsClientInterface;
use Illuminate\Support\ServiceProvider;

class AtsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/ats.php', 'ats');

        $this->app->singleton(AtsClientInterface::class, function ($app) {
            $config = $app['config']['ats'];

            return new AtsClient(
                baseUrl: rtrim($config['base_url'], '/'),
                token: $config['token'],
                projectId: $config['project_id'],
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
