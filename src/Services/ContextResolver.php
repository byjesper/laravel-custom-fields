<?php

namespace Yezper\LaravelCustomFields\Services;

use Illuminate\Database\Eloquent\Model;
use Yezper\LaravelCustomFields\Support\Context;

interface ContextResolver
{
    public function current(): Context;

    public function forModel(Model $model): Context;
}
