<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
     * Bir calisma haftasi ve icinde bulundugu asama.
     *
     * Neden ayri bir tablo? "Herkes bos saatlerini girdi mi", "cizelge
     * uretildi mi" ve "cizelge yayinda mi" uc ayri soru. Durumu
     * musaitlik satirlarindan cikarmaya calismak (satir varsa toplandi
     * demektir gibi) her yeni kurala yeni bir tahmin ekler; hafta
     * kendi durumunu soylesin.
     */
    public function up(): void
    {
        Schema::create('work_weeks', function (Blueprint $table) {
            $table->id();

            // Haftanin pazartesisi. Hafta kimligi bu tarih.
            $table->date('starts_on')->unique();

            // collecting -> draft -> published
            $table->string('status', 20)->default('collecting');

            $table->timestamp('generated_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_weeks');
    }
};
