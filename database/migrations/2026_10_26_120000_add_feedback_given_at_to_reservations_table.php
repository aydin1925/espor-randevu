<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Bu randevu icin geri bildirim yazildi mi" damgasi.
     *
     * Neden feedbacks tablosuna bakip anlamiyoruz: anonim geri bildirimde
     * reservation_id SAKLANMIYOR. Saklasaydik anonimlik sahte olurdu -
     * yonetici randevuya bakip yazani bulabilirdi.
     *
     * Bu kolon yalnizca "yazildi" bilgisini tutar, KIM yazdigini degil.
     * Boylece hem tek degerlendirme kurali korunur hem anonimlik gercek olur.
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->timestamp('feedback_given_at')->nullable()->after('cancel_reason');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('feedback_given_at');
        });
    }
};
