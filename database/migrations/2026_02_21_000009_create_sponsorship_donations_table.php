<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('sponsorship_donations')) {
            Schema::create('sponsorship_donations', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('userid')->nullable();
                $table->decimal('amount', 15, 2);
                $table->string('proof_path')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sponsorship_donations')) {
            Schema::dropIfExists('sponsorship_donations');
        }
    }
};

