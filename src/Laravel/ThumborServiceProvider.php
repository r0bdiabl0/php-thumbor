<?php

declare(strict_types=1);

namespace R0bdiabl0\Thumbor\Laravel;

use Illuminate\Support\ServiceProvider;
use R0bdiabl0\Thumbor\Thumbor;

/**
 * Laravel service provider for Thumbor integration.
 *
 * This provider registers the Thumbor factory in the service container
 * and handles configuration publishing.
 *
 * Laravel auto-discovers this provider.
 */
class ThumborServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/thumbor.php',
            'thumbor'
        );

        $this->app->singleton('thumbor', function (): Thumbor {
            /** @var string $server */
            $server = config('thumbor.server', '');

            /** @var string|null $key */
            $key = config('thumbor.key');

            /** @var string|null $defaultFormat */
            $defaultFormat = config('thumbor.default_format');

            /** @var bool $encodeSource */
            $encodeSource = config('thumbor.encode_source', false);

            /** @var bool $allowUnsafe */
            $allowUnsafe = config('thumbor.allow_unsafe', true);

            return new Thumbor($server, $key, $defaultFormat, $encodeSource, $allowUnsafe);
        });

        $this->app->alias('thumbor', Thumbor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/thumbor.php' => config_path('thumbor.php'),
            ], 'thumbor-config');
        }
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return ['thumbor', Thumbor::class];
    }
}
