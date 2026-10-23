<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Rapordaki "hangi fakulteden kac kisi" sorusu bolumden anlamli
            $table->string('faculty', 150)->nullable()->after('student_no');

            /*
             * Bugun hep bos kalacak. Universite ileride ogrenci numarasini
             * sorgulayabilecegimiz bir uc nokta verirse burasi dolacak ve
             * "dogrulanmis ogrenci" ayrimi kodun hicbir yerini degistirmeden
             * yapilabilecek. Simdi eklemek bedava, sonra eklemek canlida
             * migration demek.
             */
            $table->timestamp('student_no_verified_at')->nullable()->after('faculty');

            $table->index('faculty');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['faculty']);
            $table->dropColumn(['faculty', 'student_no_verified_at']);
        });
    }
};
