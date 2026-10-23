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

];
