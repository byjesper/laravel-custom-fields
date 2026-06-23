<?php

namespace ByJesper\LaravelCustomFields\Services;

use Illuminate\Database\Eloquent\Model;
use ByJesper\LaravelCustomFields\Support\Context;

interface ContextResolver
{
    public function current(): Context;

    public function forModel(Model $model): Context;
}
