<?php

namespace ByJesper\LaravelCustomFields;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ByJesper\LaravelCustomFields\Commands\InstallCommand;
use ByJesper\LaravelCustomFields\Commands\RebuildIndexCommand;
use ByJesper\LaravelCustomFields\Commands\SetupTeamsCommand;
use ByJesper\LaravelCustomFields\Commands\SetupTenancyCommand;
use ByJesper\LaravelCustomFields\Observers\CustomFieldIndexObserver;
use ByJesper\LaravelCustomFields\Services\ConfigContextResolver;
use ByJesper\LaravelCustomFields\Services\ContextResolver;
use ByJesper\LaravelCustomFields\Services\CustomFieldTypeRegistry;

class CustomFieldsServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/custom-fields.php', 'custom-fields');

        $this->app->singleton(ContextResolver::class, ConfigContextResolver::class);
        $this->app->singleton(CustomFieldTypeRegistry::class, fn (): CustomFieldTypeRegistry => CustomFieldTypeRegistry::fromConfig());
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/custom-fields.php' => config_path('custom-fields.php'),
            ], 'custom-fields-config');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'custom-fields-migrations');

            $this->commands([
                InstallCommand::class,
                SetupTenancyCommand::class,
                SetupTeamsCommand::class,
                RebuildIndexCommand::class,
            ]);
        }

        $this->registerEntityObservers();
        $this->registerApiRoutes();
    }

    private function registerEntityObservers(): void
    {
        foreach (config('custom-fields.entities.models', []) as $modelClass) {
            if (! is_a($modelClass, Model::class, true)) {
                continue;
            }

            $modelClass::observe(CustomFieldIndexObserver::class);
        }
    }

    private function registerApiRoutes(): void
    {
        if (! config('custom-fields.api.enabled', false)) {
            return;
        }

        Route::prefix(config('custom-fields.api.prefix', 'api/custom-fields'))
            ->as(config('custom-fields.api.name_prefix', 'custom-fields.'))
            ->middleware(config('custom-fields.api.middleware', ['api']))
            ->group(__DIR__.'/../routes/api.php');
    }
}
