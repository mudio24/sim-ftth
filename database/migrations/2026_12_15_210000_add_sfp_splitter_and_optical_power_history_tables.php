<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pons', function (Blueprint $table) {
            $table->string('sfp_type', 64)->nullable()->after('label');
            $table->decimal('sfp_tx_power_dbm', 5, 2)->nullable()->after('sfp_type');
        });

        Schema::table('odps', function (Blueprint $table) {
            $table->decimal('in_power_dbm', 5, 2)->nullable()->after('status');
            $table->decimal('out_power_dbm', 5, 2)->nullable()->after('in_power_dbm');
            $table->boolean('has_additional_splitter')->default(false)->after('out_power_dbm');
            $table->string('additional_splitter_ratio', 32)->nullable()->after('has_additional_splitter');
            $table->string('additional_splitter_notes', 255)->nullable()->after('additional_splitter_ratio');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('onu_type', 100)->nullable()->after('onu_serial_number');
            $table->decimal('rx_power_dbm', 5, 2)->nullable()->after('onu_type');
        });

        Schema::create('optical_power_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pon_id')->nullable()->constrained('pons')->nullOnDelete();
            $table->foreignId('odp_id')->nullable()->constrained('odps')->nullOnDelete();
            $table->foreignId('odp_port_id')->nullable()->constrained('odp_ports')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->cascadeOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sfp_type', 64)->nullable();
            $table->decimal('olt_tx_dbm', 5, 2)->nullable();
            $table->decimal('odp_in_dbm', 5, 2)->nullable();
            $table->decimal('odp_out_dbm', 5, 2)->nullable();
            $table->decimal('customer_rx_dbm', 5, 2)->nullable();
            $table->decimal('total_loss_db', 5, 2)->nullable();
            $table->string('onu_type', 100)->nullable();
            $table->string('source', 32)->default('manual');
            $table->text('notes')->nullable();
            $table->timestamp('measured_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['pon_id', 'measured_at']);
            $table->index(['odp_id', 'measured_at']);
            $table->index(['customer_id', 'measured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('optical_power_histories');

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['onu_type', 'rx_power_dbm']);
        });

        Schema::table('odps', function (Blueprint $table) {
            $table->dropColumn([
                'in_power_dbm',
                'out_power_dbm',
                'has_additional_splitter',
                'additional_splitter_ratio',
                'additional_splitter_notes',
            ]);
        });

        Schema::table('pons', function (Blueprint $table) {
            $table->dropColumn(['sfp_type', 'sfp_tx_power_dbm']);
        });
    }
};
