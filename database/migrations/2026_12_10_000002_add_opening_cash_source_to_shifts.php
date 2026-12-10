<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            if (! Schema::hasColumn('shifts', 'opening_cash_source')) {
                // `carry` = modal disalin dari modal akhir shift sebelumnya,
                // `manual` = kasir mengisi sendiri. Rekap jadi bisa dibedakan.
                $table->string('opening_cash_source')->default('manual')->after('opening_cash');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shifts', function (Blueprint $table) {
            if (Schema::hasColumn('shifts', 'opening_cash_source')) {
                $table->dropColumn('opening_cash_source');
            }
        });
    }
};
