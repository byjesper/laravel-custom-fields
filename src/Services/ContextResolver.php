<?php

namespace ByJesper\LaravelCustomFields\Services;

use ByJesper\LaravelCustomFields\Support\Context;
use Illuminate\Database\Eloquent\Model;

interface ContextResolver
{
    public function current(): Context;

    public function forModel(Model $model): Context;
}
