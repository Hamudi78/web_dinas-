<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rka', function (Blueprint $table) {
            $table->unsignedBigInteger('ID')->primary();
            $table->string('KD_PROG', 20)->nullable();
            $table->string('PROG', 255)->nullable();
            $table->string('KD_KEG', 30)->nullable();
            $table->string('KEG', 255)->nullable();
            $table->string('KD_SUB_KEG', 40)->nullable();
            $table->string('SUB_KEG', 255)->nullable();
            $table->string('KD_REK', 30)->nullable();
            $table->string('URAI_KD_REK', 255)->nullable();
            $table->string('[ # ]', 500)->nullable();
            $table->string('[ - ]', 255)->nullable();
            $table->string('URAIAN', 500)->nullable();
            $table->decimal('KOEFHIT', 18, 4)->default(0);
            $table->string('KOEF_OLD', 100)->nullable();
            $table->string('SAT_OLD', 50)->nullable();
            $table->decimal('HRG_OLD', 18, 2)->default(0);
            $table->decimal('PPN_OLD', 18, 2)->default(0);
            $table->decimal('TOTAL_OLD', 18, 2)->default(0);
            $table->string('TAHUN', 20)->nullable();

            $table->index('KD_PROG');
            $table->index('KD_KEG');
            $table->index('KD_SUB_KEG');
            $table->index('KD_REK');
            $table->index('TAHUN');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rka');
    }
};
