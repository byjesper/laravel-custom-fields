<?php

use Yezper\LaravelCustomFields\Http\Controllers\CustomFieldDefinitionController;
use Yezper\LaravelCustomFields\Models\CustomFieldDefinition;
use Yezper\LaravelCustomFields\Models\CustomFieldIndexValue;
use Yezper\LaravelCustomFields\Services\ConfigContextResolver;
use Yezper\LaravelCustomFields\Types\BooleanType;
use Yezper\LaravelCustomFields\Types\DateRangeType;
use Yezper\LaravelCustomFields\Types\DateTimeRangeType;
use Yezper\LaravelCustomFields\Types\DateTimeType;
use Yezper\LaravelCustomFields\Types\DateType;
use Yezper\LaravelCustomFields\Types\DecimalType;
use Yezper\LaravelCustomFields\Types\IntegerType;
use Yezper\LaravelCustomFields\Types\JsonType;
use Yezper\LaravelCustomFields\Types\MultiSelectType;
use Yezper\LaravelCustomFields\Types\RelationshipType;
use Yezper\LaravelCustomFields\Types\SelectType;
use Yezper\LaravelCustomFields\Types\StringType;
use Yezper\LaravelCustomFields\Types\TextType;
use Yezper\LaravelCustomFields\Types\TimeRangeType;
use Yezper\LaravelCustomFields\Types\TimeType;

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
