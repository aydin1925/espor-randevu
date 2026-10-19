<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aydinlatma metni degistiginde eski onay gecersiz olmasin diye
     * onay versiyonlu saklanir: kim, hangi metni, ne zaman, nereden onayladi.
     */
    public function up(): void
    {
        Schema::create('kvkk_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('version', 20);
            $table->timestamp('consented_at');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->index(['user_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kvkk_consents');
    }
};
