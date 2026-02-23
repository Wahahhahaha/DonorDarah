<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddQrFieldsToBloodRequestTable extends Migration
{
    public function up()
    {
        Schema::table('blood_request', function (Blueprint $table) {
            $table->string('qr_token')->nullable()->unique()->after('status');
            $table->timestamp('collected_at')->nullable()->after('updated_at');
        });
    }

    public function down()
    {
        Schema::table('blood_request', function (Blueprint $table) {
            $table->dropColumn(['qr_token', 'collected_at']);
        });
    }
}

