<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area_villages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('district', 120)->nullable();
            $table->string('regency', 120)->nullable()->default('Subang');
            $table->string('postal_code', 10)->nullable();
            $table->boolean('is_covered')->default(true);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['area_id', 'name', 'district']);
            $table->index(['area_id', 'district']);
            $table->index('name');
        });

        Schema::create('pops', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['area_id', 'is_active']);
            $table->index('name');
        });

        Schema::create('odcs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('area_id')->constrained('areas')->restrictOnDelete();
            $table->foreignId('pon_id')->constrained('pons')->restrictOnDelete();
            $table->foreignId('area_village_id')->nullable()->constrained('area_villages')->nullOnDelete();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('splitter_ratio', 32)->nullable();
            $table->unsignedSmallInteger('port_capacity')->default(8);
            $table->decimal('in_power_dbm', 6, 2)->nullable();
            $table->decimal('out_power_dbm', 6, 2)->nullable();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 32)->default('active');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['pon_id', 'status']);
            $table->index(['area_id', 'status']);
            $table->index('name');
        });

        Schema::table('olts', function (Blueprint $table): void {
            $table->foreignId('pop_id')->nullable()->after('area_id')->constrained('pops')->nullOnDelete();
        });

        Schema::table('odps', function (Blueprint $table): void {
            $table->foreignId('odc_id')->nullable()->after('pon_id')->constrained('odcs')->nullOnDelete();
            $table->foreignId('area_village_id')->nullable()->after('area_id')->constrained('area_villages')->nullOnDelete();
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->foreignId('area_village_id')->nullable()->after('area_id')->constrained('area_villages')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('area_village_id');
        });

        Schema::table('odps', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('odc_id');
            $table->dropConstrainedForeignId('area_village_id');
        });

        Schema::table('olts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pop_id');
        });

        Schema::dropIfExists('odcs');
        Schema::dropIfExists('pops');
        Schema::dropIfExists('area_villages');
    }
};
