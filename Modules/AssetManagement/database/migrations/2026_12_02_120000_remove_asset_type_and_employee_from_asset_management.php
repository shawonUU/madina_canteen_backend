<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function dropColumnIfPresent(string $tableName, string $column): void
    {
        if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, $column)) {
            return;
        }

        $foreignKeys = Schema::getForeignKeys($tableName);
        $hasForeignKey = collect($foreignKeys)->contains(
            fn ($key) => in_array($column, $key['columns'] ?? [], true)
        );

        Schema::table($tableName, function (Blueprint $table) use ($column, $hasForeignKey) {
            if ($hasForeignKey) {
                $table->dropForeign([$column]);
            }

            $table->dropColumn($column);
        });
    }

    public function up(): void
    {
        $this->dropColumnIfPresent('assets', 'asset_type_id');
        $this->dropColumnIfPresent('asset_assignments', 'employee_id');
        $this->dropColumnIfPresent('vehicle_lists', 'asset_id');
    }

    public function down(): void
    {
        if (Schema::hasTable('assets') && !Schema::hasColumn('assets', 'asset_type_id')) {
            Schema::table('assets', function (Blueprint $table) {
                $table->unsignedBigInteger('asset_type_id')->nullable();
            });
        }

        if (Schema::hasTable('asset_assignments') && !Schema::hasColumn('asset_assignments', 'employee_id')) {
            Schema::table('asset_assignments', function (Blueprint $table) {
                $table->unsignedBigInteger('employee_id')->nullable();
            });
        }
    }
};
