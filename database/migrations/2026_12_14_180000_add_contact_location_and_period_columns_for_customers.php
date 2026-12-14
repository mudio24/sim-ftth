<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone');
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });

        Schema::table('customer_connection_histories', function (Blueprint $table) {
            $table->string('reason')->nullable()->after('new_status');
            $table->timestamp('started_at')->nullable()->after('notes');
            $table->timestamp('ended_at')->nullable()->after('started_at');

            $table->index(['new_odp_port_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::table('customer_connection_histories', function (Blueprint $table) {
            $table->dropIndex(['new_odp_port_id', 'ended_at']);
            $table->dropColumn(['reason', 'started_at', 'ended_at']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['email', 'latitude', 'longitude']);
        });
    }
};
