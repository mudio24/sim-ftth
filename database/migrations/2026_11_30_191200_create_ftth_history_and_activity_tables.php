<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_connection_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('old_odp_port_id')->nullable()->constrained('odp_ports')->restrictOnDelete();
            $table->foreignId('new_odp_port_id')->nullable()->constrained('odp_ports')->restrictOnDelete();
            $table->enum('action', ['installed', 'moved', 'status_changed', 'disconnected', 'reactivated']);
            $table->enum('old_status', ['active', 'isolated', 'inactive', 'pending'])->nullable();
            $table->enum('new_status', ['active', 'isolated', 'inactive', 'pending'])->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('odp_capacity_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('odp_id')->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('total_ports');
            $table->unsignedInteger('occupied_ports');
            $table->unsignedInteger('available_ports');
            $table->unsignedInteger('reserved_ports');
            $table->unsignedInteger('damaged_ports');
            $table->decimal('utilization_percentage', 5, 2)->nullable();
            $table->enum('capacity_status', ['available', 'near_full', 'full', 'overcapacity']);
            $table->timestamp('recorded_at')->useCurrent();

            $table->index(['odp_id', 'recorded_at']);
        });

        Schema::create('odp_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('odp_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['odp_id', 'created_at']);
        });

        Schema::create('odp_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('odp_id')->constrained()->restrictOnDelete();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('storage_disk', 32)->default('public');
            $table->string('path', 1024);
            $table->string('original_name')->nullable();
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('caption')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['odp_id', 'created_at']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100)->index();
            $table->nullableMorphs('subject');
            $table->text('description')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('odp_photos');
        Schema::dropIfExists('odp_notes');
        Schema::dropIfExists('odp_capacity_histories');
        Schema::dropIfExists('customer_connection_histories');
    }
};
