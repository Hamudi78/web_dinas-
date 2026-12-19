<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pencairans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_bukti', 30)->nullable()->unique();
            $table->foreignId('rekening_id')->constrained('rekenings')->restrictOnDelete();
            $table->date('tanggal');
            $table->decimal('jumlah', 18, 2);
            $table->string('penerima', 150);
            $table->text('keperluan');
            $table->string('status', 20)->default('diajukan');
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disbursed_at')->nullable();
            $table->date('tanggal_pencairan')->nullable();
            $table->timestamps();

            $table->index(['rekening_id', 'status']);
            $table->index(['status', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pencairans');
    }
};
