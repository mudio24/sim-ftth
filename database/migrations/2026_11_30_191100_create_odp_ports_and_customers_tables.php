<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odp_ports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('odp_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('port_number');
            $table->enum('status', ['available', 'occupied', 'reserved', 'damaged'])->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['odp_id', 'port_number']);
            $table->index(['odp_id', 'status']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->foreignId('odp_port_id')->nullable()->unique()->constrained('odp_ports')->restrictOnDelete();
            $table->string('customer_code', 64)->unique();
            $table->string('name');
            $table->string('phone', 32)->nullable();
            $table->text('address')->nullable();
            $table->string('service_package')->nullable();
            $table->enum('status', ['active', 'isolated', 'inactive', 'pending'])->default('pending');
            $table->date('installed_at')->nullable();
            $table->string('onu_serial_number', 100)->nullable();
            $table->string('mac_address', 17)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['area_id', 'status']);
            $table->index(['status', 'name']);
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
        Schema::dropIfExists('odp_ports');
    }
};
