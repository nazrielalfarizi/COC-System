<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Persetujuan dua tahap: Verified By (CVE) memverifikasi dulu, baru Approved By (AWO) menyetujui.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('approvals', function (Blueprint $table) {
            $table->enum('kind', ['verified', 'approved'])->default('approved')->change();
        });
    }

    /**
     * Reverse the migrations. Riwayat verifikasi CVE ikut terhapus karena jenis itu tidak dikenal skema lama.
     */
    public function down(): void
    {
        DB::table('approvals')->where('kind', 'verified')->delete();

        Schema::table('approvals', function (Blueprint $table) {
            $table->enum('kind', ['approved'])->default('approved')->change();
        });
    }
};
