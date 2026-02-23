<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('userid')->nullable();
            $table->string('table_name');
            $table->unsignedBigInteger('record_id')->nullable();
            $table->string('action');
            $table->text('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['table_name', 'action']);
            $table->index(['table_name', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};

