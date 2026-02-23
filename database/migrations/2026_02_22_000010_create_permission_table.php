<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permission')) {
            return;
        }

        Schema::create('permission', function (Blueprint $table) {
            $table->id('permissionid');
            $table->string('subject_type', 20);
            $table->unsignedBigInteger('subject_id');
            $table->string('menu_key', 100);

            $table->unique(['subject_type', 'subject_id', 'menu_key'], 'permission_unique_subject_menu');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('permission')) {
            return;
        }

        Schema::dropIfExists('permission');
    }
};

