<?php

namespace ByJesper\LaravelCustomFields\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    public $incrementing = false;

    protected $guarded = [];

    protected $keyType = 'string';

    protected $table = 'cf_test_organizations';
}
