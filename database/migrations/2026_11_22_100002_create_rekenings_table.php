<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bidang_id')->constrained('bidangs')->cascadeOnDelete();
            $table->string('kode_rekening', 30)->unique();
            $table->string('uraian');
            $table->string('sumber_dana', 50)->default('APBD');
            $table->decimal('pagu_anggaran', 18, 2)->default(0);
            $table->unsignedSmallInteger('tahun')->default(2027);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['tahun', 'bidang_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekenings');
    }
};
