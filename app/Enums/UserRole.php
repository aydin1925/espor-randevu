<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'superadmin';
    case Admin = 'admin';
    case Moderator = 'moderator';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Süper Yönetici',
            self::Admin => 'Yönetici',
            self::Moderator => 'Moderatör',
            self::Student => 'Öğrenci',
        };
    }

    /**
     * Panele girebilen roller.
     *
     * Bilerek "Student degil" degil, acikca sayilmis: ileride panele
     * girmemesi gereken yeni bir rol eklenirse (ornegin bir misafir
     * gorunumu), olumsuz yazim onu sessizce personel yapardi.
     */
    public function isStaff(): bool
    {
        return match ($this) {
            self::SuperAdmin, self::Admin, self::Moderator => true,
            self::Student => false,
        };
    }

    /**
     * Bu rolun yapabildigi her sey. YETKI TABLOSU BURADA, baska hicbir
     * yerde kopyasi yok.
     *
     * Admin ve SuperAdmin kendilerinden alt rolu yayarak tanimlaniyor:
     * "yonetici = moderator + fazlasi" kurali boylece kodun kendisinde
     * zorunlu hale geliyor. Elle tekrar yazilsaydi bir yetkiyi
     * moderatore eklemek yoneticide unutulabilir, yonetici kendi
     * astindan daha az sey yapabilir hale gelirdi.
     *
     * @return list<Ability>
     */
    public function abilities(): array
    {
        return match ($this) {
            self::Student => [],

            self::Moderator => [
                Ability::DecideReservation,
                Ability::CancelReservation,
                Ability::ManageCalendar,
                Ability::DeclareAvailability,
                Ability::ToggleCenter,
                Ability::PublishAnnouncement,
                Ability::ModerateFeedback,
                Ability::UpdateDeviceStatus,
                Ability::ViewActivityLog,
            ],

            self::Admin => [
                ...self::Moderator->abilities(),

                /*
                 * Cizelgeyi yayinlamak moderatorde DEGIL.
                 *
                 * Yayinlamak butun ekibin haftasini baglıyor ve
                 * randevu saatlerini daraltiyor: sorumlusu olmayan
                 * saat randevuya kapaniyor. Kendi bos saatini bildirmek
                 * (DeclareAvailability) kisinin kendi isi, yayinlamak
                 * merkezin isi.
                 */
                Ability::PublishSchedule,

                Ability::ManageGallery,
                Ability::CreateDevice,
                Ability::SuspendAccount,
                Ability::ManageModerators,
            ],

            // Super admin her zaman her seyi yapar. Tek tek sayilmasi
            // yeni bir yetkinin ona eklenmesinin unutulmasi demek olurdu.
            self::SuperAdmin => Ability::cases(),
        };
    }

    public function can(Ability $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }

    /**
     * Bu rolun BASKA bir kullaniciya atayabilecegi roller.
     *
     * Yetkilerden turetiliyor, ikinci bir tablo degil. Super admin
     * listesinde SuperAdmin bilerek YOK: ikinci bir super admin
     * olusturmak .env uzerinden yapilan bilincli bir kurulum adimi,
     * panelden tek tikla verilecek bir sey degil.
     *
     * @return list<self>
     */
    public function assignableRoles(): array
    {
        if ($this->can(Ability::ManageAdmins)) {
            return [self::Student, self::Moderator, self::Admin];
        }

        if ($this->can(Ability::ManageModerators)) {
            return [self::Student, self::Moderator];
        }

        return [];
    }
}
