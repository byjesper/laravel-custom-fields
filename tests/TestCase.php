<?php

namespace Yezper\LaravelCustomFields\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Yezper\LaravelCustomFields\CustomFieldsServiceProvider;

class TestCase extends Orchestra
{
    /** @return array<int, class-string> */
    protected function getPackageProviders($app): array
    {
        return [
            CustomFieldsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.timezone', 'UTC');
    }
}
