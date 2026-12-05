<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
     * Cizelgenin kendisi: su saatte merkezi acmaktan kim sorumlu.
     *
     * Beyandan (staff_availabilities) ayri bir tablo, cunku ikisi ayri
     * sey: "bosum" demek sorumluluk almak degil. Ayrica takas sonrasi
     * sorumlu degisiyor ama o kisinin o saatte bos oldugunu soyleyip
     * soylemedigi gecmis bilgisi olarak duruyor.
     */
    public function up(): void
    {
        Schema::create('shift_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_week_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('hour');
            $table->timestamps();

            // Ayni saate ayni kisi iki kez yazilamaz. Birden fazla KISI
            // yazilabilir: en az kac kisi gerektigi ayardan geliyor.
            $table->unique(['date', 'hour', 'user_id']);
            $table->index(['work_week_id', 'date', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_assignments');
    }
};
