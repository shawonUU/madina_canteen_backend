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
            $table->foreignId('asset_id')->constrained('assets')->restrictOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicle_lists')->nullOnDelete();
            $table->date('assigned_date');
            $table->date('expected_return_date')->nullable();
            $table->date('returned_date')->nullable();
            $table->enum('status', ['Assigned', 'Returned', 'Cancelled'])->default('Assigned');
            $table->enum('position', ['Front-Left', 'Front-Right', 'Rear-Left', 'Rear-Right'])->nullable();
            $table->text('assignment_remarks')->nullable();
            $table->enum('return_condition', ['Good', 'Damaged', 'Needs Repair'])->nullable();
            $table->text('return_remarks')->nullable();
            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
            $table->index(['vehicle_id', 'status']);
            $table->index('assigned_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_assignments');
    }
};