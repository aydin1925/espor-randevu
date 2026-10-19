<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Merkez 24 saat acik oldugu icin randevu gece yarisini gecebilir:
            // 2026-10-20 23:00 -> 2026-10-21 02:00 gibi. Bitis saati DISLAYICI,
            // yani ornekteki randevu 23, 00 ve 01 saatlerini kaplar (3 saat).
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->string('device_type', 20);                 // pc | console
            $table->unsignedTinyInteger('device_count')->default(1);
            $table->unsignedTinyInteger('person_count')->default(1); // talep sahibi dahil

            // pending | approved | rejected | cancelled | completed | no_show
            $table->string('status', 20)->default('pending');

            $table->string('student_note', 500)->nullable();
            $table->string('reject_reason', 500)->nullable();

            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();

            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();

            // bekleyen istek bu ana kadar karara baglanmazsa otomatik duser
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->index(['starts_at', 'status']);
            $table->index(['user_id', 'starts_at']);
            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
