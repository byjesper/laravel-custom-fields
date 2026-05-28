<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Tpetry\PostgresqlEnhanced\Schema\Blueprint;
use Tpetry\PostgresqlEnhanced\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('custom-fields.tables.index_values', 'custom_field_index_values');
        $definitionTable = config('custom-fields.tables.definitions', 'custom_field_definitions');
        $precision = config('custom-fields.decimal.precision', 19);
        $scale = config('custom-fields.decimal.scale', 4);

        Schema::create($tableName, function (Blueprint $table) use ($definitionTable, $precision, $scale): void {
            $table->uuid('id')->primary();
            add_custom_fields_context_columns($table);
            $table->foreignUuid('definition_id')->constrained($definitionTable)->cascadeOnDelete();
            $table->string('entity_type');
            $table->uuid('entity_id');
            $table->string('value_string', 512)->nullable();
            $table->text('value_text')->nullable();
            $table->bigInteger('value_integer')->nullable();
            $table->decimal('value_decimal', $precision, $scale)->nullable();
            $table->boolean('value_boolean')->nullable();
            $table->date('value_date')->nullable();
            $table->dateTime('value_datetime')->nullable();
            $table->time('value_time')->nullable();
            $table->uuid('value_uuid')->nullable();
            $table->jsonb('value_json')->nullable();
            $table->timestamp('valid_from');
            $table->timestamp('valid_to')->nullable();
            $table->timestamps();

            foreach (['value_string', 'value_text', 'value_integer', 'value_decimal', 'value_boolean', 'value_date', 'value_datetime', 'value_time', 'value_uuid'] as $column) {
                $table->index(array_merge(custom_fields_context_columns(), ['entity_type', 'definition_id', $column]), "cfiv_{$column}_idx");
            }

            $table->index(array_merge(custom_fields_context_columns(), ['entity_type', 'entity_id', 'valid_to']), 'cfiv_context_entity_valid_to_idx');
            $table->uniqueIndex(array_merge(custom_fields_context_columns(), ['definition_id', 'entity_id']))->where('valid_to IS NULL');
        });

        DB::statement("CREATE INDEX cfiv_value_json_gin_idx ON {$tableName} USING GIN (value_json)");
    }

    public function down(): void
    {
        Schema::dropIfExists(config('custom-fields.tables.index_values', 'custom_field_index_values'));
    }
};
