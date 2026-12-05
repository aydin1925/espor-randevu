<?php

namespace App\Enums;

/**
 * Sistemdeki tum yetkiler.
 *
 * Bu enum "neler yapilabilir" sorusunun tek cevabi; hangi rolun hangisini
 * yapabildigi UserRole::abilities() icinde duruyor. Ikisi bilerek ayri:
 * burasi sozluk, orasi tablo.
 *
 * Yeni bir yetki eklerken yalnizca iki yere dokunulur - buraya bir case,
 * UserRole::abilities() icine bir satir. Veritabanina migration yazmak
 * gerekmez, dolayisiyla "kodda var ama canlida satiri yok" durumu da
 * olusmaz.
 */
enum Ability: string
{
    // ---- Moderator seviyesi: merkezin gunluk isleyisi ----

    /** Bekleyen randevu talebini onaylamak veya reddetmek. */
    case DecideReservation = 'reservation.decide';

    /** Onaylanmis bir randevuyu merkez adina iptal etmek. */
    case CancelReservation = 'reservation.cancel';

    /** Haftalik calisma saatleri ve tek seferlik kapanislar. */
    case ManageCalendar = 'calendar.manage';

    /**
     * Kendi bos saatlerini bildirmek ve kendi nobetini takas etmek.
     *
     * Yetkiden cok gorev: butun personel rollerinde var. Yine de
     * sozluge yazildi - ekranin kapisi "personel mi" diye sorsaydi,
     * ileride personel sayilan ama nobet tutmayan bir rol eklendiginde
     * sessizce yanlis cevap verirdi.
     */
    case DeclareAvailability = 'availability.declare';

    /** Haftalik nobet cizelgesini uretmek ve yayinlamak. */
    case PublishSchedule = 'schedule.publish';

    /** Merkezi randevuya tumden acmak/kapatmak. */
    case ToggleCenter = 'center.toggle';

    /** Duyuru (gonderi) yayinlamak, duzenlemek, kaldirmak. */
    case PublishAnnouncement = 'announcement.publish';

    /** Ogrenci geri bildirimlerini onaylamak veya gizlemek. */
    case ModerateFeedback = 'feedback.moderate';

    /** Cihazi arizali/bakimda/aktif olarak isaretlemek. */
    case UpdateDeviceStatus = 'device.status';

    /** Degistirilemez islem kaydini okumak. */
    case ViewActivityLog = 'log.view';

    // ---- Admin seviyesi: merkezin envanteri ve ekibi ----

    /** Galeri fotografi yuklemek, siralamak, kaldirmak. */
    case ManageGallery = 'gallery.manage';

    /** Envantere yeni cihaz eklemek. */
    case CreateDevice = 'device.create';

    /** Bir hesabi askiya almak veya geri acmak. */
    case SuspendAccount = 'account.suspend';

    /** Moderator atamak veya moderatorlugu kaldirmak. */
    case ManageModerators = 'user.manage.moderator';

    // ---- Super admin seviyesi: geri donusu olmayanlar ----

    /** Yonetici atamak veya yoneticiligi kaldirmak. */
    case ManageAdmins = 'user.manage.admin';

    /** Kota, saat kurallari, iletisim bilgileri, footer. */
    case ManageSettings = 'settings.manage';

    /** Cihazi envanterden tumden silmek. */
    case DeleteDevice = 'device.delete';

    /** Veritabani yedegi almak ve indirmek. */
    case ManageBackups = 'backup.manage';

    /** Kullanici yonetimi ekraninda ve kayitlarda gorunen ad. */
    public function label(): string
    {
        return match ($this) {
            self::DecideReservation => 'Randevu onaylama / reddetme',
            self::CancelReservation => 'Randevu iptal etme',
            self::ManageCalendar => 'Çalışma saatleri ve kapanışlar',
            self::DeclareAvailability => 'Boş saat bildirme ve nöbet takası',
            self::PublishSchedule => 'Haftalık çizelgeyi yayınlama',
            self::ToggleCenter => 'Merkezi randevuya açma / kapatma',
            self::PublishAnnouncement => 'Gönderi yayınlama',
            self::ModerateFeedback => 'Geri bildirim denetimi',
            self::UpdateDeviceStatus => 'Cihaz durumu değiştirme',
            self::ViewActivityLog => 'İşlem kaydını görme',
            self::ManageGallery => 'Galeri yönetimi',
            self::CreateDevice => 'Yeni cihaz ekleme',
            self::SuspendAccount => 'Hesap askıya alma',
            self::ManageModerators => 'Moderatör atama',
            self::ManageAdmins => 'Yönetici atama',
            self::ManageSettings => 'Sistem ayarları',
            self::DeleteDevice => 'Cihaz silme',
            self::ManageBackups => 'Yedek yönetimi',
        };
    }
}
