<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Hatirlatmanin GERCEKTEN gonderildigi an.
 *
 * Panel kilidi bu sutuna bakiyor, takvime degil. Ilk yazimda kilit
 * "cuma 19:00 oldu mu" diye hesapliyordu; bu, zamanlanmis gorev hic
 * calismasa bile insanlari panelden disari atiyordu - yani
 * kendilerine hic gonderilmemis bir istegin cezasini cekiyorlardi.
 *
 * Tetikleyici artik verinin kendisi: hatirlatma gitmediyse kilit de
 * yok. Yan faydasi, ayni tarih aritmetiginin iki yerde (cron ve
 * middleware) ayri ayri yazilmasinin ortadan kalkmasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_weeks', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('work_weeks', function (Blueprint $table) {
            $table->dropColumn('reminded_at');
        });
    }
};
