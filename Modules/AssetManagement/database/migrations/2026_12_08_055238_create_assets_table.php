<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('serial_number')->nullable()->unique();
            $table->date('purchase_date');
            $table->decimal('purchase_price', 12, 2)->default(0);
            $table->string('supplier_name')->nullable();
            $table->string('invoice_number')->nullable();
            $table->date('warranty_expiry_date')->nullable();
            $table->string('image')->nullable();
            $table->text('description')->nullable();
            $table->text('remarks')->nullable();
            $table->string('public_token', 64)->nullable()->unique();

            $table->enum('status', [
                'Available',
                'Assigned',
                'Damaged',
                'Maintenance',
                'Disposed',
            ])->default('Available');

            $table->foreignId('category_id')->nullable()->constrained('asset_categories')->nullOnDelete();
            $table->foreignId('sub_category_id')->nullable()->constrained('asset_sub_categories')->nullOnDelete();
            $table->foreignId('group_id')->nullable()->constrained('asset_groups')->nullOnDelete();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index('purchase_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};