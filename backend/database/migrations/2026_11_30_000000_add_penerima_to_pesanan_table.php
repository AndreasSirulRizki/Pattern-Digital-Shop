<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->string('nama_penerima', 100)->nullable()->after('tipe_pesanan');
            $table->string('no_hp', 20)->nullable()->after('nama_penerima');
            $table->string('kode_pos', 10)->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropColumn(['nama_penerima', 'no_hp', 'kode_pos']);
        });
    }
};
