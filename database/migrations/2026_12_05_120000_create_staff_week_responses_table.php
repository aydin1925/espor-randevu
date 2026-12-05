<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Bu kisi bu hafta icin CEVAP VERDI" kaydi.
 *
 * staff_availabilities tablosu tek basina bu soruyu cevaplayamiyor:
 * orada satiri olmayan kisi ya formu doldurmamistir ya da "bu hafta
 * hic musait degilim" demistir. Ikisi ayni sey degil - birincisi
 * hatirlatilmali ve panele girisi engellenmeli, ikincisi rahat
 * birakilmali. Sayiyla ayirt edilemeyen bir durum, kendi satirini
 * hak ediyor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_week_responses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('work_week_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('responded_at');

            $table->timestamps();

            // Bir kisi bir hafta icin bir kez cevap verir; tekrar
            // kaydederse ayni satir guncellenir.
            $table->unique(['work_week_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_week_responses');
    }
};
