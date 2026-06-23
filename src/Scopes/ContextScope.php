<?php

namespace ByJesper\LaravelCustomFields\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use ByJesper\LaravelCustomFields\Services\ContextResolver;

/** @implements Scope<Model> */
class ContextScope implements Scope
{
    public static function enabled(): bool
    {
        return config('custom-fields.tenancy.enabled', false)
            || config('custom-fields.teams.enabled', false);
    }

    /** @param  Builder<covariant Model>  $builder */
    public function apply(Builder $builder, Model $model): void
    {
        $constraints = $this->constraints();

        if ($constraints === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        foreach ($constraints as $constraint) {
            $builder->where($model->qualifyColumn($constraint['column']), $constraint['value']);
        }
    }

    /** @return list<array{column: string, value: string}>|null */
    private function constraints(): ?array
    {
        if (! app()->bound(ContextResolver::class)) {
            return null;
        }

        $context = app(ContextResolver::class)->current();
        $constraints = [];

        foreach (['tenancy' => 'tenantId', 'teams' => 'teamId'] as $feature => $property) {
            if (! config("custom-fields.{$feature}.enabled", false)) {
                continue;
            }

            $column = config("custom-fields.{$feature}.column");
            $value = $context->{$property};

            if (! is_string($column) || $column === '' || $value === null) {
                return null;
            }

            $constraints[] = ['column' => $column, 'value' => $value];
        }

        return $constraints;
    }
}
