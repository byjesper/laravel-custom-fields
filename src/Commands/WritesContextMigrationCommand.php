<?php

namespace ByJesper\LaravelCustomFields\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

abstract class WritesContextMigrationCommand extends Command
{
    abstract protected function contextKey(): string;

    public function handle(): int
    {
        $key = $this->contextKey();
        $column = config("custom-fields.{$key}.column", Str::singular($key).'_id');
        $type = config("custom-fields.{$key}.type", 'uuid');
        $definitions = config('custom-fields.tables.definitions', 'custom_field_definitions');
        $indexValues = config('custom-fields.tables.index_values', 'custom_field_index_values');
        $timestamp = now()->format('Y_m_d_His');
        $path = database_path("migrations/{$timestamp}_add_{$column}_to_custom_fields_tables.php");
        $method = $type === 'uuid' ? 'uuid' : 'unsignedBigInteger';

        File::put($path, <<<PHP
<?php

use Illuminate\\Database\\Migrations\\Migration;
use Tpetry\\PostgresqlEnhanced\\Schema\\Blueprint;
use Tpetry\\PostgresqlEnhanced\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('{$definitions}', function (Blueprint \$table): void {
            \$table->{$method}('{$column}')->nullable()->index();
        });

        Schema::table('{$indexValues}', function (Blueprint \$table): void {
            \$table->{$method}('{$column}')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('{$indexValues}', function (Blueprint \$table): void {
            \$table->dropColumn('{$column}');
        });

        Schema::table('{$definitions}', function (Blueprint \$table): void {
            \$table->dropColumn('{$column}');
        });
    }
};
PHP);

        $this->components->info("Migration created: {$path}");

        return self::SUCCESS;
    }
}
