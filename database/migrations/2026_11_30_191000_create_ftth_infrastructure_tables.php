<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 32)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('olts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('code', 64)->index();
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['area_id', 'name']);
        });

        Schema::create('pons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('olt_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('pon_number');
            $table->string('label')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['olt_id', 'pon_number']);
        });

        Schema::create('odps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->foreignId('pon_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('code', 64)->index();
            $table->text('address')->nullable();
            $table->text('location_hint')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('status', ['active', 'maintenance', 'inactive'])->default('active');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['area_id', 'status']);
            $table->index(['pon_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odps');
        Schema::dropIfExists('pons');
        Schema::dropIfExists('olts');
        Schema::dropIfExists('areas');
    }
};
