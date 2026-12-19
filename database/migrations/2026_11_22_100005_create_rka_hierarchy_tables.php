<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kegiatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bidang_id')->constrained('bidangs')->cascadeOnDelete();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('sub_kegiatans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatans')->cascadeOnDelete();
            $table->string('kode', 40);
            $table->text('nama');
            $table->timestamps();

            $table->unique(['kegiatan_id', 'kode']);
        });

        Schema::create('rincian_belanjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_kegiatan_id')->constrained('sub_kegiatans')->cascadeOnDelete();
            $table->foreignId('rekening_id')->constrained('rekenings')->restrictOnDelete();
            $table->unsignedInteger('baris_sumber')->unique();
            $table->string('uraian', 500);
            $table->text('hash')->nullable();
            $table->decimal('koefisien', 18, 4)->default(0);
            $table->string('koefisien_teks', 50)->nullable();
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->decimal('ppn', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->string('sumber_dana', 50)->nullable();
            $table->unsignedSmallInteger('tahun');
            $table->timestamps();

            $table->index(['rekening_id', 'tahun']);
            $table->index(['sub_kegiatan_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_belanjas');
        Schema::dropIfExists('sub_kegiatans');
        Schema::dropIfExists('kegiatans');
    }
};
