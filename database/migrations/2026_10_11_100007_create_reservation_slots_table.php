<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Doluluk defteri: bir cihazin bir gunun bir saatindeki tek kaydi.
     * UNIQUE(device_id, date, hour) cift rezervasyonu veritabani seviyesinde imkansiz kilar.
     * Ret / iptal durumunda bu satirlar SILINIR; randevu kaydi gecmiste kalir.
     */
    public function up(): void
    {
        Schema::create('reservation_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('hour');
            $table->timestamps();

            $table->unique(['device_id', 'date', 'hour'], 'slot_device_date_hour_unique');
            $table->index(['date', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_slots');
    }
};
