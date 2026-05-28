<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

if (! function_exists('custom_fields_context_columns')) {
    /** @return array<int, string> */
    function custom_fields_context_columns(): array
    {
        return array_values(array_filter([
            config('custom-fields.tenancy.enabled', false) ? config('custom-fields.tenancy.column', 'tenant_id') : null,
            config('custom-fields.teams.enabled', false) ? config('custom-fields.teams.column', 'team_id') : null,
        ]));
    }
}

if (! function_exists('add_custom_fields_context_columns')) {
    function add_custom_fields_context_columns(Blueprint $table): void
    {
        foreach (['tenancy', 'teams'] as $context) {
            if (! config("custom-fields.{$context}.enabled", false)) {
                continue;
            }

            $column = config("custom-fields.{$context}.column");

            if (config("custom-fields.{$context}.type", 'uuid') === 'uuid') {
                $definition = $table->uuid($column)->nullable();
            } else {
                $definition = $table->unsignedBigInteger($column)->nullable();
            }

            if (config("custom-fields.{$context}.create_foreign_keys", false)) {
                $definition->constrained(config("custom-fields.{$context}.foreign_key_table"))->cascadeOnDelete();
            }
        }
    }
}

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('custom-fields.tables.definitions', 'custom_field_definitions');

        Schema::create($tableName, function (Blueprint $table): void {
            $table->uuid('id')->primary();
            add_custom_fields_context_columns($table);
            $table->string('entity_type');
            $table->string('field_name');
            $table->jsonb('field_label');
            $table->string('field_type');
            $table->jsonb('config')->default('{}');
            $table->jsonb('validation_rules')->default('{}');
            $table->jsonb('conditional_visibility')->nullable();
            $table->jsonb('default_value')->nullable();
            $table->string('group_level_1')->nullable();
            $table->string('group_level_2')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(array_merge(custom_fields_context_columns(), ['entity_type', 'field_name']), 'cfd_context_entity_field_unique');
            $table->index(array_merge(custom_fields_context_columns(), ['entity_type', 'is_active', 'sort_order']), 'cfd_context_entity_active_sort_idx');
        });

        DB::statement("
            ALTER TABLE {$tableName}
            ADD CONSTRAINT custom_field_definitions_field_name_format
            CHECK (field_name ~ '^[a-z0-9_]+$')
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists(config('custom-fields.tables.definitions', 'custom_field_definitions'));
    }
};
