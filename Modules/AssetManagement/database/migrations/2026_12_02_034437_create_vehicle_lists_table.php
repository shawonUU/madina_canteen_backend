<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_lists', function (Blueprint $table) {

            $table->id();
            $table->string('name')->unique();
            $table->string('registration_number')->unique()->nullable();
            $table->string('vehicle_type')->nullable();
            $table->string('chassis_number')->nullable()->unique();
            $table->string('engine_number')->nullable()->unique();
            $table->unsignedSmallInteger('manufacture_year')->nullable();
            $table->string('fuel_type')->nullable();
            $table->date('fitness_expiry_date')->nullable();
            $table->date('tax_token_expiry_date')->nullable();
            $table->date('insurance_expiry_date')->nullable();
            $table->text('remarks')->nullable();
            $table->enum('status', ['Active', 'Inactive'])->default('Active');
            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_lists');
    }
};