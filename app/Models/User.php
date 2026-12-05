<?php

namespace App\Models;

use App\Enums\Ability;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string|null $password
 * @property UserRole $role
 * @property string|null $student_no
 * @property string|null $department
 * @property string|null $phone
 * @property string|null $google_id
 * @property string|null $avatar_url
 * @property bool $is_active
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $last_login_at
 * @property string|null $last_login_ip
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'email', 'password', 'role', 'student_no', 'faculty', 'department',
    'phone', 'google_id', 'avatar_url', 'is_active',
])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * Yeni olusturulan modelde de gecerli olan varsayilanlar.
     * Bunlar olmadan veritabani varsayilani yalnizca kayittan SONRA,
     * model yeniden okundugunda gecerli olur; araya giren yetki
     * kontrolleri bos deger gorur.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'student',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /** Ogrencinin olusturdugu randevu talepleri. */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    /** Yonetim paneline girebilen roller (superadmin + admin + moderator). */
    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    /**
     * Tek yetki kapisi. Politikalar, Livewire bilesenleri ve Gate
     * tanimlari hep buradan geciyor.
     *
     * is_active kontrolu bilerek BURADA: askiya alinmis bir personelin
     * yalnizca panele girisini kapatmak yetmez, arka kapidan gelen bir
     * Livewire cagrisi da yetkisiz kalmali. Tek kapi oldugu icin bu
     * kural her yere kendiliginden uygulaniyor.
     */
    public function hasAbility(Ability $ability): bool
    {
        return $this->is_active && $this->role->can($ability);
    }

    /**
     * Randevu alabilmek icin doldurulmasi gereken alanlar.
     *
     * Bu listenin TEK kaynagi burasi: middleware de, profil formu da,
     * testler de buraya bakar. Ikinci bir kopya olsaydi, biri degisip
     * digeri degismediginde kapi sessizce acik kalirdi.
     *
     * Personel muaf: yoneticiler zaten taninan kisiler, onlardan ogrenci
     * numarasi istemek anlamsiz olur.
     */
    public function hasCompleteProfile(): bool
    {
        if ($this->isStaff()) {
            return true;
        }

        return filled($this->name)
            && filled($this->student_no)
            && filled($this->faculty)
            && filled($this->department)
            && filled($this->phone);
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}
