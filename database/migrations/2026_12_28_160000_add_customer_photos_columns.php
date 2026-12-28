<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'ktp_photo_path')) {
                $table->string('ktp_photo_path')->nullable()->after('notes');
            }
            if (! Schema::hasColumn('customers', 'house_photo_path')) {
                $table->string('house_photo_path')->nullable()->after('ktp_photo_path');
            }
            if (! Schema::hasColumn('customers', 'registration_photo_path')) {
                $table->string('registration_photo_path')->nullable()->after('house_photo_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $drop = array_values(array_filter([
                Schema::hasColumn('customers', 'ktp_photo_path') ? 'ktp_photo_path' : null,
                Schema::hasColumn('customers', 'house_photo_path') ? 'house_photo_path' : null,
                Schema::hasColumn('customers', 'registration_photo_path') ? 'registration_photo_path' : null,
            ]));

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
