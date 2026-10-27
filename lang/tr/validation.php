<?php

/*
|--------------------------------------------------------------------------
| Dogrulama mesajlari
|--------------------------------------------------------------------------
|
| Laravel'in varsayilan Ingilizce mesajlarinin yerine geciyor. Butun
| kurallar degil, projede fiilen kullanilanlar cevrildi; eksik bir kural
| devreye girerse Laravel Ingilizce mesaji gosterir, bu da sessiz bir
| hata degil - ekranda hemen fark edilir ve o zaman eklenir.
|
| ":attribute" alan adiyla degistirilir. Alan adlarinin Turkce karsiliklari
| en altta 'attributes' dizisinde.
|
*/

return [

    'accepted' => ':attribute onaylanmalıdır.',
    'active_url' => ':attribute geçerli bir adres değil.',
    'after' => ':attribute, :date tarihinden sonra olmalıdır.',
    'after_or_equal' => ':attribute, :date tarihinden sonra ya da aynı olmalıdır.',
    'alpha' => ':attribute yalnızca harf içerebilir.',
    'alpha_dash' => ':attribute yalnızca harf, rakam, tire ve alt çizgi içerebilir.',
    'alpha_num' => ':attribute yalnızca harf ve rakam içerebilir.',
    'array' => ':attribute bir liste olmalıdır.',
    'before' => ':attribute, :date tarihinden önce olmalıdır.',
    'before_or_equal' => ':attribute, :date tarihinden önce ya da aynı olmalıdır.',
    'boolean' => ':attribute evet ya da hayır olmalıdır.',
    'confirmed' => ':attribute tekrarı eşleşmiyor.',
    'current_password' => 'Girdiğin şifre yanlış.',
    'date' => ':attribute geçerli bir tarih değil.',
    'date_format' => ':attribute :format biçiminde olmalıdır.',
    'different' => ':attribute ile :other farklı olmalıdır.',
    'digits' => ':attribute :digits haneli olmalıdır.',
    'digits_between' => ':attribute :min ile :max hane arasında olmalıdır.',
    'email' => ':attribute geçerli bir e-posta adresi olmalıdır.',
    'exists' => 'Seçilen :attribute geçersiz.',
    'file' => ':attribute bir dosya olmalıdır.',
    'filled' => ':attribute boş bırakılamaz.',
    'gt' => [
        'numeric' => ':attribute, :value değerinden büyük olmalıdır.',
        'string' => ':attribute, :value karakterden uzun olmalıdır.',
    ],
    'gte' => [
        'numeric' => ':attribute, :value değerinden küçük olmamalıdır.',
    ],
    'image' => ':attribute bir görsel olmalıdır.',
    'in' => 'Seçilen :attribute geçersiz.',
    'integer' => ':attribute bir tam sayı olmalıdır.',
    'lowercase' => ':attribute küçük harflerden oluşmalıdır.',
    'lt' => [
        'numeric' => ':attribute, :value değerinden küçük olmalıdır.',
    ],
    'lte' => [
        'numeric' => ':attribute, :value değerinden büyük olmamalıdır.',
    ],
    'max' => [
        'array' => ':attribute en fazla :max öge içerebilir.',
        'file' => ':attribute en fazla :max kilobayt olabilir.',
        'numeric' => ':attribute en fazla :max olabilir.',
        'string' => ':attribute en fazla :max karakter olabilir.',
    ],
    'mimes' => ':attribute şu türlerden biri olmalıdır: :values.',
    'mimetypes' => ':attribute şu türlerden biri olmalıdır: :values.',
    'min' => [
        'array' => ':attribute en az :min öge içermelidir.',
        'file' => ':attribute en az :min kilobayt olmalıdır.',
        'numeric' => ':attribute en az :min olmalıdır.',
        'string' => ':attribute en az :min karakter olmalıdır.',
    ],
    'not_in' => 'Seçilen :attribute geçersiz.',
    'numeric' => ':attribute bir sayı olmalıdır.',
    'password' => [
        'letters' => ':attribute en az bir harf içermelidir.',
        'mixed' => ':attribute en az bir büyük ve bir küçük harf içermelidir.',
        'numbers' => ':attribute en az bir rakam içermelidir.',
        'symbols' => ':attribute en az bir sembol içermelidir.',
        'uncompromised' => 'Bu şifre bilinen veri sızıntılarında geçiyor. Lütfen başka bir şifre seç.',
    ],
    'present' => ':attribute gönderilmelidir.',
    'prohibited' => ':attribute gönderilemez.',
    'regex' => ':attribute biçimi geçersiz.',
    'required' => ':attribute zorunludur.',
    'required_if' => ':other :value olduğunda :attribute zorunludur.',
    'required_with' => ':values varken :attribute zorunludur.',
    'same' => ':attribute ile :other eşleşmelidir.',
    'size' => [
        'array' => ':attribute :size öge içermelidir.',
        'file' => ':attribute :size kilobayt olmalıdır.',
        'numeric' => ':attribute :size olmalıdır.',
        'string' => ':attribute :size karakter olmalıdır.',
    ],
    'string' => ':attribute metin olmalıdır.',
    'unique' => 'Bu :attribute zaten kullanılıyor.',
    'uppercase' => ':attribute büyük harflerden oluşmalıdır.',
    'url' => ':attribute geçerli bir adres olmalıdır.',

    'custom' => [],

    /*
     * Alan adlarinin ekranda gorunen karsiliklari.
     * Bu dizi olmadan "The student_no field is required" gibi mesajlar
     * cikardi; burada bir kez tanimlaninca her yerde dogru gorunur.
     */
    'attributes' => [
        'name' => 'ad soyad',
        'email' => 'e-posta adresi',
        'password' => 'şifre',
        'password_confirmation' => 'şifre tekrarı',
        'current_password' => 'mevcut şifre',
        'kvkk' => 'aydınlatma metni onayı',
        'student_no' => 'öğrenci numarası',
        'studentNo' => 'öğrenci numarası',
        'faculty' => 'fakülte',
        'department' => 'bölüm',
        'phone' => 'telefon',
        'rating' => 'puan',
        'comment' => 'yorum',
        'reason' => 'gerekçe',
        'rejectReason' => 'ret gerekçesi',
        'blockReason' => 'sebep',
        'blockStartsOn' => 'başlangıç tarihi',
        'blockEndsOn' => 'bitiş tarihi',
        'studentNote' => 'not',
        'status' => 'durum',
        'statusNote' => 'açıklama',
        'people.*.first_name' => 'ad',
        'people.*.last_name' => 'soyad',
        'people.*.department' => 'bölüm',
        'people.*.student_no' => 'öğrenci numarası',
        'people.*.phone' => 'telefon',
    ],

];
