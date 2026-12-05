<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
     * "Su gun su saatte bosum" beyani. Saat basina bir satir.
     *
     * Aralik olarak (09:00-13:00) saklamak daha az satir ederdi ama her
     * sorgu araligi acmak zorunda kalirdi. Projede doluluk defteri
     * (reservation_slots) zaten saat satiri tutuyor; ayni dil.
     *
     * Tarih WEEKDAY degil gercek tarih: haftanin somut gunleri belli,
     * ve musaitlik servisi tarih stringleriyle calisiyor. Gun numarasi
     * tarihten her an cikarilabilir, tersi icin haftanin baslangicini
     * tasimak gerekirdi.
     */
    public function up(): void
    {
        Schema::create('staff_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_week_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('hour');
            $table->timestamps();

            // Ayni kisi ayni saati iki kez isaretleyemez.
            $table->unique(['user_id', 'date', 'hour']);
            $table->index(['work_week_id', 'date', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_availabilities');
    }
};
