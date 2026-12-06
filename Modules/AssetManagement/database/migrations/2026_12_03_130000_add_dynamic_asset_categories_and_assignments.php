<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable();
            $table->foreignId('updated_by')->nullable();
            $table->timestamps();
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('code')->constrained('asset_categories')->nullOnDelete();
        });

        Schema::table('asset_assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('assignment_type_id')->nullable()->after('asset_id');
            $table->string('assigned_to_type', 40)->nullable()->after('assignment_type_id');
            $table->unsignedBigInteger('assigned_to_id')->nullable()->after('assigned_to_type');
            $table->string('assigned_to_name')->nullable()->after('assigned_to_id');
            $table->json('field_values')->nullable()->after('assignment_remarks');
            $table->index(['assigned_to_type', 'assigned_to_id'], 'asset_assignment_target_index');
            $table->index('assignment_type_id');
        });

        Schema::create('asset_assignment_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('target_type', 40);
            $table->json('fields')->nullable();
            $table->boolean('allow_multiple')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('asset_assignments', function (Blueprint $table) {
            $table->foreign('assignment_type_id')->references('id')->on('asset_assignment_types')->nullOnDelete();
        });

        DB::table('asset_assignment_types')->insert([
            ['name'=>'Employee','code'=>'employee','target_type'=>'employee','fields'=>json_encode([
                ['key'=>'department','label'=>'Department','type'=>'text','required'=>false],
                ['key'=>'designation','label'=>'Designation','type'=>'text','required'=>false],
                ['key'=>'issue_condition','label'=>'Issue Condition','type'=>'select','options'=>['New','Good','Fair'],'required'=>true],
            ]),'allow_multiple'=>false,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['name'=>'Vehicle','code'=>'vehicle','target_type'=>'vehicle','fields'=>json_encode([
                ['key'=>'position','label'=>'Installation Position','type'=>'text','required'=>false],
                ['key'=>'installation_date','label'=>'Installation Date','type'=>'date','required'=>false],
                ['key'=>'meter_reading','label'=>'Meter Reading','type'=>'number','required'=>false],
                ['key'=>'serial_reference','label'=>'Serial / Reference','type'=>'text','required'=>false],
            ]),'allow_multiple'=>true,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['name'=>'Another Asset','code'=>'asset','target_type'=>'asset','fields'=>json_encode([
                ['key'=>'relationship','label'=>'Relationship / Position','type'=>'text','required'=>false],
                ['key'=>'installed_at','label'=>'Installation Date','type'=>'date','required'=>false],
                ['key'=>'remarks','label'=>'Remarks','type'=>'textarea','required'=>false],
            ]),'allow_multiple'=>true,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['name'=>'Department','code'=>'department','target_type'=>'department','fields'=>json_encode([
                ['key'=>'location','label'=>'Location','type'=>'text','required'=>false],
            ]),'allow_multiple'=>false,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['name'=>'Location','code'=>'location','target_type'=>'location','fields'=>json_encode([
                ['key'=>'custodian','label'=>'Custodian','type'=>'text','required'=>false],
            ]),'allow_multiple'=>false,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()],
        ]);

        DB::table('asset_assignments')->whereNotNull('vehicle_id')->update([
            'assigned_to_type' => 'vehicle',
            'assigned_to_id' => DB::raw('vehicle_id'),
        ]);
    }

    public function down(): void
    {
        Schema::table('asset_assignments', function (Blueprint $table) {
            $table->dropForeign(['assignment_type_id']);
        });
        Schema::dropIfExists('asset_assignment_types');
        Schema::table('asset_assignments', function (Blueprint $table) {
            $table->dropIndex('asset_assignment_target_index');
            $table->dropIndex(['assignment_type_id']);
            $table->dropColumn(['assignment_type_id','assigned_to_type','assigned_to_id','assigned_to_name','field_values']);
        });
        Schema::table('assets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });
        Schema::dropIfExists('asset_categories');
    }
};
