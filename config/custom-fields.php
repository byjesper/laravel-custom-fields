<?php

use ByJesper\LaravelCustomFields\Http\Controllers\CustomFieldDefinitionController;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Services\ConfigContextResolver;
use ByJesper\LaravelCustomFields\Types\BooleanType;
use ByJesper\LaravelCustomFields\Types\DateRangeType;
use ByJesper\LaravelCustomFields\Types\DateTimeRangeType;
use ByJesper\LaravelCustomFields\Types\DateTimeType;
use ByJesper\LaravelCustomFields\Types\DateType;
use ByJesper\LaravelCustomFields\Types\DecimalType;
use ByJesper\LaravelCustomFields\Types\IntegerType;
use ByJesper\LaravelCustomFields\Types\JsonType;
use ByJesper\LaravelCustomFields\Types\MultiSelectType;
use ByJesper\LaravelCustomFields\Types\RelationshipType;
use ByJesper\LaravelCustomFields\Types\SelectType;
use ByJesper\LaravelCustomFields\Types\StringType;
use ByJesper\LaravelCustomFields\Types\TextType;
use ByJesper\LaravelCustomFields\Types\TimeRangeType;
use ByJesper\LaravelCustomFields\Types\TimeType;

return [
    'models' => [
        'definition' => CustomFieldDefinition::class,
        'index_value' => CustomFieldIndexValue::class,
    ],

    'tables' => [
        'definitions' => 'custom_field_definitions',
        'index_values' => 'custom_field_index_values',
    ],

    'value_column' => 'custom_field_values',

    'entities' => [
        'enabled' => [],
        'models' => [],
    ],

    'relationships' => [
        'targets' => [],
    ],

    'types' => [
        'handlers' => [
            StringType::class,
            TextType::class,
            IntegerType::class,
            DecimalType::class,
            BooleanType::class,
            DateType::class,
            DateTimeType::class,
            TimeType::class,
            DateRangeType::class,
            DateTimeRangeType::class,
            TimeRangeType::class,
            SelectType::class,
            MultiSelectType::class,
            RelationshipType::class,
            JsonType::class,
        ],
        'aliases' => [
            'enum' => 'select',
        ],
    ],

    'decimal' => [
        'precision' => 19,
        'scale' => 4,
    ],

    'context_resolver' => ConfigContextResolver::class,

    'tenancy' => [
        'enabled' => false,
        'column' => 'tenant_id',
        'type' => 'uuid',
        'model' => null,
        'create_foreign_keys' => false,
        'foreign_key_table' => 'tenants',
        'resolver' => null,
    ],

    'teams' => [
        'enabled' => false,
        'column' => 'team_id',
        'type' => 'uuid',
        'model' => null,
        'create_foreign_keys' => false,
        'foreign_key_table' => 'teams',
        'resolver' => null,
    ],

    'authorization' => [
        'definitions' => null,
        'values' => null,
    ],

    'api' => [
        'enabled' => false,
        'prefix' => 'api/custom-fields',
        'name_prefix' => 'custom-fields.',
        'middleware' => ['api'],
        'controller' => CustomFieldDefinitionController::class,
    ],
];
