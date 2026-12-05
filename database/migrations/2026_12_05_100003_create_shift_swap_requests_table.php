<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
     * Takas ve devir AYNI tablo.
     *
     * target_assignment_id dolu ise takas (iki saat yer degistirir),
     * bos ise devir (saat karsi tarafa gecer). Ikisini iki ayri tablo
     * yapmak ayni durum makinesini iki kez yazmak olurdu; fark tek
     * kolonda.
     */
    public function up(): void
    {
        Schema::create('shift_swap_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_week_id')->constrained()->cascadeOnDelete();

            // Teklifi acanin verdigi saat.
            $table->foreignId('assignment_id')->constrained('shift_assignments')->cascadeOnDelete();

            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('target_user_id')->constrained('users')->cascadeOnDelete();

            // Dolu ise takas: karsi tarafin verecegi saat.
            $table->foreignId('target_assignment_id')->nullable()
                ->constrained('shift_assignments')->cascadeOnDelete();

            // pending -> accepted | declined | cancelled
            $table->string('status', 12)->default('pending');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['target_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_swap_requests');
    }
};
