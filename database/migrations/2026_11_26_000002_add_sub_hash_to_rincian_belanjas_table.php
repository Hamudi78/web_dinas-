<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rincian_belanjas', function (Blueprint $table) {
            $table->string('sub_hash', 500)->nullable()->after('hash');
        });
    }

    public function down(): void
    {
        Schema::table('rincian_belanjas', function (Blueprint $table) {
            $table->dropColumn('sub_hash');
        });
    }
};
