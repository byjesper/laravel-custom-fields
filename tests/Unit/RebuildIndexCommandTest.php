<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ByJesper\LaravelCustomFields\Concerns\HasCustomFields;
use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Services\ContextResolver;
use ByJesper\LaravelCustomFields\Support\Context;

it('wipes stale index rows during rebuild when context-enabled console reads fail closed', function (): void {
    configureRebuildIndexInMemoryDatabase();

    config()->set('custom-fields.tenancy.enabled', true);
    config()->set('custom-fields.teams.enabled', false);
    config()->set('custom-fields.entities.models', [
        'contacts' => RebuildIndexContact::class,
    ]);

    Model::clearBootedModels();
    createRebuildIndexTables();

    app()->bind(ContextResolver::class, fn (): ContextResolver => new class implements ContextResolver
    {
        public function current(): Context
        {
            return new Context;
        }

        public function forModel(Model $model): Context
        {
            return new Context(tenantId: $model->getAttribute('tenant_id'));
        }
    });

    $definition = CustomFieldDefinition::withoutGlobalScopes()->create([
        'id' => '018f13ad-7ad2-72f1-9ea1-1867d37a1111',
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
        'id' => '018f13ad-7ad2-72f1-9ea1-1867d37a2222',
        'tenant_id' => 'tenant-a',
        'definition_id' => $definition->id,
        'entity_type' => 'contacts',
        'entity_id' => '018f13ad-7ad2-72f1-9ea1-1867d37a3333',
        'value_string' => 'stale',
        'valid_from' => now()->subMinute(),
        'valid_to' => null,
    ]);

    RebuildIndexContact::query()->create([
        'id' => '018f13ad-7ad2-72f1-9ea1-1867d37a3333',
        'tenant_id' => 'tenant-a',
        'custom_field_values' => ['plan' => ['value' => 'fresh']],
    ]);

    Artisan::call('custom-fields:rebuild-index');

    $rows = CustomFieldIndexValue::withoutGlobalScopes()->get();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()?->value_string)->toBe('fresh')
        ->and($rows->first()?->valid_to)->toBeNull();
});

function configureRebuildIndexInMemoryDatabase(): void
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

function createRebuildIndexTables(): void
{
    Schema::dropIfExists('rebuild_index_contacts');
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

    Schema::create('rebuild_index_contacts', function (Blueprint $table): void {
        $table->string('id')->primary();
        $table->string('tenant_id')->nullable();
        $table->json('custom_field_values')->nullable();
        $table->timestamps();
    });
}

class RebuildIndexContact extends Model
{
    use HasCustomFields;

    public $incrementing = false;

    protected $guarded = [];

    protected $keyType = 'string';

    protected $table = 'rebuild_index_contacts';

    protected ?string $customFieldEntityType = 'contacts';
}
