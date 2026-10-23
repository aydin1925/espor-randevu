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

];
