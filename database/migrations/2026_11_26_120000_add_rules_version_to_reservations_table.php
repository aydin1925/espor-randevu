<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Randevu alan kisi, cihazlarin ve alanin temizliginden sorumlu
 * oldugunu kabul ediyor. Bu onayi saklamazsak, sonradan bir
 * tartismada "ben boyle bir sey okumadim" denildiginde elimizde
 * hicbir sey olmaz.
 *
 * SURUM saklaniyor, sadece "onayladi" bayragi degil: kural metni
 * degistiginde eski surume verilmis onay yeni metni kapsamaz.
 * KVKK onayinda da ayni yaklasim var.
 *
 * Eski kayitlarda bos kaliyor - o randevular alinirken boyle bir
 * kural yoktu, geriye donuk onaylamis gibi gostermek yanlis olur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->string('rules_version', 20)->nullable()->after('student_note');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn('rules_version');
        });
    }
};
