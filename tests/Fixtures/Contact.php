<?php

namespace ByJesper\LaravelCustomFields\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use ByJesper\LaravelCustomFields\Concerns\HasCustomFields;

class Contact extends Model
{
    use HasCustomFields;

    public $incrementing = false;

    protected $guarded = [];

    protected $keyType = 'string';

    protected $table = 'cf_test_contacts';

    protected string $customFieldEntityType = 'contact';
}
