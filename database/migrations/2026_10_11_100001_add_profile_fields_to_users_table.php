<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 2FA kolonlari (two_factor_secret, two_factor_recovery_codes,
     * two_factor_confirmed_at) starter kit'in kendi migration'inda eklendigi
     * icin burada tekrar edilmez.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // superadmin | admin | student  (uygulama tarafinda enum ile dogrulanir)
            $table->string('role', 20)->default('student')->after('email');
            $table->string('student_no', 20)->nullable()->after('role');
            $table->string('department', 120)->nullable()->after('student_no');
            $table->string('phone', 20)->nullable()->after('department');
            $table->string('google_id', 64)->nullable()->unique()->after('phone');
            $table->string('avatar_url')->nullable()->after('google_id');
            $table->boolean('is_active')->default(true)->after('avatar_url');

            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();

            $table->softDeletes();

            $table->index(['role', 'is_active']);
            $table->index('student_no');
        });

        // Google ile gelen kullanicinin sifresi olmaz
        Schema::table('users', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_active']);
            $table->dropIndex(['student_no']);
            $table->dropColumn([
                'role', 'student_no', 'department', 'phone', 'google_id',
                'avatar_url', 'is_active', 'last_login_at', 'last_login_ip', 'deleted_at',
            ]);
        });
    }
};
