<?php

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Services\ContextResolver;
use ByJesper\LaravelCustomFields\Services\CustomFieldSyncService;
use ByJesper\LaravelCustomFields\Support\Context;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('accepts mutable or immutable framework dates when syncing index rows', function (): void {
    $service = new ReflectionClass(CustomFieldSyncService::class);
    $expireActiveRowType = $service->getMethod('expireActiveRow')->getParameters()[3]->getType()?->getName();
    $insertNewRowType = $service->getMethod('insertNewRow')->getParameters()[4]->getType()?->getName();

    expect($expireActiveRowType)
        ->toBe(CarbonInterface::class)
        ->and($insertNewRowType)
        ->toBe(CarbonInterface::class)
        ->and(is_a(Carbon::class, $expireActiveRowType, true))
        ->toBeTrue()
        ->and(is_a(CarbonImmutable::class, $expireActiveRowType, true))
        ->toBeTrue()
        ->and(is_a(Carbon::class, $insertNewRowType, true))
        ->toBeTrue()
        ->and(is_a(CarbonImmutable::class, $insertNewRowType, true))
        ->toBeTrue();
});

it('syncs with the model context when the current context differs', function (): void {
    configureCustomFieldSyncInMemoryDatabase();

    config()->set('custom-fields.tenancy.enabled', true);
    config()->set('custom-fields.teams.enabled', false);

    Model::clearBootedModels();
    createCustomFieldSyncTables();

    app()->bind(ContextResolver::class, fn (): ContextResolver => new class implements ContextResolver
    {
        public function current(): Context
        {
            return new Context(tenantId: 'tenant-b');
        }

        public function forModel(Model $model): Context
        {
            return new Context(tenantId: $model->getAttribute('tenant_id'));
        }
    });

    $definition = CustomFieldDefinition::withoutGlobalScopes()->create([
        'id' => '018f11f2-7ad2-72f1-9ea1-1867d37a1111',
        'tenant_id' => 'tenant-a',
        'entity_type' => 'contacts',
        'field_name' => 'plan',
        'field_label' => ['en' => 'Plan'],
        'field_type' => 'string',
        'config' => [],
        'validation_rules' => [],
        'conditional_visibility' => null,
        'default_value' => null,
        'group_level_1' => null,
        'group_level_2' => null,
        'sort_order' => 0,
        'is_active' => true,
    ]);

    CustomFieldIndexValue::withoutGlobalScopes()->create([
        'id' => '018f11f2-7ad2-72f1-9ea1-1867d37a2222',
        'tenant_id' => 'tenant-a',
        'definition_id' => $definition->id,
        'entity_type' => 'contacts',
        'entity_id' => '018f11f2-7ad2-72f1-9ea1-1867d37a3333',
        'value_string' => 'old',
        'valid_from' => now()->subMinute(),
        'valid_to' => null,
    ]);

    $entity = new class(['id' => '018f11f2-7ad2-72f1-9ea1-1867d37a3333', 'tenant_id' => 'tenant-a']) extends Model
    {
        public $incrementing = false;

        protected $guarded = [];

        protected $keyType = 'string';

        public function getCustomFieldEntityType(): string
        {
            return 'contacts';
        }
    };

    app(CustomFieldSyncService::class)->syncToIndex($entity, ['plan' => 'new'], []);

    $rows = CustomFieldIndexValue::withoutGlobalScopes()
        ->orderBy('value_string')
        ->get(['value_string', 'valid_to']);

    expect($rows)->toHaveCount(2)
        ->and($rows[0]->value_string)->toBe('new')
        ->and($rows[0]->valid_to)->toBeNull()
        ->and($rows[1]->value_string)->toBe('old')
        ->and($rows[1]->valid_to)->not->toBeNull();
});

function configureCustomFieldSyncInMemoryDatabase(): void
{
    config()->set('database.default', 'sqlite');
    config()->set('database.connections.sqlite', [
        'driver' => 'sqlite',
        'database' => ':memory:',
        'prefix' => '',
        'foreign_key_constraints' => false,
    ]);

    DB::purge('sqlite');
    DB::reconnect('sqlite');
}

function createCustomFieldSyncTables(): void
{
    Schema::dropIfExists('custom_field_index_values');
    Schema::dropIfExists('custom_field_definitions');

    Schema::create('custom_field_definitions', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('tenant_id')->nullable();
        $table->string('team_id')->nullable();
        $table->string('entity_type');
        $table->string('field_name');
        $table->json('field_label');
        $table->string('field_type');
        $table->json('config')->nullable();
        $table->json('validation_rules')->nullable();
        $table->json('conditional_visibility')->nullable();
        $table->json('default_value')->nullable();
        $table->string('group_level_1')->nullable();
        $table->string('group_level_2')->nullable();
        $table->integer('sort_order')->default(0);
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        $table->softDeletes();
    });

    Schema::create('custom_field_index_values', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('tenant_id')->nullable();
        $table->string('team_id')->nullable();
        $table->string('definition_id');
        $table->string('entity_type');
        $table->string('entity_id');
        $table->string('value_string')->nullable();
        $table->text('value_text')->nullable();
        $table->integer('value_integer')->nullable();
        $table->decimal('value_decimal')->nullable();
        $table->boolean('value_boolean')->nullable();
        $table->date('value_date')->nullable();
        $table->dateTime('value_datetime')->nullable();
        $table->time('value_time')->nullable();
        $table->string('value_uuid')->nullable();
        $table->json('value_json')->nullable();
        $table->dateTime('valid_from');
        $table->dateTime('valid_to')->nullable();
        $table->timestamps();
    });
}
