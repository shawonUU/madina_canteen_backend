<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();

            $table->enum('assignment_type', [
                'Employee Assignment',
                'Department Assignment',
                'Asset To Asset Assignment',
                'Project Assignment',
            ]);

            $table->foreignId('asset_id')
                ->constrained('assets')
                ->restrictOnDelete();

            $table->foreignId('employee_id')
                ->nullable()
                ->constrained('employees')
                ->restrictOnDelete();

            $table->foreignId('department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            $table->foreignId('assigned_to_asset_id')
                ->nullable()
                ->constrained('assets')
                ->restrictOnDelete();

            $table->foreignId('project_id')
                ->nullable()
                ->restrictOnDelete();

            $table->foreignId('component_position_id')
                ->nullable()
                ->constrained('component_positions')
                ->restrictOnDelete();

            $table->string('component_position')->nullable();

            $table->date('assigned_date');
            $table->date('expected_return_date')->nullable();
            $table->date('returned_date')->nullable();

            $table->enum('status', [
                'Assigned',
                'Returned',
                'Cancelled',
            ])->default('Assigned');

            $table->text('assignment_remarks')->nullable();

            $table->enum('return_condition', [
                'Good',
                'Damaged',
                'Needs Repair',
            ])->nullable();

            $table->text('return_remarks')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['asset_id', 'status']);
            $table->index(['assignment_type', 'status']);
            $table->index('assigned_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
    }
};