<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();          // PC-01, PS-01
            $table->string('name', 60)->nullable();        // gorunen ad
            $table->string('type', 20);                    // pc | console
            $table->unsignedTinyInteger('capacity')->default(1); // ayni anda kac kisi
            $table->string('status', 20)->default('active');     // active | maintenance | inactive
            $table->string('status_note', 255)->nullable();      // "anakart arizasi" gibi
            $table->smallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
