<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * reject_reason "yonetici talebi reddetti" demek.
     * Iptal farkli bir kavram: onaylanmis bir randevu sonradan
     * (ornegin merkez o gun kapatildigi icin) geri alinir.
     * Ikisini ayni kolonda tutmak gecmisi okunamaz hale getirirdi.
     */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('cancel_reason', 500)->nullable()->after('reject_reason');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn('cancel_reason');
        });
    }
};
