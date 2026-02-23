<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('activity_logs', 'ip_address')) {
                $table->string('ip_address', 45)->nullable()->after('action');
            }
            if (!Schema::hasColumn('activity_logs', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('ip_address');
            }
            if (!Schema::hasColumn('activity_logs', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            if (Schema::hasColumn('activity_logs', 'ip_address')) {
                $table->dropColumn('ip_address');
            }
            if (Schema::hasColumn('activity_logs', 'latitude')) {
                $table->dropColumn('latitude');
            }
            if (Schema::hasColumn('activity_logs', 'longitude')) {
                $table->dropColumn('longitude');
            }
        });
    }
};

