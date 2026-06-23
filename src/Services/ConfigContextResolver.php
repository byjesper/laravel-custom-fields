<?php

namespace ByJesper\LaravelCustomFields\Services;

use ByJesper\LaravelCustomFields\Support\Context;
use Closure;
use Illuminate\Database\Eloquent\Model;

class ConfigContextResolver implements ContextResolver
{
    public function current(): Context
    {
        return new Context(
            tenantId: $this->resolveConfigured('tenancy'),
            teamId: $this->resolveConfigured('teams'),
        );
    }

    public function forModel(Model $model): Context
    {
        return new Context(
            tenantId: $this->resolveModelValue($model, 'tenancy'),
            teamId: $this->resolveModelValue($model, 'teams'),
        );
    }

    private function resolveConfigured(string $key): ?string
    {
        if (! config("custom-fields.{$key}.enabled", false)) {
            return null;
        }

        $resolver = config("custom-fields.{$key}.resolver");

        if ($resolver instanceof Closure) {
            return $resolver();
        }

        if (is_string($resolver) && $resolver !== '' && app()->bound($resolver)) {
            return app($resolver)();
        }

        return null;
    }

    private function resolveModelValue(Model $model, string $key): ?string
    {
        if (! config("custom-fields.{$key}.enabled", false)) {
            return null;
        }

        $column = config("custom-fields.{$key}.column");

        return $column === null ? null : $model->getAttribute($column);
    }
}
