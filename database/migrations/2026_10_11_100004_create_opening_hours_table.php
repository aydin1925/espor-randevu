<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opening_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday')->unique(); // 0 = Pazar ... 6 = Cumartesi
            $table->unsignedTinyInteger('opens_hour')->nullable();  // 9  -> 09:00
            $table->unsignedTinyInteger('closes_hour')->nullable(); // 23 -> 23:00 (dislayici)
            $table->boolean('is_closed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opening_hours');
    }
};
