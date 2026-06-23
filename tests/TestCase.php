<?php

namespace ByJesper\LaravelCustomFields\Tests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Tpetry\PostgresqlEnhanced\PostgresqlEnhancedServiceProvider;
use ByJesper\LaravelCustomFields\CustomFieldsServiceProvider;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Contact;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Organization;

class TestCase extends Orchestra
{
    /** @return array<int, class-string> */
    protected function getPackageProviders($app): array
    {
        return [
            PostgresqlEnhancedServiceProvider::class,
            CustomFieldsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.timezone', 'UTC');
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        $app['config']->set('custom-fields.entities.enabled', ['contact']);
        $app['config']->set('custom-fields.entities.models.contact', Contact::class);
        $app['config']->set('custom-fields.relationships.targets.organization', [
            'model' => Organization::class,
            'display_field' => 'name',
        ]);
        $app['config']->set('custom-fields.api.enabled', true);
        $app['config']->set('custom-fields.api.middleware', []);
    }

    public function resetSqliteDatabase(): void
    {
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Model::clearBootedModels();
    }

    public function createCustomFieldTables(): void
    {
        Schema::dropIfExists('custom_field_index_values');
        Schema::dropIfExists('custom_field_definitions');

        Schema::create('custom_field_definitions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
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
            $table->uuid('id')->primary();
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

    public function createEntityTables(): void
    {
        Schema::dropIfExists('cf_test_contacts');
        Schema::dropIfExists('cf_test_organizations');

        Schema::create('cf_test_contacts', function (Blueprint $table): void {
            $this->createEntityIdColumn($table);
            $table->string('tenant_id')->nullable();
            $table->string('name')->nullable();
            $table->json('custom_field_values')->nullable();
            $table->timestamps();
        });

        Schema::create('cf_test_organizations', function (Blueprint $table): void {
            $this->createEntityIdColumn($table);
            $table->string('name');
            $table->timestamps();
        });
    }

    private function createEntityIdColumn(Blueprint $table): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            $table->uuid('id')->primary();

            return;
        }

        $table->string('id')->primary();
    }

    public function usePostgresIntegrationDatabase(): bool
    {
        $connection = env('CUSTOM_FIELDS_INTEGRATION_DB_CONNECTION', 'pgsql');
        $database = env('CUSTOM_FIELDS_INTEGRATION_DB_DATABASE');

        if ($database === null) {
            return false;
        }

        config()->set('database.default', $connection);
        config()->set("database.connections.{$connection}", [
            'driver' => 'pgsql',
            'host' => env('CUSTOM_FIELDS_INTEGRATION_DB_HOST', '127.0.0.1'),
            'port' => env('CUSTOM_FIELDS_INTEGRATION_DB_PORT', '5432'),
            'database' => $database,
            'username' => env('CUSTOM_FIELDS_INTEGRATION_DB_USERNAME', 'postgres'),
            'password' => env('CUSTOM_FIELDS_INTEGRATION_DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ]);

        DB::purge($connection);

        try {
            DB::connection($connection)->getPdo();
        } catch (\Throwable) {
            return false;
        }

        Model::clearBootedModels();

        return true;
    }
}
