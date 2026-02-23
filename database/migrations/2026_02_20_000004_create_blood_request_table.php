<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('blood_request')) {
            Schema::create('blood_request', function (Blueprint $table) {
                $table->bigIncrements('requestid');
                $table->unsignedBigInteger('userid');
                $table->unsignedBigInteger('bloodid');
                $table->unsignedBigInteger('placeid');
                $table->integer('quantity_pack');
                $table->integer('quantity_ml');
                $table->string('medical_proof_path')->nullable();
                $table->text('details');
                $table->string('status')->default('pending');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('blood_request')) {
            Schema::dropIfExists('blood_request');
        }
    }
};

