<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Izinli e-posta alan adlari
    |--------------------------------------------------------------------------
    |
    | Sisteme yalnizca bu alan adlarina sahip e-postalarla kayit olunabilir.
    | Birden fazlasi virgulle ayrilir: "harran.edu.tr,ogr.harran.edu.tr"
    |
    | Bu kisit hem kimlik dogrulama islevi gorur (universite mensubu olmayan
    | kayit olamaz) hem de dogrulama mailinin kurumsal kutuya gitmesini saglar.
    |
    */

    'allowed_email_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('ALLOWED_EMAIL_DOMAINS', 'harran.edu.tr')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | KVKK aydinlatma metni surumu
    |--------------------------------------------------------------------------
    |
    | Metin her degistiginde bu surum artirilir. Kullanicinin onayi surumle
    | birlikte saklandigi icin, eski surume verilmis onay yeni metin icin
    | gecerli sayilmaz.
    |
    */

    'kvkk_version' => env('KVKK_VERSION', '1.0'),

    /*
    |--------------------------------------------------------------------------
    | Kullanim kurallari surumu
    |--------------------------------------------------------------------------
    |
    | Randevu ekranindaki "cihazlarin ve alanin temizliginden sorumluyum"
    | onayinin surumu. Metin degisirse bu artirilir; hangi randevuda hangi
    | surumun onaylandigi reservations.rules_version'da saklanir.
    |
    | Metnin kendisi: resources/views/partials/house-rules.blade.php
    |
    */

    'rules_version' => env('RULES_VERSION', '1.0'),

    /*
    |--------------------------------------------------------------------------
    | Panelde bosta kalma zaman asimi (dakika)
    |--------------------------------------------------------------------------
    |
    | Yonetim panelinde bu sure boyunca islem yapilmazsa oturum kapanir.
    | Ogrenci tarafi etkilenmez: panelde butun ogrencilerin kisisel verileri
    | var, ortak kullanilan bir bilgisayarda acik kalmis bir yonetici ekrani
    | ciddi bir risk. 0 yazilirsa kontrol devre disi kalir.
    |
    */

    'admin_idle_timeout_minutes' => (int) env('ADMIN_IDLE_TIMEOUT_MINUTES', 30),

    /*
    |--------------------------------------------------------------------------
    | Yedekleme
    |--------------------------------------------------------------------------
    |
    | disk: yedeklerin yazilacagi Laravel diski. Varsayilan 'local' yani
    |       storage/app - web'e KAPALI. Yedek dosyasi ogrenci adlari,
    |       telefonlar ve randevu gecmisi icerir; halka acik bir klasore
    |       asla yazilmamali.
    |
    |       Hedef disi bir yere (Google Drive, S3, ikinci hosting) gecmek
    |       icin burada disk adini degistirmek yeterli - kodun hicbir yeri
    |       degismez. Sunucunun kendisi bozulursa yerel yedek de gider,
    |       o yuzden canliya ciktiktan sonra dis bir hedef secilmeli.
    |
    | keep: kac yedek saklanacak. Rotasyon olmazsa disk yillar icinde
    |       dolar ve yedekleme SESSIZCE durur.
    |
    */

    'backup' => [
        'disk' => env('BACKUP_DISK', 'local'),
        'keep' => (int) env('BACKUP_KEEP', 14),
    ],

    /*
    |--------------------------------------------------------------------------
    | Telegram bildirimi
    |--------------------------------------------------------------------------
    |
    | Yeni randevu talebi geldiginde yoneticilere haber verilir. Token veya
    | sohbet kimligi bos birakilirsa bildirim sessizce atlanir; sistem
    | Telegram'siz da calisir.
    |
    | Token @BotFather'dan alinir. Sohbet kimligi icin bota bir mesaj atip
    | https://api.telegram.org/bot<TOKEN>/getUpdates adresine bakilir.
    |
    */

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Fakulte / yuksekokul listesi
    |--------------------------------------------------------------------------
    |
    | Kaynak: harran.edu.tr, 23.10.2026.
    |
    | Veritabaninda degil config'de: yilda bir degisen, kullanicinin
    | duzenlemedigi bir veri. Veritabanina koymak bir yonetim ekrani yazmayi
    | gerektirirdi; burada yeni bir fakulte tek satirla eklenir.
    |
    | Serbest metin yerine liste: "Bilgisayar Muh.", "bilgisayar muhendisligi",
    | "Bilg. Müh." gibi varyasyonlar raporu kullanilamaz hale getirir.
    |
    */

    'faculties' => [

        'Fakülteler' => [
            'Diş Hekimliği Fakültesi',
            'Eczacılık Fakültesi',
            'Eğitim Fakültesi',
            'Fen Edebiyat Fakültesi',
            'Güzel Sanatlar Fakültesi',
            'İktisadi ve İdari Bilimler Fakültesi',
            'İlahiyat Fakültesi',
            'Mühendislik Fakültesi',
            'Sağlık Bilimleri Fakültesi',
            'Siverek Uygulamalı Bilimler Fakültesi',
            'Tıp Fakültesi',
            'Turizm Fakültesi',
            'Veteriner Fakültesi',
            'Ziraat Fakültesi',
        ],

        'Yüksekokullar' => [
            'Devlet Konservatuvarı',
            'Mehmet Arabacı Beden Eğitimi ve Spor Yüksekokulu',
            'Viranşehir Sağlık Yüksekokulu',
            'Yabancı Diller Yüksekokulu',
        ],

        'Meslek Yüksekokulları' => [
            'Akçakale Meslek Yüksekokulu',
            'Birecik Meslek Yüksekokulu',
            'Bozova Meslek Yüksekokulu',
            'Ceylanpınar Tarım Meslek Yüksekokulu',
            'Halfeti Meslek Yüksekokulu',
            'Harran Meslek Yüksekokulu',
            'Hilvan Meslek Yüksekokulu',
            'Organize Sanayi Bölgesi Meslek Yüksekokulu',
            'Sağlık Hizmetleri Meslek Yüksekokulu',
            'Siverek Meslek Yüksekokulu',
            'Suruç Meslek Yüksekokulu',
            'Şanlıurfa Sosyal Bilimler Meslek Yüksekokulu',
            'Şanlıurfa Teknik Bilimler Meslek Yüksekokulu',
            'Viranşehir Meslek Yüksekokulu',
        ],

    ],

];
