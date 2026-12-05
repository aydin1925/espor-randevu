# HRÜ Espor Merkezi — Randevu Sistemi

Üniversite espor merkezindeki 10 bilgisayar ve 1 PlayStation için öğrenci randevu
sistemi. Öğrenciler saat seçip talep gönderir, yöneticiler onaylar veya reddeder.

| | |
|---|---|
**Teknoloji** | Laravel 13.11 · PHP 8.3.35 · MySQL (MariaDB 10.4) · Livewire · Tailwind |
**Mimari** | MVC + Service katmanı + Policy |
**Yerel konum** | `C:\Calismalar\Laravel\espormerkezi` |
**Yerel adres** | `espormerkezi.test` (Laravel Herd) |
**Veritabanı** | `espormerkezi_db` |
**Hedef sunucu** | Hostinger Premium — PHP 8.3.35 |

---

## Yapılan işler

### 1 — 11.10.2026 · Teknoloji ve kapsam kararı

- PHP / Laravel / Node.js karşılaştırıldı, **Laravel** seçildi.
  Gerekçe: Google ile giriş, mail doğrulama, rol yönetimi, zamanlanmış görevler ve
  güvenlik korumaları hazır geliyor; elle yazılsa hem uzun sürer hem açık doğurur.
- Mimari olarak MVC + Service katmanı benimsendi.
- Kapsam üç dalgaya bölündü (aşağıda "Kapsam" bölümü).
- Varsayılan ayar değerleri belirlendi.

### 2 — 11.10.2026 · İlk kurulum ve veritabanı şeması

- Laravel 13 kuruldu, 13 migration dosyası yazıldı.
- `UNIQUE(device_id, date, hour)` kısıtıyla çift rezervasyon koruması tasarlandı ve
  ham SQL ile doğrulandı: aynı cihaza aynı saat ikinci kez yazılamıyor.
- Not: bu kurulum sonradan terk edildi (bkz. adım 4).

### 3 — 19.10.2026 · Ortam sorunları çözüldü

- Laravel Herd kuruldu, PHP 8.3 canlı sunucuyla eşitlendi.
- XAMPP Apache ile Herd'ün 80 portu çakışması çözüldü.
- phpMyAdmin yerine HeidiSQL'e geçildi (web sunucusuna bağımlı olmayan arayüz).
- `espormerkezi_db` veritabanı oluşturuldu.

### 4 — 19.10.2026 · Livewire starter kit üzerine taşındı

- Proje, hazır auth ekranlarıyla gelen **Livewire starter kit** ile yeniden kuruldu.
- Hazır gelenler: kayıt, giriş, şifre sıfırlama, mail doğrulama, profil, **2FA**, passkey.
- 13 migration taşındı; 2FA kolonları starter kit'te olduğu için kendi
  migration'ımızdan çıkarıldı.
- 22 tablo oluşturuldu.

### 5 — 19.10.2026 · Modeller, enum'lar ve başlangıç verisi

- Enum'lar: `UserRole`, `DeviceType`, `DeviceStatus`, `ReservationStatus`.
- Modeller: `Device`, `Reservation`, `ReservationSlot`, `ReservationPerson`,
  `OpeningHour`, `CalendarBlock`, `Setting`, `ActivityLog`.
- `User` modeli rol, öğrenci bilgileri ve yumuşak silme ile genişletildi.
- `ActivityLog` append-only yapıldı: yazıldıktan sonra güncellenemiyor, silinemiyor.
  Test edildi, ikisi de reddediliyor.
- Seeder'lar: 10 PC + 1 PS (kapasite 4), 7 gün 24 saat açık, 5 ayar, superadmin hesabı.

### 6 — 19.10.2026 · Varsayılan ayarlar belirlendi

| Ayar | Değer |
|---|---|
Günlük kota | 24 saat |
En kısa randevu | 1 saat |
En uzun randevu | 6 saat |
İptal süresi | 2 saat |
Bekleyen talep ömrü | 12 saat |

### 7 — 21.10.2026 · Yetki altyapısı ve cihaz yönetimi ekranı

- `EnsureUserIsStaff` middleware: panel rotalarını öğrencilere ve askıya alınmış
  hesaplara kapatıyor.
- `DevicePolicy`, `ReservationPolicy`: yetki kuralları tek yerde.
- `ActivityLogger` servisi: hareketler tek noktadan loglanıyor.
- `/panel/cihazlar` ekranı: cihaz listesi, aktif/bakımda/pasif değiştirme,
  değişiklik loglanıyor.
- **Testin yakaladığı hata:** `User::create()` ile oluşturulan kullanıcıda
  `is_active` bellekte boş kalıyordu; middleware bunu "aktif değil" okuyup yeni
  kaydolan herkesi 403'e düşürürdü. Modele varsayılan nitelikler eklendi.
- Hesap silme testi yumuşak silmeye göre güncellendi (KVKK).

### 8 — 22.10.2026 · Randevu çekirdeği

- `AvailabilityService`: çalışma saatleri, kapanışlar, bakımdaki cihazlar ve doluluk
  defterini birleştirip "bu cihaz bu saatte alınabilir mi" sorusunu cevaplıyor.
  Gece yarısını geçen randevuları iki tarihe doğru dağıtıyor.
- `ReservationService`: süre / kota / kapasite kuralları, cihaz ataması, slot yazımı.
  Eşzamanlı talepte veritabanı kısıtını yakalayıp anlamlı mesaja çeviriyor.
- `ReservationException`: iş kuralı ihlalleri için kullanıcıya gösterilebilir mesajlar.
- 19 test yazıldı. **Toplam paket: 59/59 geçiyor.**
- **Testlerin yakaladığı iki hata:**
  1. Tarih sorgusu sürücüye bağımlıydı — MySQL'de çalışırken SQLite'ta dolu
     cihazları boş gösteriyordu. `whereDate` ile düzeltildi.
  2. `ActivityLogger` yalnızca oturumdaki kullanıcıyı yazıyordu; servis HTTP
     isteği dışından (cron, konsol) çağrıldığında log sahipsiz kalıyordu.

### 9 — 22.10.2026 · Onay, ret ve iptal

- `ReservationService::approve` — slotlara dokunmaz, `expires_at` temizlenir.
- `ReservationService::reject` — gerekçe zorunlu, **slot satırları silinir**,
  gerekçe loga yazılır.
- `ReservationService::cancel` — personel her zaman, öğrenci kendi randevusunu
  ve iptal süresi dolmadan; slot satırları silinir.
- Yetki kontrolü arayüzün yanında serviste de yapılıyor, çünkü bu metotlar
  ileride API, konsol komutu veya bot üzerinden de çağrılabilir.
- 12 test. **Toplam paket: 71/71 geçiyor.**
  En kritik test: reddedilen randevunun saatleri gerçekten yeniden
  randevulanabiliyor mu — 10 cihaz doldurulup biri reddediliyor, yeni talep geçiyor.

### 10 — 22.10.2026 · Öğrenci randevu ekranı

Tasarım birkaç turda sadeleşti: cihaz × saat matrisi yerine **saat kutuları**.
Öğrenci cihazı seçmediği için hangi PC'nin dolu olduğu bilgisi ona gereksiz.

- Akış: cihaz türü → kişi sayısı → saat kutuları → başlangıç/bitiş → grup bilgileri.
- Kutu etiketi `18–19`, altında `dolu/toplam`. Yetersiz veya dolu saatler tıklanamaz.
- Kişi sayısı saatlerden **önce** soruluyor; böylece 4 kişilik gruba yetmeyen
  saat baştan kapalı görünüyor (geçersiz seçeneği hiç sunmama ilkesi).
- Gece yarısını geçen randevular için ertesi günün ilk saatleri de şeride ekleniyor.
- Çakışma olursa hata gösteriliyor ama **form verisi korunuyor**.
- `AvailabilityService`: `hourlyAvailability()` ve `requiredDeviceCount()` eklendi.
- 14 test. **Toplam paket: 85/85 geçiyor.**

### 11 — 22.10.2026 · Yönetici onay ekranı

- `/panel/randevular`: bekleyen talepler, filtre (bekleyenler / tümü), sayfalama.
- Her kart: öğrenci, saat aralığı, süre, atanan cihaz kodları, grup üyeleri, not.
- Onayla / gerekçeli reddet. Gerekçe boşsa pencere kapanmıyor, yazılan metin durmaya devam ediyor.
- İlişkili kayıtlar tek sorguda çekiliyor (`with(...)`) — liste 15 satır olduğunda
  her satır için ayrı sorgu açılmasın diye.
- **Testin yakaladığı tasarım hatası:** `ReservationPolicy::decide` hem yetkiyi
  hem talebin durumunu kontrol ediyordu. Bayat sayfadan onaylamaya çalışan ikinci
  yönetici "yetkin yok" (403) alıyordu; doğru mesaj "zaten karara bağlanmış".
  Yetki *kim olduğun*, durum *neyin olduğu* sorusudur — ayrıldı.
- 8 test. **Toplam paket: 93/93 geçiyor.**

### 12 — 23.10.2026 · Randevularım ekranı ve iptal

- `/randevularim`: öğrencinin kendi talepleri, filtre (yaklaşan / geçmiş / tümü).
- Durum rozeti, atanan cihazlar, ret gerekçesi, bekleyen talebin düşme zamanı.
- İptal butonu yalnızca gerçekten iptal edilebilen randevularda görünüyor;
  kural `ReservationService::canCancel()` içinde, ekran kendi kopyasını tutmuyor.
- Sahiplik kontrolü **iki katmanda**: sorguda (`where user_id`) ve serviste (Gate).
- `ReservationPolicy::cancel` de yetki/durum ayrımına göre sadeleştirildi;
  süresi geçmiş iptal artık 403 yerine "2 saatten az kaldı" mesajı veriyor.
- 8 test, biri doğrudan IDOR denemesi: başkasının randevu id'si gönderildiğinde
  kayıt bulunamıyor ve el değmemiş kalıyor.
- **Toplam paket: 101/101 geçiyor.**

### 13 — 23.10.2026 · Üniversite e-postası kısıtı ve KVKK onayı

- `config/espor.php`: izinli alan adları ve KVKK metin sürümü `.env`'den okunuyor.
- `UniversityEmail` kuralı: sadece `@harran.edu.tr`. Kural hem kayıtta hem profil
  güncellemesinde geçerli — öğrenci sonradan kişisel adrese geçemiyor.
  Tek istisna `.env`'deki superadmin adresi.
- Kayıt formuna öğrenci numarası, bölüm ve telefon eklendi (rapordaki bölüm
  dağılımı ve arıza durumunda iletişim için).
- KVKK açık rıza kutusu zorunlu; onay **sürümüyle birlikte** `kvkk_consents`
  tablosuna IP ve tarayıcı bilgisiyle yazılıyor. Metin değişince sürüm artırılacak
  ve eski onay geçersiz sayılacak.
- `/kvkk` sayfası açıldı — **metin taslak**, nihai hâli üniversitenin KVKK
  biriminden gelecek. Sayfa sistemin fiilen hangi veriyi neden işlediğini listeliyor;
  birime verilecek bilgi budur.
- Kullanıcı ve rıza kaydı tek transaction içinde oluşuyor: onaysız hesap kalamıyor.
- 9 yeni test. Starter kit'in 3 testi yeni kurallara uyarlandı.
- **Toplam paket: 110/110 geçiyor.**

### 14 — 23.10.2026 · Bildirimler

- Öğrenciye mail: randevu **onaylandı** / **reddedildi** (gerekçesiyle birlikte).
- Yöneticiye Telegram: yeni talep geldiğinde özet + panel bağlantısı.
- Her ikisi de **kuyrukta** çalışıyor; yavaş bir SMTP veya Telegram sunucusu
  öğrencinin "Gönder" tıklamasını bekletmiyor.
- Bildirimler **transaction'ın dışında** tetikleniyor. İçeride olsalardı
  veritabanı kilidi ağ çağrısı boyunca açık kalır, kuyruk işi de randevu
  henüz commit edilmeden çalışabilirdi.
- Telegram ayarı boşsa sistem sessizce atlıyor; bildirim gitmemesi randevu
  akışını durdurmuyor. Hata loglanıyor, istisna fırlatılmıyor.
- 7 test, biri Telegram tamamen çöktüğünde randevunun yine de oluştuğunu doğruluyor.
- **Toplam paket: 117/117 geçiyor.**

> **Kuyruk çalışmazsa bildirim gitmez.** Yerelde ikinci bir terminalde
> `php artisan queue:work`. Hostinger'da dakikada bir cron:
> `php /home/KULLANICI/espormerkezi/artisan queue:work --stop-when-empty --max-time=55`

### 15 — 23.10.2026 · Çalışma takvimi yönetimi

- `/panel/takvim`: haftalık açılış-kapanış saatleri + kapanış ekle/kaldır.
- Kapanış kapsamı tüm merkez veya tek cihaz; gün boyu veya kısmi saat aralığı.
- **Çakışan randevular otomatik iptal ediliyor**, ama önce onay isteniyor:
  "bu işlem N randevuyu iptal edecek" penceresi, randevu listesiyle birlikte.
  Öğrencilere sebebiyle birlikte e-posta gidiyor.
- `cancel_reason` kolonu eklendi — `reject_reason` "yönetici reddetti" demek,
  iptal farklı bir kavram ve ikisini aynı kolonda tutmak geçmişi okunamaz kılardı.
- `ReservationCancelledByCenter` bildirimi: tonu "reddedildi"den farklı,
  çünkü talep zamanında kabul edilmişti.
- Kapanış kaldırılınca saatler yeniden açılıyor; **iptal edilen randevular geri gelmiyor**.
- `queue.connections.database.after_commit = true`: transaction içinde kuyruğa
  atılan iş, commit edilene kadar bekletiliyor.
- 11 test. **Toplam paket: 128/128.**

**Test süresi 7 sn → 48 sn çıktı, ölçülüp 9 sn'ye indirildi.** Sebep: testlerde
kuyruk `sync` olduğu için her randevu oluşturmada Telegram işi anında çalışıyordu.
Ölçüm: `database` sürücüsü 8 ms/çağrı, `sync` 421 ms/çağrı — yani canlıda sorun
yok, testlere özgü. Bildirim konusu olmayan test sınıflarında `Queue::fake()`.

### 16 — 23.10.2026 · Zamanlanmış görevler

İki açık kapatıldı — ikisi de daha önce yazılmış ama işlenmeyen alanlardı:

- **Süresi dolan talepler düşüyor.** `expires_at` geçmiş bekleyen talepler
  `expired` durumuna geçiyor, slotları siliniyor, öğrenciye mail gidiyor.
- **Biten randevular tamamlanıyor.** Saati geçmiş onaylı randevular `completed`
  oluyor. Slotları **silinmiyor** — geçmiş doluluk raporların kaynağı.

Yeni durum `expired`, `cancelled`'dan ayrı: iptali biri yapar, süre dolması
kimsenin kararı değildir. Raporda "kaç talep karara bağlanmadan düştü" sayısı
yöneticilerin panele ne sıklıkta baktığını gösterir.

Her randevu kendi transaction'ında işleniyor: 50 talepten biri patlarsa
diğerleri yine düşüyor.

Komutlar: `reservations:expire-pending` (saatlik),
`reservations:complete-finished` (15 dakikada bir).

- 9 test. **Toplam paket: 140/140.**

> **Cron henüz kurulmadı.** Sunucuda tek satır gerekiyor:
> `* * * * * cd /proje/yolu && php artisan schedule:run >> /dev/null 2>&1`
> Kurulmazsa sistem hata vermez, bu işler sadece hiç çalışmaz — sessiz
> başarısızlık olduğu için dağıtım kontrol listesinde.

### 17 — 23.10.2026 · Tarayıcı turu ve bulunan hatalar

Tüm ekranlar tarayıcıda uçtan uca gezildi. Testlerin yakalayamadığı 6 sorun çıktı:

| Bulgu | Durum |
|---|---|
Temiz kurulumda superadmin **doğrulanmamış** oluşuyordu (`email_verified_at` fillable değil, `AdminSeeder` sessizce düşürüyordu) → panele giremezdi | Düzeltildi |
Kayıt formunda e-posta placeholder'ı ham Blade olarak görünüyordu (bileşen niteliğinde `{{ }}` çalışmaz, `:` ile bağlanmalı) | Düzeltildi |
**Tailwind derlemesi bayattı** — yazılan tüm yeni ekranların sınıfları CSS'te yoktu, saat ızgarası tek sütun çıkıyordu | Düzeltildi (`npm run build`) |
Saat kutuları ve cihaz kartları **isimsiz butonlardı** (ekran okuyucu "button" diyordu) | `aria-label` eklendi |
Talep gönderildikten sonra onay mesajı sayfanın tepesinde kalıyor, kullanıcı göremiyordu | Gönderimde sayfa başa kaydırılıyor |
Kenar çubuğunda starter kit'in GitHub/Docs bağlantıları duruyordu | Kaldırıldı |

**Açık kalan:** auth ekranları (giriş, kayıt, şifre sıfırlama) hâlâ İngilizce —
starter kit'ten geliyor, ayrı bir çeviri paketi gerekiyor.

> **Dağıtım kontrol listesine:** Blade dosyası değiştikten sonra `npm run build`
> çalıştırılmazsa yeni sınıflar CSS'e girmez. Tailwind yalnızca kaynak dosyalarda
> **gördüğü** sınıfları üretir.

### 18 — 23.10.2026 · Saat dilimi düzeltmesi + profil kapısı

**Saat dilimi hatası.** Uygulama 3 saat geride yaşıyordu: `.env`'de
`APP_TIMEZONE=Europe/Istanbul` yazılıydı ama `config/app.php` içinde satır
sabit `'timezone' => 'UTC'` idi, `.env`'e hiç bakmıyordu. Saat 20:35'te
18-19 slotu seçilebiliyordu. Etkilediği yerler: geçmiş saat filtresi,
`expires_at`, bütün log zaman damgaları, zamanlanmış görevlerin tetiklenme anı.
Varsayılan artık `env('APP_TIMEZONE', 'Europe/Istanbul')` — `.env` silinse bile
doğru. Bekçi testi eklendi.

**Kimlik kapısı girişten randevuya taşındı.** Önceki kurgu "sadece
`@harran.edu.tr` kayıt olabilir" idi. Yeni kurgu: kayıt herkese açık, ama
randevu almadan önce profil tamamlama zorunlu.

- `EnsureProfileIsComplete` middleware randevu rotalarını koruyor; profil
  sayfası bilerek kapının **dışında** (yoksa sonsuz döngü).
- `/profil-tamamla`: ad soyad, öğrenci no, fakülte, bölüm, telefon.
- `User::hasCompleteProfile()` tek kaynak — middleware, form ve testler
  hep buraya bakıyor. Personel muaf.
- Fakülte **açılır listeden** seçiliyor (14 fakülte + 4 YO + 14 MYO,
  kaynak: harran.edu.tr 23.10.2026). Serbest metin olsaydı "Bilg. Müh.",
  "bilgisayar mühendisliği" gibi varyasyonlar raporu kullanılamaz kılardı.
  Liste `config/espor.php` içinde, veritabanında değil.
- Sunucu, listede olmayan fakülteyi reddediyor — açılır listeyi tarayıcıda
  değiştirmek saniyelik bir iş.
- Öğrenci numarası/bölüm/telefon **kayıt formundan çıkarıldı**: Google ile
  giren kullanıcı o formdan geçmiyor, tek kapı profil ekranı.
- `ALLOWED_EMAIL_DOMAINS` boşaltıldı (silinmedi) ve gerekçesi `.env`'e yazıldı.
  Kural kapalıyken herkesi geçiriyor; açmak için tek satır yeterli.
- `student_no_verified_at` kolonu eklendi — bugün boş; üniversite ileride
  numara sorgulama imkânı verirse kodun hiçbir yeri değişmeden kullanılacak.
- 17 yeni test. **Toplam paket: 152/152.**

> **Not:** kayıt artık herkese açık olduğu için otomatik hesap açma yüzeyi
> oluştu. Karşılığı güvenlik paketindeki kayıt/giriş hız sınırı.

### 19 — 23.10.2026 · Google ile giriş

- `laravel/socialite` kuruldu; `/auth/google` ve `/auth/google/callback`.
- `GoogleLoginService` eşleştirme sırası: **google_id → e-posta → yeni hesap**.
  Ortadaki adım atlanırsa aynı kişi iki hesapla iki kota kullanır.
- Google adresi **doğrulanmış** sayılıyor; doğrulama maili gönderilmiyor.
  Mail teslimi en kırılgan parçamızdı, Google ile giren onu hiç yaşamıyor.
- **Askıya alınmış hesap Google'dan da giremiyor** — bu kontrol olmasaydı
  şifre girişi kapatılan biri Google kapısından dolanırdı.
- Mevcut profil bilgileri korunuyor: Google'ın verdiği ad, kullanıcının
  kendi yazdığı adın üzerine yazmıyor.
- Hata mesajları teknik detay sızdırmıyor (`invalid_grant` gibi metinler
  kullanıcıya gösterilmiyor), testi var.
- Anahtarlar boşsa buton hiç görünmüyor; sistem Google'sız da çalışıyor.
- Google ile giren de **profil kapısına** takılıyor — kapıyı oraya taşımamızın
  sebebi tam olarak buydu.
- 11 test. **Toplam paket: 163/163.**

> **Yerelde Google denemesi `localhost:8000` üzerinden yapılır** (`php artisan serve`).
> Google, `.test` alan adını ve localhost dışı http adreslerini kabul etmiyor.
> Canlıda adres `https://hruespormerkezi.com/auth/google/callback` olacak.

> **Canlıya çıkmadan önce:** Google Cloud Console'da uygulama "Testing"
> modundan **Publish** edilmeli. Testing modunda yalnızca eklenen test
> kullanıcıları girebilir ve oturumlar 7 günde bir düşer.

### 20 — 23.10.2026 · Güvenlik paketi

Zaten var olanlar (starter kit'ten, kontrol edildi):
- Giriş denemesi sınırı: dakikada 5, e-posta + IP başına
- Şifre politikası: canlıda 12 karakter, karışık harf, rakam, sembol ve
  **sızmış şifre kontrolü** (HaveIBeenPwned); yerelde gevşek
- Oturum çerezi `http_only`, `same_site=lax`, içerik şifreli

Eklenenler:
- **Kayıt ve şifre sıfırlama uçlarına hız sınırı.** Kayıt kısıtı kalktığı
  için toplu hesap açma yüzeyi oluşmuştu; dakikada 5 deneme.
- **Panelde boşta kalma zaman aşımı** (30 dk, ayarlanabilir). Öğrenci tarafı
  etkilenmiyor: panelde bütün öğrencilerin kişisel verileri var.
- **Güvenlik başlıkları**: `nosniff`, `X-Frame-Options: DENY`,
  `Referrer-Policy`, `Permissions-Policy`. CSP bilerek eklenmedi —
  Livewire/Flux satır içi stil kullanıyor, dikkatsiz bir CSP paneli bozar.
- `SESSION_SECURE_COOKIE` eklendi; yerelde `false`, **canlıda `true` olacak**.

**Testin yakaladığı tasarım hatası:** hız sınırı anahtarını e-posta + IP
yapmıştım. Kayıtta bu tamamen etkisiz: saldırgan her denemede farklı e-posta
kullanır, her biri ayrı anahtar olur. Kayıt sınırı artık **yalnızca IP**
üzerinden; şifre sıfırlamada e-posta + IP kaldı, çünkü oradaki tehdit
belirli bir kişiye mail bombardımanı.

- 16 test. **Toplam paket: 173/173.**

> **Canlıya çıkarken:** `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`,
> `APP_ENV=production`. Sonuncusu şifre politikasını da sıkılaştırır.

### 21 — 24.10.2026 · Dil birliği

Auth ekranları İngilizceydi (starter kit'ten geliyordu), öğrencinin göreceği
ilk sayfa oydu.

- View'lara **hiç dokunulmadı**: metinler zaten `__()` ile sarılıydı,
  `lang/tr.json` sözlüğü eklendi. Aynı dosyalar yarın başka bir dile de
  çevrilebilir.
- `lang/tr/validation.php`, `auth.php`, `passwords.php`, `pagination.php`:
  "The email field is required" yerine "e-posta adresi zorunludur".
- `validation.php` içindeki `attributes` dizisi alan adlarını Türkçeleştiriyor —
  bu olmadan "student_no zorunludur" gibi mesajlar çıkardı.
- **Bekçi testi:** view'lardaki her çeviri anahtarı ya sözlükte olmalı ya da
  bilerek Türkçe yazılmış listesinde. Yeni bir ekran İngilizce metinle
  eklenirse test düşer ve hangi dosyada olduğunu söyler.
- 6 test. **Toplam paket: 179/179.**

**Bekçi testinin kendi kör noktası:** ilk yazdığım desen `__('Don\'t have an
account?')` gibi kaçırılmış kesme işareti içeren anahtarları hiç görmüyordu —
ve tam da o metin çevrilmeden kalmıştı. Tarayıcıda sayfaya bakınca ortaya
çıktı. Test ancak kendisine söylediğin şeyi kontrol eder.

### 22 — 26.10.2026 · Duyurular ve ana sayfa

- `/panel/duyurular`: duyuru ekle, düzenle, yayına al / yayından kaldır.
  Yayından kaldırmak **silmez** — geçmiş duyuru kaydı kalır.
- Yayın tarihleri boş bırakılabilir: başlangıç yoksa hemen yayınlanır,
  bitiş yoksa elle kaldırılana kadar kalır. Yönetici her duyuruda tarih
  girmek zorunda kalmasın diye.
- Duyurular **iki yerde** görünüyor: ana sayfada ve **randevu ekranında**.
  İkincisi bilinçli — duyuruların çoğu randevu kararını etkiler (kapanış,
  turnuva, bakım), en çok işe yaradıkları an karar anı.
- Ana sayfa starter kit'in boş gri kutularından gerçek bir ekrana dönüştü:
  - *Öğrenci:* duyurular, yaklaşan randevu, profil eksikse uyarı
  - *Yönetici:* bekleyen talep sayısı (tıklanabilir), bugünkü randevu
    sayısı, kullanım dışı cihazlar
- 16 test. **Toplam paket: 195/195.**

**Ortam değişikliği — PHP 8.3 Windows tarafından engellendi.** Çalıştırmaya
çalışınca "Uygulama Denetimi ilkesi bu dosyayı engelledi" hatası veriyor
(Smart App Control). Yerelde geçici olarak **PHP 8.4** kullanılıyor.
Canlıyı korumak için `composer.json`'a platform kilidi eklendi:

```json
"platform": { "php": "8.3.35" }
```

Böylece Composer bağımlılıkları hâlâ 8.3.35'e göre çözüyor; 8.4 gerektiren
bir paket kurulamıyor. Kalıcı çözüm için ya Herd'den PHP 8.3 yeniden
kurulmalı ya da Windows güvenlik ayarından izin verilmeli — ikisi de
kullanıcının kararı.

### 23 — 26.10.2026 · Fotoğraf galerisi ve güvenli yükleme

- `/panel/galeri`: yükle, açıklama, sırala, gizle/yayınla, sil.
  Silme hem kaydı hem **dosyayı** kaldırıyor.
- `/galeri`: öğrencinin gördüğü galeri.

**Güvenlik yaklaşımı — temel ilke:** yüklenen dosya *olduğu gibi saklanmaz*.
GD ile okunup yeniden yazılır. Çıktı, PHP'nin kendi ürettiği bir JPEG'dir;
içine gömülmüş her şey (PHP kodu, betik, EXIF verisi) elenir.

Uzantı ve MIME kontrolü neden yetmez: ikisi de kandırılabilir. Bir dosya hem
geçerli JPEG başlığı taşıyıp hem içinde PHP kodu barındırabilir. Yeniden
kodlama bu ihtimali tamamen kaldırır. Testi var: içine `<?php` gömülmüş
geçerli bir JPEG yükleniyor, çıktıda o kod bulunmuyor.

Yan fayda: EXIF silindiği için fotoğrafların **konum bilgisi** de sızmıyor.

Dosya adı kullanıcıdan alınmıyor; UUID üretiliyor. `../../.env` veya
`x.php` gibi adların açtığı sınıf tamamen kapanıyor.

**Testin yakaladığı iki üretim hatası:**

1. **Bellek tükenmesi.** 4000×3000'lik sıradan bir telefon fotoğrafı GD'de
   ~48 MB yer kaplıyor; bellek bitince PHP *ölümcül hata* veriyor — bu
   yakalanabilir bir istisna değil, süreç ölüyor ve kullanıcı boş sayfa
   görüyor. Artık işlemden **önce** ölçülüyor ve temiz bir mesajla
   reddediliyor. Ölçüm toplam sınıra değil **kalan belleğe** bakıyor.
2. **Önizleme çökmesi.** Kullanıcı yanlışlıkla PDF seçerse önizleme satırı
   doğrulama bile çalışmadan istisna fırlatıyordu.

- 12 test. **Toplam paket: 207/207.**

> **Sunucu gereksinimi:** `memory_limit` en az **256M** olmalı. Daha düşükse
> büyük fotoğraflar "çok büyük" diye reddedilir (çökmez, ama kullanılamaz).
> Hostinger'da hPanel → PHP Configuration'dan kontrol edilecek.

> **Dağıtımda:** `php artisan storage:link` çalıştırılmalı, yoksa
> yüklenen fotoğraflar görünmez.

### 24 — 26.10.2026 · Geri bildirim ve gerçek anonimlik

- Öğrenci yalnızca **tamamlanmış** randevusunu değerlendirebiliyor; merkezi
  gerçekten kullanmış biri yazsın diye. Her randevu için bir kez.
- Puan 1-5 + isteğe bağlı yorum + **isteğe bağlı anonimlik**.
- `/panel/geri-bildirimler`: moderasyon (onayla / gizle), onaylananların
  ortalaması. Yeni gelen her geri bildirim önce bekliyor.

**Anonimlik gerçek, kozmetik değil.** Anonim işaretlendiğinde `user_id` de
`reservation_id` de saklanmıyor. Biri bile saklansaydı yönetici randevuya
bakıp yazanı bulurdu ve "anonim" sözü yalan olurdu.

Tek değerlendirme kuralını korumak için `reservations.feedback_given_at`
damgası eklendi — **kim** yazdığını değil, **yazıldığını** tutuyor.

**Testin yakaladığı sızıntı:** `ActivityLogger`'a `actor: null` geçmek
"oturumdaki kullanıcıyı yaz" anlamına geliyordu. Yani anonim geri bildirim,
log kaydındaki zaman damgası ve kullanıcı üzerinden bulunabilirdi. Üstelik
IP ve tarayıcı bilgisi de yazılıyordu; ikisi de kimliğe götürür. Loglayıcıya
`anonymous: true` seçeneği eklendi: kullanıcı, rol, IP ve tarayıcı bilgisinin
hiçbiri yazılmıyor.

- 14 test. **Toplam paket: 221/221.**

### 25 — 26.10.2026 · Yedekleme

- `backup:database` komutu: veritabanını döker, gzip'ler, diske yazar,
  eski yedekleri temizler. Her gece **03:00**'te zamanlanmış.
- `mysqldump` kullanılmadı: Hostinger gibi paylaşımlı sunucularda çoğu zaman
  kabuk erişimi ve o araç yok. PHP ile dökmek daha yavaş ama her yerde çalışır.
- Yedek **web'e kapalı** diske yazılıyor (`storage/app/private/backups`).
  Dosya öğrenci adları, telefonlar ve randevu geçmişi içeriyor.
- Hedef disk ayardan okunuyor (`BACKUP_DISK`): Google Drive veya S3'e geçmek
  tek satırlık değişiklik, kod değişmiyor.
- Rotasyon: son 14 yedek tutuluyor. Olmazsa disk yıllar içinde dolar ve
  yedekleme **sessizce** durur — yani en çok ihtiyaç duyulan anda yedek olmaz.
- Oturum, önbellek ve kuyruk tabloları yedeğe girmiyor (geçici veri).

**Testin kaçırdığı, gerçek çalıştırmanın yakaladığı hata:** `Schema::getTables()`
MySQL'de **sunucudaki bütün veritabanlarının** tablolarını döndürüyor.
Geliştirme makinesinde 196 tablo geldi — otel, OKUD, Atsızın Bozkurtları
projelerinin tabloları dâhil. Filtrelenmeseydi yedek, projeler arası veri
karışması olurdu. Testler SQLite'ta çalıştığı için bunu göremedi; gerçek
komutu MySQL'de çalıştırınca ortaya çıktı. Doğru sayı: 17 tablo.

- 10 test. **Toplam paket: 231/231.**

> **Bekleyen karar:** yedeğin gideceği dış hedef. Yerel yedek, sunucunun
> kendisi bozulduğunda işe yaramaz.

> **Not:** Fotoğraflar bu yedeğe dâhil değil (sadece veritabanı).
> Hostinger'ın kendi dosya yedeği onları kapsıyor; kontrol edilecek.

### 26 — 27.10.2026 · Mobil doğrulama

Bütün ekranlar 375×812 (telefon) boyutunda tek tek gezildi. Göz kararı yerine
ölçüm: her sayfada **yatay taşma** var mı diye bakıldı — mobilde en sık görülen
bozulma budur.

```js
document.documentElement.scrollWidth > innerWidth
```

**Temiz çıkanlar:** giriş, kayıt, ana sayfa, randevu al, randevularım, galeri,
panel/randevular, panel/takvim, panel/duyurular, panel/galeri,
panel/geri-bildirimler. Saat kutuları 92×60 piksel — dokunma hedefi olarak yeterli.
Mobil menü çekmece olarak düzgün açılıyor.

**Bozuk çıkan tek ekran: `/panel/cihazlar`.** Tablo 375 piksellik ekranda
**529 piksel** genişliğindeydi ve sayfa yatay kaymadığı için fazlası
**kırpılıyordu** — son sütundaki "Durumu değiştir" düğmesine mobilde
ulaşılamıyordu. Yatay kaydırmadan daha kötü bir durum: düğme hiç yok gibi.

Çözüm: Tür, Kapasite ve Açıklama sütunları dar ekranda gizlendi (kod zaten
türü belli ediyor), tablo kaydırılabilir bir sarmalayıcıya alındı.
Sonuç: 529 → **327 piksel**, düğme erişilebilir. Masaüstünde altı sütun da yerinde.

**Erişilebilirlik:** mobil başlıktaki hesap düğmesinin adı yoktu, ekran okuyucu
yalnızca "button" diyordu. `aria-label` eklendi.

- **Toplam paket: 231/231.**

---

### 27 — 05.11.2026 · Görsel kimlik, pilot ekran

Ekranlar bir Laravel yönetim şablonu gibi görünüyordu: sidebar'da hâlâ
**Laravel'in kendi logosu** vardı, vurgu rengi `neutral-800` yani hiç marka
rengi yoktu, tipografi varsayılan Instrument Sans'tı.

Ayrıca beş layout'un `<html>` etiketine **`class="dark"` sabit yazılıydı** —
yani Ayarlar'daki Görünüm seçeneği işlevsizdi, tema her hâlükârda koyuydu.

**Palet** (`resources/css/app.css`, Tailwind 4 `@theme` değişkenleri):
lacivert `#0B1B3A` / `#16305C` / `#E3E9F4`, gold `#D4AF37` / `#A8821F`,
mürekkep siyahı `#10131A`. Kural: **gold metin rengi olarak kullanılmıyor** —
açık zeminde kontrastı yetersiz. Gold yalnızca *seçimin işareti*: dolu kutunun
alt çizgisi, odak halkası, gönder düğmesinin dolgusu. Böylece renk dekor değil,
bilgi taşıyor.

**Tipografi:** başlıklar ve saat rakamları **Archivo** (sıkışık, güçlü),
gövde metni Instrument Sans. İki aile, net ayrım.

**Tema varsayılanı açığa çevrildi.** `class="dark"` beş layout'tan silindi.
Flux varsayılanı "sistem" olduğu için koyu kalıyordu; `partials/head.blade.php`
içine **yalnızca ilk ziyarette** çalışan bir tohumlama betiği eklendi
(`espor.appearance.seeded` bayrağı). Sonrasında kullanıcının Görünüm
ayarındaki tercihi — "Sistem" dahil — hiç bozulmuyor.

**Logo:** Laravel'in SVG'si yerine eğik bir **"H"** (Harran). Tek renk,
`currentColor`; sarmalayıcı kutu zemini veriyor. 20 pikselde okunuyor.

**Pilot ekran: `/randevu`.** Saat ızgarası artık bir kartın içine
hapsedilmiyor — üstünde gün bilgisini taşıyan lacivert bir şerit, altında
doğrudan sayfaya oturan kutular. Seçili kutu lacivert dolgu + gold alt çizgi
(renk körlüğü için ikinci sinyal). Alt özet çubuğu seçim yapılınca lacivert
dolguya geçiyor: "hazır" durumu metin okumadan görülüyor. Kutudaki rakamın
hangi aralığı gösterdiğini açıklayan bir satır eklendi.

Masaüstü ve 375 piksel kontrol edildi, yatay taşma yok. **231/231 test geçiyor.**

Kalan ekranlar (10 adet) henüz eski görünümde — yayma kararı beklemede.

---

### 28 — 05.11.2026 · Tasarım mockup'ı

Pilot ekran renk olarak tuttu ama biçim olarak hâlâ "form" gibi duruyordu.
Uygulamaya dokunmadan, tek dosyalık bir mockup'ta biçimi yeniden kurduk:
**`tasarim/mockup.html`** (çift tıkla açılır, bağımlılığı yok).

**Fark edilen çelişki:** açık tema + gold birlikte çalışmıyor. Gold açık
zeminde kontrast veremiyor, o yüzden pilot ekranda sadece ince çizgilere
sıkışmıştı — yani marka rengi görünmez haldeydi. Mockup iki cevabı yan yana
koyuyor: **Açık** (sayfa da ızgara da açık, seçim lacivert) ve **Lacivert**
(sayfa açık kalıyor, yalnızca saat ızgarası lacivert panele oturuyor, seçim
gold). Karar verilecek.

**Responsive container query ile kuruldu** — kırılma noktaları tarayıcı
genişliğine değil, bileşenin kendi genişliğine bakıyor. Mockup'ın üstündeki
genişlik seçicisi bu yüzden gerçek davranışı gösteriyor. Doğrulandı:
390 px'te 3 sütun + alt sekme çubuğu, 820'de 6 sütun, 1100'de 8 sütun +
kenar çubuğu. Hiçbirinde yatay taşma yok.

**Biçimde değişenler:** gün seçimi ileri/geri okları yerine yatay kayan gün
şeridi (her günde doluluk noktası) · kişi sayısı açılır liste yerine
artır/azalt · her saat kutusunda sayının yanında **doluluk çubuğu** (sayı
kesinlik için, çubuk tarama için) · seçilen aralığın ilk ve son kutusunda
BAŞ/BİT etiketi (ızgara satır sonunda kırıldığı için bitişik şerit yerine
bu tercih edildi) · özet çubuğu ekranın altına yapışıyor.

Üç ekran çizildi: Randevu al, Randevularım, Panel · Randevular.

**Birinci tur geri bildirim sonrası (aynı gün):**

- **Kişi sayısı ayrı kutudan çıktı.** Cihaz seçimiyle aynı panelin içine,
  dikey bir çizgiyle ayrılmış alana taşındı. Dar ekranda alt satıra geçiyor.
  Üç karttan ikiye indik; "Yeterli boş cihazı olmayan saatler kapalı görünür"
  cümlesi de ızgaranın altındaki açıklamaya taşındı, panelde sadece
  "**1 bilgisayar** gerekiyor" kaldı.
- **Gün şeridi sadeleşti.** Kutu çerçevesi kalktı; günün kimliğini rakamın
  ağırlığı ve altındaki doluluk çubuğu taşıyor — saat kutularıyla aynı dil.
  Geniş ekranda 7 gün esneyip satırı dolduruyor (kaydırma gerekmiyor), dar
  ekranda kayıyor. Ayın 1'inde gün adı yerine ay kısaltması yazıyor, böylece
  ay değişimi şeritte kendini belli ediyor.
- **Gönder düğmesi değişti.** Koyu çubuk içinde gold hap yerine, sayfanın
  üzerinde duran açık bir şerit ve içinde tek ağır düğme: lacivert dolgu +
  gold alt kenar — seçili saatlerle aynı işaret.
- **Kural onayı eklendi.** Saat seçimiyle gönder düğmesi arasında, cihazların
  ve alanın temizliğinin randevuyu alana ait olduğunu söyleyen bir metin ve
  onay kutusu. Onaylanmadan düğme açılmıyor; onaylanmadığında özet satırı
  "Göndermek için yukarıdaki kuralı onayla" diyor. Yani metin süs değil kapı.
- Doluluk çubuğu beğenildi, aynen kaldı.

**Grup bilgileri (aynı gün):** kişi sayısı 1'den büyük olunca saat
ızgarasıyla kural onayı arasında **Yanındakiler** bölümü açılıyor.

- **İlk kart kullanıcının kendisi**, profilden geliyor, formu yok — "senin
  dışındaki N kişi" cümlesini okumaya gerek kalmıyor, listenin kendisi
  anlatıyor. Rozeti gold, diğerleri lacivert numaralı.
- Her kişi için ad, soyad, bölüm, öğrenci no, telefon. Geniş ekranda iki
  sütun, telefon tam satır; dar ekranda tek sütun.
- Kart başlığı yazdıkça canlı güncelleniyor (`3. kişi` → `Mehmet Yıldız`),
  sağda Eksik/Tamam rozeti, başlıkta `1/2 tamam` sayacı.
- Gönder düğmesi grup bilgileri eksikken de kapalı; özet satırı sırayla
  "Yanındakilerin bilgilerini tamamla" → "kuralı onayla" diyor.
- Teknik not: kutular yalnızca kişi **sayısı** değişince yeniden kuruluyor,
  yazarken değil — yoksa her harfte odak kaybolurdu. Girilen değerler
  `party[]` dizisinde tutuluyor, sayı değişip geri gelince kaybolmuyor.

**Kartlar akordeona çevrildi (aynı gün, mobil için):** aynı anda tek kart
açık. Başlığa dokununca açılıyor, sıradakine geçince önceki kendiliğinden
kapanıyor. 5 kişilik bir grupta ekran 25 input'luk bir forma dönüşmüyor,
kapalı kartlar bir özet listesi oluyor.

- Açılışta ilk **eksik** kişi açık geliyor; hepsi tamamlandığında liste
  tamamen kapanıyor.
- Her açık kartın altında **Sonraki kişi** (sonuncuda **Bitti**) düğmesi —
  mobilde tam genişlik. Başlığa tekrar dokunmak kartı kapatıyor.
- Kart açılınca ilk alan odaklanıyor (mobilde klavye hazır geliyor) ve kart
  görünür alana kaydırılıyor.
- `aria-expanded` + `aria-controls` kuruldu; ekran okuyucu açık/kapalı
  durumunu söylüyor.
- Animasyon `height:auto` ile olmuyor, bu yüzden panel bir grid satırı ve
  `0fr → 1fr` geçişi yapıyor. `prefers-reduced-motion` zaten global olarak
  tüm geçişleri kapatıyor.

---

### 29 — 07.11.2026 · Kalan ekranların tasarımı

Mockup 3 ekrandan **11 ekrana** çıktı. Üstteki şerit artık açılır listeyle
Öğrenci / Yönetim diye gruplanmış durumda; uygulamanın kendi menüsü de
çalışıyor, menüden tıklayarak da gezilebiliyor.

Önce **paylaşılan bir parça katmanı** kuruldu — panel, satır, rozet, küçük
segment, anahtar, yıldız, yükleme alanı. Yeni bir ekran eklemek artık yeni
bir görsel dil icat etmek değil, bu parçaları dizmek. Dosya 2257 satır ama
ekran başına düşen kod küçük.

**Yeni ekranlar:**

- **Ana sayfa** — yaklaşan randevu lacivert bir kahraman kartta (tarih,
  saat, "2 saat 12 dakika sonra"), altında yönetim için dört sayı, en altta
  duyurular.
- **Galeri** — kategori filtreleri + değişken ızgara (telefonda 2, tablette
  3, masaüstünde 4 sütun). Görseller şimdilik degrade yer tutucu.
- **Giriş** — iki parçalı: solda lacivert tanıtım paneli (merkezin ne
  olduğu), sağda form. Google düğmesi üstte, e-posta/şifre altında.
  Oturum açılmadan görülen tek ekran olduğu için kenar çubuğu, üst çubuk ve
  alt sekmeler burada yok (`data-chrome="off"`).
- **Cihazlar** — tablo değil **satır listesi**, durum üç seçenekli küçük
  segment olarak satırın içinde. Daha önce mobilde kırpılan 529 pikselli
  tablo sorunu burada yapısal olarak yok: sarmalanabilir satırlar.
- **Takvim** — haftalık çalışma saatleri (gün başına açık/kapalı anahtarı +
  saat aralığı; kapalı gün soluklaşıyor) ve kapanışlar listesi. Her
  kapanışın yanında kaç randevuyu etkileyeceği yazıyor.
- **Duyurular** — üstte yeni duyuru formu, altta durum rozetli liste
  (Yayında / Taslak / Süresi doldu).
- **Galeri yönetimi** — sürükle-bırak alanı + görsel satırları, görünürlük
  anahtarı ve sıra bilgisiyle.
- **Geri bildirimler** — büyük ortalama + yıldız dağılım çubukları, altında
  yorum listesi. Anonim olanlar rozetle işaretli.

**Doğrulama:** 11 ekranın hepsi 390 px ve 1150 px'te ölçüldü — hiçbirinde
yatay taşma yok, konsolda hata yok, dar ekranda kenar çubuğu gidip alt sekme
çubuğu geliyor.

Not: tarayıcı paneli gizliyken CSS geçişleri donuyor, bu yüzden ölçüm
sırasında `transition` kapatmak gerekti. Tasarımla ilgisi yok, ölçüm notu.

Kalan: Randevularım ve Panel · Randevular ekranları ilk turdan kalma, yeni
parça katmanına göre elden geçirilecek. Profil/Ayarlar ve KVKK metni henüz
çizilmedi.

---

### 30 — 26.11.2026 · Mockup gerçeğe döndü (`/randevu`)

Karar: **Açık** varyant (ızgara beyaz zeminde, seçim lacivert + gold alt
çizgi) ve **yanındakilerden telefon isteniyor**.

**CSS bileşen katmanı.** `app.css` içinde `.booking` altında kapsanmış bir
katman: `.setup`, `.day`, `.slot`, `.person`, `.consent`, `.submitbar`.
Kapsamanın sebebi bu isimlerin genel olması — başka bir ekranda `.slot`
kullanırsak buradaki stil oraya sızmasın. Durumu olan bileşenler (seçili /
dolu / kapalı) CSS'te; yalnızca yerleşim Tailwind'de. Hepsi Tailwind
değişkenlerini kullanıyor, ayrı bir palet yok. Koyu tema için de
karşılıkları var, Görünüm ayarı çalışmaya devam ediyor.

**Gün şeridi ve bir performans tuzağı.** Şerit 7 günü birden gösteriyor ve
her günün altında doluluk çubuğu var. İlk akla gelen çözüm her gün için
`hourlyAvailability()` çağırmaktı — 7 × 3 = 21 sorgu, üstelik ekran
Livewire ile her tıklamada yeniden çiziliyor. Onun yerine
`AvailabilityService::dayLoad()` yazıldı: cihazlar bir kez, dolu saatler
tek sorguda, kapanışlar tek sorguda; gerisi bellekte.

İlk ölçümde 3 değil **10** sorgu çıktı. Sebep `OpeningHour::forWeekday()`:
her çağrıda sorgu atıyordu, 7 gün = 7 sorgu. Haftalık tablo 7 satır olduğu
için hepsi bir kez çekilip bellekte tutuluyor artık. Sonuç: **gün
sayısından bağımsız 4 sorgu**, ve `test_gun_seridi_sabit_sayida_sorgu_atar`
bu sayıyı tutuyor — biri ileride gün başına sorgu atmaya başlarsa test
kırılır.

İleri/geri ok düğmeleri kalktı. Yan etkisi: artık **en fazla 7 gün sonrası**
için randevu alınabiliyor, önceden sınırsızdı. `selectDay()` gelen tarihi
doğruluyor; Livewire metodu tarayıcıdan çağrılabildiği için şeridin
dışındaki bir gün kabul edilmiyor.

**Kural onayı gerçekten kapı.** Saat seçimiyle gönder düğmesi arasında
duruyor, onaylanmadan düğme açılmıyor. Ama kapalı düğme bir kolaylıktır,
kural değil: `submit()` sunucu tarafında da reddediyor ve bir bekçi testi
bunu tutuyor.

Onay **saklanıyor**: `reservations.rules_version`. Sadece "onayladı"
bayrağı değil sürüm, çünkü kural metni değişirse eski onay yeni metni
kapsamaz — KVKK onayındaki yaklaşımın aynısı. Metin tek yerde:
`resources/views/partials/house-rules.blade.php`. Eski randevularda alan
boş kalıyor; o randevular alınırken böyle bir kural yoktu, geriye dönük
onaylamış gibi göstermek yanlış olur.

**Livewire 4 tuzağı.** Grup alanlarına önce `wire:model.blur` yazıldı ve
sessizce yanlış çalıştı: değer tarayıcıda güncelleniyordu ama sunucuya
gitmiyordu, dolayısıyla "Eksik/Tamam" rozeti ve gönder düğmesi bir sonraki
isteğe kadar donuk kalıyordu. Livewire 4'te `.blur` yalnızca değerin **ne
zaman yakalanacağını** söylüyor; isteği göndermek için `.live` de gerekiyor.
Doğrusu `wire:model.live.blur` — her harfte değil, alandan çıkınca bir
istek.

**Telefon artık zorunlu** (`required`), öğrenci no ve bölüm isteğe bağlı
kaldı. Not: ilk şartnamede bölüm de sayılıyordu; zorunlu yapmak tek
satırlık bir değişiklik, karar bekliyor.

Diğer değişenler: kişi sayısı açılır liste yerine artır/azalt, grup
kartları akordeon (aynı anda tek kart açık, Alpine ile — açıp kapamak için
sunucuya gidilmiyor), saat kutularında doluluk çubuğu, seçili aralığın ilk
ve son kutusunda BAŞ/BİT, özet çubuğu eksik ne varsa onu söylüyor.

Masaüstü ve 375 px'te doğrulandı, yatay taşma yok. Uçtan uca bir grup
talebi gönderilip veritabanında `rules_version='1.0'` ve kişi kaydı
görüldü. **235/235 test geçiyor** (231 idi, 4 yeni).

Kalan: Randevularım, Panel · Randevular ve diğer panel ekranları hâlâ eski
görünümde — mockup'ta çizili, aktarılmadı.

---

### 31 — 26.11.2026 · Randevularım aktarıldı

Bileşen katmanına liste parçaları eklendi: `.chips`, `.rcard`, `.datechip`,
`.status`, `.btn-quiet`, `.empty`. Hepsi `.booking` altında, yani randevu
ekranıyla aynı sözlüğü paylaşıyorlar.

**Filtre açılır listeden cipe döndü.** Üç seçenek var, hepsi bir bakışta
görünüyor ve yanlarında sayıları duruyor. Sayılar üç ayrı `count()`
sorgusuyla alınıyor; tek sorguda toplayıp "geçmiş = toplam − yaklaşan"
demek mümkündü ama bilerek yapılmadı: sayılar listeyle **aynı koşulu**
kullanmalı. Ayrı bir ifade yazılsaydı ikisi zamanla birbirinden ayrılır ve
cipte 3 yazarken listede 2 kayıt çıkardı.

**Kart düzeni:** solda lacivert tarih kutusu (gün + ay), ortada saat +
`#numara` ve ikonlu özet (cihaz · kişi · süre · cihaz kodları), sağda durum
rozeti ve eylem. Bitmiş randevuların tarih kutusu soluk — göz listede önce
yaklaşanlara gitsin diye.

Açıklama satırları kartın altında ayrı şeritler: **ret gerekçesi
gizlenmiyor** (öğrencinin en çok merak ettiği şey o, kırmızı şeritte),
onay bekleme notu ve düşme saati, yanındakilerin listesi, iptal süresi
dolduğunda çıkan uyarı.

**İki test kırıldı, iyi ki kırıldı.** Karta randevu numarasını koymayı
atlamıştım; `MyReservationsTest` hem "kendi randevusunu görür" hem
"başkasınınkini görmez" kontrolünü `#id` üzerinden yapıyor. Numara gerçek
bir bilgi — öğrenci merkezle konuşurken onu söylüyor, onay mesajında da o
geçiyor — geri kondu. İkinci test ayrıca şunu da öğretti: bir ekranda
hiçbir yerde `#id` yazmasaydı o test sessizce geçerdi; `assertDontSee`
testleri ancak aranan şey başka bir yerde gerçekten görünüyorsa anlamlı.

Masaüstü ve 375 px doğrulandı, yatay taşma yok. Dört farklı durumda
(bekleyen grup, onaylı, reddedilmiş, tamamlanmış) gerçek kayıtlarla
bakıldı. **235/235 test geçiyor.**

Not: bileşen katmanının kapsamı hâlâ `.booking`. Randevu ekranları için
doğru bir isim ama panel ekranları da aynı parçaları kullanacak; oraya
geçerken daha nötr bir isme (`.esp` gibi) çevirmek gerekebilir.

Kalan: Panel · Randevular, Cihazlar, Takvim, Duyurular, Galeri yönetimi,
Geri bildirimler, Ana sayfa, Galeri, Giriş — mockup'ta çizili, aktarılmadı.

---

### 32 — 26.11.2026 · Panel · Randevular aktarıldı

**Önce kapsam adı düzeltildi:** bileşen katmanı `.booking` → **`.esp`**,
değişkenler `--bk-*` → `--esp-*`. Panel ekranları da aynı parçaları
kullanacak; "booking" adlı bir sözlükle Cihazlar/Takvim/Duyurular yazmak
ismi yalana çevirirdi. Tek sed, 194 kural, testler doğruladı. Bu arada
`.rcard__note` de `.note` oldu — not şeridi karta özgü değil.

**Ekran:** üstte üç sayı kutusu, altında filtre cipleri, sonra talep
kartları. Bekleyen talebin **sol kenarı gold**: listede göz doğrudan karar
bekleyene gidiyor, karara bağlanmış kartlarda o çizgi yok.

Kart düzeni talebi **kimin açtığıyla** başlıyor (ad + `#numara`, altında
bölüm · öğrenci no · e-posta), çünkü yönetici önce kişiye bakıyor. Altında
tek satırda ikonlu özet: tarih · saat · süre · cihaz (kodlarıyla) · kişi ·
talep zamanı. Yanındakiler, öğrencinin notu ve ret gerekçesi kartın altında
ayrı şeritler.

**Sayı kutuları — ne koyduğum kadar ne koymadığım da önemli.** Mockup'ta
dört kutu vardı: Bekleyen, Bugün onaylı, **Doluluk %**, Pasif cihaz.
Doluluğu koymadım. Dürüst bir doluluk hesabı "açık saat × cihaz" üzerinden
yapılmalı; tek bir yüzdeye sıkıştırınca merkez 24 saat açık olduğu için
gece saatleri paydayı şişirip oranı sürekli düşük gösterirdi. Yanlış bir
sayı, sayı olmamasından kötüdür. Yerine **Kapalı cihaz** (bakımda + pasif)
koydum — bu hem doğru hem de yöneticinin iş yapabileceği bir bilgi.

**Mobilde bir düzeltme:** karar düğmeleri ilk halde alt alta kayıyordu,
"Reddet" tek başına bir satır kaplıyordu. 559 px altında rozet kendi
satırına alındı, iki düğme yan yana ve tam genişlikte. Başparmakla
kullanılan bir ekranda bu fark büyük.

Doğrulama: masaüstü ve 375 px, yatay taşma yok. Dört durumda gerçek
kayıtlarla bakıldı (bekleyen grup + not, bekleyen tek kişi, onaylı,
gerekçeli ret). **Onayla** uçtan uca denendi: `#13 onaylandı` mesajı geldi,
bekleyen sayısı 4'ten 3'e düştü, kart karar bekleyenler listesinden çıktı.
Deneme hesapları silindi, bakıma aldığım PC-07 geri açıldı.
**235/235 test geçiyor.**

Kalan: Cihazlar, Takvim, Duyurular, Galeri yönetimi, Geri bildirimler,
Ana sayfa, Galeri, Giriş.

---

### 33 — 26.11.2026 · Ana sayfa aktarıldı

Tek bileşen, üç farklı ekran: profili eksik öğrenci, randevusu olan
öğrenci, yönetici. Üçü de gerçek hesaplarla görüldü.

**Duyuru kutuları değişti — ve bu sadece ana sayfayı ilgilendirmiyor.**
`x-announcement-list` her duyuruyu kehribar bir uyarı kutusu olarak
çiziyordu. Üç sorun vardı: palete yabancıydı, üç duyuru yan yana gelince
sayfa alarm paneline dönüyordu, ve "bilgi" ile "uyarı" ayrımı kayboluyordu
— her şey aynı tonda bağırınca hiçbiri duyulmuyor. Artık tek bir panel,
duyurular onun içinde satır. Bileşen randevu ekranında da kullanıldığı
için orası da düzeldi.

**Kahraman kart** (`.hero`): lacivert degrade, üstte gold etiket, altında
büyük başlık. Öğrencide yaklaşan randevu (tarih, saat, cihaz, "4 gün sonra
başlıyor"), yöneticide bekleyen talep sayısı. Yöneticinin kartı **yalnızca
bekleyen talep varken** çıkıyor; sıfırken ekranı boşuna doldurmuyor.

**Profil eksikse** gold kenarlı bir "yapılacak iş" kartı çıkıyor. Metin
sebebi de söylüyor: hangi bilgiler gerekiyor ve ne kadar süreceği.

**İki test kırıldı, ikisi de metin yüzünden.** "Yaklaşan randevun yok" ve
"profilini tamamlaman gerekiyor" ifadelerini değiştirdim; testler bunlara
bakıyordu. Testleri güncelledim ama aynı zamanda **sağlamlaştırdım**:
artık metnin yanında bir de hedef bağlantıyı (`route('profile.complete')`)
kontrol ediyorlar. Metin bir daha değişse bile yönlendirmenin varlığı
korunuyor. Üstüne testin başına neyi koruduğunu yazan bir açıklama koydum.

**235/235 test geçiyor.** Deneme hesapları ve duyurusu silindi.

Kalan: Cihazlar, Takvim, Duyurular, Galeri yönetimi, Geri bildirimler,
Galeri, Giriş.

---

### 34 — 26.11.2026 · Tasarım v2 (mockup)

Geri bildirim: "tasarım dili güzel ama şekiller hoşuma gitmedi, saatler
çok kötü, ekran boş görünüyor." Üçüne birden cevap:
**`tasarim/mockup-v2.html`** (v1 karşılaştırma için duruyor).

**1 — Saatler: günün silueti.** 24 birbirinin aynı kutu yerine her saat
dikey bir sütun; doluluk alttan yukarı doluyor. Gün artık bir eğri
oluşturuyor, merkezin ne zaman yoğunlaştığı tek bakışta görülüyor. Gün
ayrıca **Gece / Sabah / Öğleden sonra / Akşam** diye dört bloğa ayrıldı —
duvar değil, yapısı olan bir şey. Geniş ekranda iki blok yan yana.

Çizerken bir hata yapıp düzelttim: ilk halde saat rakamı doğrudan dolgunun
üstündeydi. Dolgu yükselince rakam okunmaz oluyordu — 10/10 dolu bir
saatte kırmızı zemin üzerine lacivert rakam. Sütunu **iki parçaya** böldüm:
üstte gösterge, altta kendi düz zeminine oturan etiket şeridi. Gösterge
tamamen görsel, etiket her zaman net.

**2 — Boşluk: iki kolon.** v1 tek kolondu, 1280 px'de sayfanın sağı
bomboştu. Artık solda seçimler, sağda **yapışkan "Seçimin" paneli**: özet,
süre/cihaz/kişi satırları, kural onayı ve gönder düğmesi. Hem boşluk
doluyor hem özet kaydırırken hep görünür kalıyor. Dar ekranda alta iniyor.

Ana sayfada da sağa **"Merkez şu an"** paneli geldi: açık mı, kaç bilgisayar
boş, PlayStation durumu, ilk tamamen boş saat. Boşluğu süsle değil
**bilgiyle** doldurmak — gerçekten işe yarayan rakamlar.

**3 — Şekiller.** Her şeyin aynı yarıçapta çerçeveli kutu olması "hazır
şablon" hissi veriyordu. Yarıçapa hiyerarşi geldi (6 / 9 / 14 / 22 px:
küçük parça küçük, büyük yüzey büyük), çerçeveler `border` yerine
`inset box-shadow`'a döndü (yerleşimi kaydırmıyor), bölüm başlıkları kart
olmaktan çıkıp numaralı etikete dönüştü. Bir de bir imza: **kesik köşe**
motifi, yalnızca kahraman kartta ve ana düğmede.

**Mobilde gerçek bir hata yakalandı.** 390 px'te içerik 414 pikselde
kalıp kırpılıyordu. Sebep grid'in klasik tuzağı: bir grid kolonunun
varsayılan alt sınırı `min-width:auto`, yani içeriğin min-content
genişliği. Gün şeridi 7 × 54 px istediği için kolon küçülmüyordu.
`minmax(0,1fr)` + `min-width:0` ile çözüldü. Not: sayfa yatay kaymadığı
için `scrollWidth` kontrolü bunu **yakalayamadı** — içerik taşmıyor,
kırpılıyordu. Bu tür hatayı bulmanın yolu elemanların genişliğini tek tek
ölçmek.

Henüz uygulamaya aktarılmadı; v1 ile karşılaştırılıp karar verilecek.

**Sonuç: v2 reddedildi.** "Kutulu tasarım iyiydi ama çok basic duruyordu."
Silüet fikri değil, kutuların terk edilmesi yanlıştı.

---

### 35 — 26.11.2026 · Tasarım v3 (seçilen yön)

**`tasarim/mockup-v3.html`** — v1'in kutuları + v2'nin iki kolonu +
kutuların içini dolduran detaylar. Üç dosya da duruyor (v1 / v2 / v3).

Ders: "basic duruyor" kutuların suçu değildi. Kutu beyaz bir dikdörtgendi,
içinde küçük bir çubuk vardı, hepsi aynı ağırlıktaydı. Yapı doğruydu,
**işçilik eksikti**. v2'de yapıyı değiştirerek çözmeye çalışmak yanlış
teşhisti.

Kutuya eklenen üç şey:

1. **Doluluk pim pim.** 10 bilgisayar varsa 10 küçük bölme; dolu olanlar
   renkli. Soyut bir yüzde değil, tek tek cihazlar. Ürüne özgü bir detay —
   genel bir ilerleme çubuğu her yerde olabilir, bu sadece burada olur.
2. **Katman.** Izgara alanı çukurda (koyu zemin + iç gölge), kutular onun
   üzerinde duruyor. Düz beyaz üzerinde düz beyaz değil. Geçmiş saatler
   çukur zemine gömülüyor — solmuş kopya değil, geri çekiliyorlar.
3. **Tipografik hiyerarşi.** Başlangıç saati büyük ve koyu, bitiş küçük ve
   soluk (`20–21`). 24 kutuda iki sayının aynı ağırlıkta olması görsel
   gürültüydü; seçilen şey başlangıç saati, vurgu da onda.

Ayrıca: şu anki saatte gold nokta, gün şeridi + tarih satırı + kutular tek
yüzeyde birleşti (v1'de üçü ayrı karttı), seçili kutu lacivert dolgu +
gold alt kenar + gold pimler, BAŞ/BİT rozeti kutunun içinde (dışarıdayken
üstteki satıra giriyordu).

Masaüstü 1280 ve 390 px doğrulandı, taşma yok.

---

### 36 — 26.11.2026 · v3 tasarımı uygulamaya aktarıldı

Mockup'taki v3 artık gerçek `/randevu` ekranı. Değişen dosyalar:
`resources/views/livewire/reservations/create.blade.php`,
`resources/css/app.css` (`.esp` katmanı),
`app/Livewire/Reservations/Create.php` (kutuya üç yeni veri alanı).

**Saat kutusu.** `.slot` yerine `.hr`. Kutudaki pimlerin her biri bir
cihaz: `$tile['total']` kadar bölme, `$tile['busy']` kadarı dolu rengiyle.
Yüzdelik çubuk gitti — "10 bilgisayardan 6'sı dolu" cümlesini kutu artık
doğrudan gösteriyor. Saat `from`/`to` olarak ayrı geliyor: başlangıç
büyük ve koyu, bitiş küçük ve soluk. `isNow` ile içinde bulunulan saatte
gold nokta var (seçilemez, ama "günün neresindeyim" sorusunu yanıtlıyor).

**Katman.** Gün şeridi + tarih satırı + ızgara tek yüzeyde (`.board`).
Izgara çukurda (`--esp-sunken` + iç gölge), kutular onun üzerinde. Geçmiş
saatler solmuş kopya değil: zemine gömülüyorlar.

**İki kolon ve sağ panel.** Sağda `Seçimin` paneli: aralık, tarih,
süre/cihaz/kişi satırları, kural onayı ve gönder düğmesi. Önceden bunlar
üç ayrı yerdeydi (dipte yapışkan özet şeridi, onun üstünde ayrı onay
kutusu). Geniş ekranda panel yapışkan, yani saat seçerken özet gözden
kaybolmuyor.

**Adım numaraları.** 1 Cihaz ve kişi · 2 Gün ve saat · 3 Yanındakiler.
"Not" numara almıyor: numara "bunu atlayamazsın" demek, not isteğe bağlı.

**`@media` değil `@container`.** Bu ekranın kırılma noktaları artık
*içerik alanının* genişliğine bakıyor, ekranınkine değil. Sebep: yan menü
açık/kapalıyken içerik alanı ~250px değişiyor, ayrıca sağ kolon açılınca
ana kolon 324px daralıyor. Medya sorgusu bu iki durumda da yanlış cevap
veriyordu. Kap: kök `div`'deki `.esp--cq`.

Eşikler (kap genişliği): 480 → 4 sütun, 700 → 5, 900 → 6, **940 → iki
kolon**, 1240 → 8. 940 eşiği keyfi değil: 1366px'lik bir ekranda (lab
bilgisayarlarının tipik genişliği) içerik alanı 1031px oluyor. İlk
denemede eşik 1040'tı ve tam o ekran tek kolonda kalıyordu — yani
öğrencinin gönder düğmesini görmek için sayfanın dibine inmesi
gerekiyordu.

**Doğrulama.** Oturum açamadığım için bileşeni gerçek verilerle HTML'e
döküp (geçici bir test, iş bitince silindi) 1400 / 1366 / 1250 / 820 / 390
px'te ölçtüm: taşma yok, seçili kutu `rgb(11,27,58)`, pimler
`rgb(212,175,55)`. 235/235 test geçiyor.

**Silinen CSS:** `.console`, `.slot*`, `.daybreak`, `.submitbar`,
`.consent*`, `.btn-ghost`. Hiçbiri başka ekranda kullanılmıyordu.

---

### 37 — 02.12.2026 · Kapı: giriş, kayıt, şifre ve profil ekranları

Öğrencinin yolu **kayıt → doğrulama → profil tamamla → randevu**. Dördüncü
adım yeni tasarımdaydı, ilk üçü hazır şablonun kendisiydi: 384 px'lik
ortalanmış beyaz bir kolon, hangi sitede olduğunu söylemiyordu. Artık
hepsi aynı dili konuşuyor.

**Tek kabuk, yedi ekran.** `resources/views/layouts/auth/simple.blade.php`
iki kolonlu "kapı"yı kuruyor; giriş, kayıt, şifremi unuttum, şifre
sıfırlama, şifre onayı, iki adımlı doğrulama ve e-posta doğrulama ekranları
bu kabuktan geçiyor. Ekran dosyalarında yalnızca form alanları kaldı.

**Sol pano gerçek bilgi taşıyor.** Hazır şablonda burada Laravel'in rastgele
ilham sözü vardı. Yerine merkezin kendi verisi geldi: bugün açık mı, hangi
saatler arası, kaç bilgisayar ve kaç PlayStation var
(`resources/views/components/auth-brand.blade.php`). Kapıdaki öğrencinin
ilk sorusu bu. İki sorgu açıyor, önbelleğe almadık: `CACHE_STORE=database`
olduğu için önbellek de bir sorgu, kazanç yok. `rescue()` ile sarılı —
tablo veya satır eksikse pano sessizce yalnızca kimliği gösteriyor, giriş
ekranı veri yüzünden patlamıyor. `0–24` aralığı "00.00 – 24.00" diye
yazılınca saat aralığı gibi okunduğu için "Tüm gün açık" yazıyor.

**Ödünç alınan sözlük.** Yeni bileşen uydurmak yerine `/randevu`'nun
sözlüğü kullanıldı: gönder düğmesi aynı `.go` (kesik köşeli), KVKK onayı
aynı `.rule` kutusu, profil formu aynı `.panel`. Gold yine yalnızca işaret:
bağlantıların altı, odak halkası, logo karesi. Tek yeni şey `.au` yerleşimi.

**Ölçü birimi ekran, kap değil.** `/randevu`'da `@container` kullanmıştık
çünkü yan menü içerik alanını değiştiriyordu. Kapıda yan menü yok, sayfanın
tamamı bu — `@media (min-width: 900px)` yeterli. Dar ekranda lacivert pano
ince bir şeride iniyor; öğrencilerin çoğu telefonla giriyor, kimlik orada
da kalmalı.

**İki tuzak.** (1) Izgara önce `<body>` üzerindeydi; `@persist` ile gelen
toast bloğu da body'nin çocuğu olduğu için grid'in ikinci satırı oluyor ve
panoyu 649 px'e sıkıştırıyordu — yerleşim ayrı bir sarmalayıcıya alındı.
(2) Dar ekranda `grid-template-rows` belirtilmeyince `min-height: 100svh`
iki satırı birden büyütüyor, lacivert şerit 190 px oluyordu;
`auto minmax(0, 1fr)` ile artan yükseklik forma verildi.

**Kayıt ekranında eksik olan bilgi.** Üniversite alan adı kısıtı yalnızca
e-posta alanının placeholder'ında gizliydi; öğrenci kişisel adresiyle
deneyip hata alıyordu. Artık başlığın altında yazıyor (`.env`'de
`ALLOWED_EMAIL_DOMAINS` boşsa cümle görünmüyor). KVKK bağlantısı da
`<label>`'ın dışına alındı: etiketin içindeki bağlantıya tıklamak hem
sayfayı açıyor hem kutuyu işaretliyordu.

**Doğrulama ekranı.** Kayıttan sonraki duvar burası — öğrenci burada ne
yapacağını bilmezse sistemi bırakıp gidiyor. Adres açıkça yazıyor, spam
uyarısı var, "yeniden gönder" ile "çıkış yap" ayrı ağırlıkta.

**Profil tamamla.** `.panel` + alt şerit. Şeritte "2/5 alan dolu — hepsi
zorunlu" yazıyor: "daha ne kaldı" sorusunun cevabı, kaydet düğmesinin
yanında. Sayım Blade'de yapılıyor, bileşende değil — bu bir görünüm
sorusu, kaydın geçerliliğine `save()` içindeki doğrulama karar veriyor.

**Doğrulama.** Giriş, kayıt, şifremi unuttum ve şifre sıfırlama herkese
açık olduğu için doğrudan tarayıcıda ölçüldü: 1024 ve 375 px, taşma yok,
pano tam yükseklikte. Oturum isteyen ikisi (e-posta doğrulama, profil
tamamla) geçici bir testle HTML'e döküldü, bakıldı, test silindi. Koyu tema
de kontrol edildi. 235/235 test geçiyor.

**Açık kalan.** Profil ekranının Livewire tarafı (kaydet akışı, kaydediliyor
durumu) oturumlu tarayıcıda denenmedi. `layouts/auth/card.blade.php` ve
`split.blade.php` artık hiçbir yerden çağrılmıyor — şablondan kalma.

---

### 38 — 02.12.2026 · Panel ekranları ve galeri

Cihazlar, takvim, duyurular, geri bildirimler, galeri yönetimi ve
öğrencinin gördüğü galeri. Bununla birlikte 23 ekranın tamamı aynı
tasarım dilinde.

Hepsi `.panel` iskeletini paylaşıyor (başlık şeridi · gövde · alt şerit).
Ekrana özel olan yalnızca gövdedeki satır biçimi — yeni bir bileşen dili
kurulmadı, `/randevu`'nun sözlüğü genişletildi.

**Cihazlar: tablo gitti.** Tabloda her sütun eşit önemdeydi; oysa bu
ekranda sorulan tek soru "hangi makine kapalı". Artık kutu ızgarası: sol
kenar rengi durumu söylüyor, kutunun tamamı tıklanabilir (hedef küçük bir
"Durumu değiştir" bağlantısı değil). İlk denemede her kutuda durum rozeti
vardı — on yeşil rozet, önemli olan iki turuncuyu bastırıyordu. **Aktif
cihazda rozet kaldırıldı:** "sorunsuz" zaten sol kenarın rengi ve rozetin
yokluğu. Üstte üç sayı kutusu var, "Kapalı" olanı yalnızca sıfırdan
büyükse vurgulanıyor.

Yan fayda: eski tablo 375 px'te 529 px'e çıkıp son sütunu kırpıyordu,
mobilde "Durumu değiştir" düğmesine ulaşılamıyordu. Izgarada o sorun
yapısal olarak yok.

**Takvim: haftanın şekli görünüyor.** Her günün açık aralığı 24 saatlik
bir şeritte çiziliyor. Yedi satırı okumadan "cumartesi erken kapanıyor,
pazar kapalı" görülüyor; sayılar yine seçimlerde. Şeridin doğru olması
için saat seçimleri `wire:model.live` yapıldı — ertelenmiş `wire:model`
ile şerit kaydedilene kadar eski aralığı gösteriyordu, yani ekranda yalan
duruyordu. Haftada bir dokunulan bir ekran için kabul edilebilir maliyet.

**Duyurular: kutu yığını yerine tek panel.** Her duyuru ayrı çerçeveli bir
karttı. Şimdi tek panelde satırlar; nokta yayında olup olmadığını
söylüyor. Rozet kaldırıldı çünkü `publishState()` bir cümle döndürüyor
("Yayında · 25.10.2026 tarihine kadar") ve bu bir rozete sığmıyor — cümle
alt satıra, meta bilgisinin yanına alındı.

**Geri bildirimler: puan pimi.** Saat kutusundaki pimlerin aynısı, beş
bölme. Sayı da yanında: pim bakışı hızlandırıyor, sayı kesin değeri
veriyor. Açılır filtre listesi yerine randevular ekranındaki cipler
kullanıldı; bunun için bileşene `hiddenCount` ve `allCount` eklendi, artık
hangi kutuda kaç kayıt olduğu tıklamadan görülüyor.

**Galeri (yönetim).** Yayında olmayan fotoğraf soluk değil **gri**:
solukluğu "yükleniyor" diye okuyan oluyordu, renksizlik "yayında değil"
demeye daha yakın. Sıralama okları kare simge düğmesi (`.iconbtn`),
gizle/sil metin düğmesi — farklı ağırlıktaki eylemler farklı biçimde.

**Galeri (öğrenci).** Aynı kutu, eylemsiz.

**Eklenen CSS:** `.fleet`/`.rig`, `.wk*`, `.blk`, `.ann__*` eklentileri,
`.rate`/`.fb*`/`.tag`, `.shots`/`.shot`/`.iconbtn`, `.panel__body`.

**Doğrulama.** Altı ekran geçici bir testle gerçekçi verilerle HTML'e
döküldü (10 cihaz, biri bakımda biri pasif; haftalık saatler; iki kapanış;
iki duyuru; dört geri bildirim; üç fotoğraf), 1024 ve 375 px'te ölçüldü:
taşma yok. Test ve dökümler silindi. 235/235 test geçiyor.

**Bilinen döküm artefaktı:** JS çalışmayan statik dökümde Livewire
alanları boş görünüyor (saat seçimleri "00:00", tarih alanları boş,
`wire:loading` metinleri hep açık). Gerçek sayfada Livewire bunları
dolduruyor; bu bir hata değil, dökümün sınırı.

---

### 39 — 02.12.2026 · Ayar ekranları — tasarım borcu kapandı

Profil, güvenlik, görünüm, hesap silme ve kurtarma kodları. Bununla
birlikte uygulamanın **23 ekranının tamamı** aynı tasarım dilinde; hazır
şablondan kalan görünüm hiçbir yerde kalmadı.

**İkinci dikey menü kaldırıldı.** Ayar sayfalarının içinde 220 px'lik bir
`flux:navlist` vardı. Solda zaten uygulamanın kendi menüsü duruyor; sayfa
içinde ikinci bir dikey menü hem 1366 px'lik ekranda yer yiyordu hem
"hangi menüdeyim" sorusunu doğuruyordu. Üç kardeş sayfadan biri açık —
bunun adı sekmedir, öyle yapıldı (`.tabs` / `.tab`, `aria-current="page"`).

**Her bölüm bir panel.** Şifre, iki adımlı doğrulama, passkey'ler, hesap
silme: hepsi `.panel` (başlık şeridi · gövde · alt şerit), yani randevu ve
panel ekranlarıyla aynı iskelet. Kaydet düğmeleri alt şeritte, yanlarında
ne işe yaradığını söyleyen bir satırla.

**Hesap silme kendi panelinde, kırmızı kenarlı.** Aynı sayfadaki "Kaydet"
ile aynı ağırlıkta durmamalı; renk burada uyarı değil sınır işareti.
Metne "geçmiş randevuların ve değerlendirmelerin silinir" eklendi — ne
gittiğini bilmeden silinen hesap geri gelmiyor.

**İki küçük bilgi eklendi.**
- Görünüm sayfası artık tercihin **tarayıcıda** saklandığını söylüyor
  (localStorage). Başka bir cihazdan girince varsayılan tema geliyor;
  bunu yazmak "ayarım kayboldu" sorusunu baştan kesiyor.
- Profil sayfasından `profil-tamamla` ekranına köprü kondu. Ayarlar yalnız
  ad ve e-posta düzenliyor; öğrenci numarası, telefon, fakülte ve bölüm
  randevu akışındaki ekranda. Bunu bilmeyen öğrenci telefonunu
  değiştireceği yeri bulamıyordu.

**Kurtarma kodları kendi çerçevesini bıraktı**: iki adımlı doğrulama
panelinin bir alt bölümü (`.panel__sub`), çünkü ikisi tek konu. Kodlar eşit
genişlikli yüzde (`.codes`) — bu metin okunmak için değil kopyalanmak için.

**Dokunulmayan yer:** 2FA kurulum penceresi (QR, doğrulama kodu, elle giriş
anahtarı) ve passkey silme penceresi. İkisi de kendi düzenine sahip
diyaloglar, olduğu gibi bırakıldı.

**Eklenen CSS:** `.tabs`/`.tab`, `.panel--danger`, `.panel__sub`,
`.panel__text`, `.panel__acts`, `.codes`, `.lrow*`.

**Test bir hatayı yakaladı.** Passkey listesi boşken "Henüz passkey
eklenmemiş" başlığını düşürmüştüm; `SecurityTest` bunu arıyordu ve
kırmızıya düştü. Başlık geri kondu — boş durum "burada bir şey yok"
demeden sadece öneri veriyordu.

**Doğrulama.** Üç ayar sayfası ve doğrulanmamış e-posta hali geçici bir
testle HTML'e döküldü, bakıldı, test silindi. 235/235 test geçiyor.

---

### 40 — 03.12.2026 · Moderatör rolü ve yetki tablosu

Panelin tek bir "personel" kavramı vardı: yönetici ile süper yönetici
arasındaki tek fark cihaz silmekti. Artık dört rol var ve aralarındaki
sınır koda yazıldı.

**Yetki veritabanında değil kodda.** `roles` / `privileges` tabloları
tartışıldı, enum tercih edildi. Gerekçe: dört rol sabit, tek geliştirici
var, dağıtımı da o yapıyor — tablonun verdiği "çalışma zamanında
değiştirilebilirlik" burada kullanılmayacak bir özellik. Buna karşılık
tablo üç bedel getiriyordu: (1) yetki adları string olduğu için yazım
hatası sessizce yetki kapatır, enum'da PHP anında durur; (2) 235 testin
her birine rol/yetki satırlarını kuracak bir seeder borcu çıkar;
(3) yeni özellik eklerken canlı veritabanında migration çalıştırmayı
unutmak, özelliği kodda var ama erişilemez bırakır. Üçünün de ortak
yanı sessiz başarısızlık olması.

İleride kişiye özel istisna gerekirse (`şu moderatör galeriye de
dokunsun`) küçük bir `user_abilities` tablosu **eklemeli** olarak
gelebilir; bugün kurup kullanmamak yerine gerektiğinde kurulacak.

**İki enum, iki ayrı iş.** `Ability` sözlük — sistemde neler yapılabilir.
`UserRole::abilities()` tablo — hangi rol hangisini yapabilir. Tablonun
kopyası başka hiçbir yerde yok.

Admin ve süper admin alt rolü yayarak tanımlandı:

```php
self::Admin => [...self::Moderator->abilities(), Ability::ManageGallery, ...]
```

Böylece "yönetici = moderatör + fazlası" kuralı kodun kendisinde zorunlu.
Elle tekrar yazılsaydı moderatöre eklenen bir yetki yöneticide
unutulabilir, yönetici kendi astından az şey yapabilir hale gelirdi.
Süper admin `Ability::cases()` — yeni yetkiyi ona eklemeyi unutmak
imkânsız.

**Tek yetki kapısı:** `User::hasAbility()`. `is_active` kontrolü bilerek
orada; askıya alınmış personelin yalnızca panel girişini kapatmak
yetmez, arka kapıdan gelen Livewire çağrısı da yetkisiz kalmalı.

**Odünç kapı bulundu.** Duyurular, takvim, geri bildirim ve galeri
ekranları yetki için `authorize('viewAny', Reservation::class)`
çağırıyordu — yani "personel misin". Randevu ekranının kapısını başka
dört ekran için kullanmak, dördünün de aynı anda açılıp kapanması
demekti. Galeri moderatöre kapanınca bu ortaya çıktı; her ekran kendi
yetkisine bağlandı.

**Kullanıcı yönetimi ekranı** (`/panel/kullanicilar`). Ekip ve öğrenci
sekmeleri, ad/e-posta/numara araması, satır içinde rol seçimi ve askıya
alma. Tüm kurallar tek soruya indirgendi: *aktör hedefin rolünü
atayabiliyor mu?* Cevap `assignableRoles()`'tan geliyor, yani yetki
tablosundan türetiliyor. Doğal sonuçları: yönetici başka bir yöneticiye
dokunamıyor; rol atama iki taraflı denetleniyor, yani yönetici
moderatörü kendi seviyesine çıkaramıyor; kimse kendi rolünü
değiştiremiyor veya kendini askıya alamıyor — son süper admin sistemi
kilitleyemesin diye.

Süper admin listesinde `SuperAdmin` **yok**: ikinci bir süper admin
`.env` üzerinden yapılan bilinçli bir kurulum adımı, panelden tek
tıkla verilecek bir şey değil.

**PlayStation düğmesi artık envanterden geliyor.** Randevu ekranındaki
tür listesi blade içinde sabit yazılıydı; merkezde randevuya açık tek
bir konsol olmasa bile düğme görünüyor, öğrenci tıklayıp boş takvimle
karşılaşıyordu. Hata vermiyordu, sadece anlamsızdı. Ayrı bir "konsol
açık mı" ayarı eklenmedi — tek doğru kaynak cihazın kendi durumu.
Yönetici konsolu `Pasif` yapınca seçenek kayboluyor, `Aktif` yapınca
geri geliyor. İkinci bir ayar olsaydı iki yerden kapatılabilen,
dolayısıyla "neden görünmüyor" diye iki yere bakılması gereken bir
şey olurdu. Seçili tür kapanmışsa ekran açılırken açık türe geçiyor;
hiçbiri açık değilse bunu yazan bir uyarı çıkıyor.

**Testler 235 → 277.** Üç yeni dosya: `RolePermissionTest` tabloyu
sabitliyor (bir ✓ yanlış role kayarsa kırmızı), `ModeratorAccessTest`
tablonun ekranlara yansıdığını HTTP seviyesinden ölçüyor,
`DeviceAvailabilityScreenTest` tür düğmelerini. Mevcut 235 test hiç
değişmeden geçti — moderatör **altına** eklendiği, yöneticiden yetki
alınmadığı için.

**Doğrulama.** Beş ekran geçici bir testle HTML'e döküldü, 800 px ve
375 px'te bakıldı, test silindi. İki düzeltme çıktı: "Askıya al" dar
satırda iki satıra bölünüyordu (`white-space: nowrap`), ve 680 px
altında açılır liste ile düğme birbirini eziyordu (eylemler satırın
altına indi).

**Bekleyen karar kapandı:** randevudaki tüm öğrenci bilgileri — telefon
ve öğrenci numarası dahil — üç personel rolünün hepsine açık. KVKK
aydınlatma metninde "verilerinize kimler erişir" satırı moderatörleri
de kapsamalı.

**Henüz yok, sırada:** haftalık çalışma saati bildirme akışı, temel
ayarlar ekranı (footer, iletişim), merkez ana şalteri. Üçü de yetki
tablosunda yerini aldı (`ManageCalendar`, `ManageSettings`,
`ToggleCenter`), ekranları yazılmadı.

---

### 41 — 04.12.2026 · Merkez ana şalteri ve sistem ayarları ekranı

40. kayıttaki "henüz yok" listesinden ikisi yazıldı. Üçüncüsü —
haftalık çalışma saati bildirme — **zaten yazılmıştı**: Takvim
ekranındaki `saveHours()` yedi günün açılış/kapanış saatini
kaydediyor. Listeye yanlış girmiş; açık kalan asıl soru aşağıda.

**Ana şalter: ayrı bir ayar değil, tek bir kontrol noktası.**
`settings.reservations_open` okunuyor ve `AvailabilityService::openHours()`
içinde tek bir yerde soruluyor:

```php
if (! $this->centerIsOpen()) {
    return $this->openHoursCache[$date] = [];
}
```

Bir satır, ama buraya konduğu için bütün sisteme yayılıyor: öğrencinin
saat tahtası boşalıyor, gün şeridi `closed` gösteriyor, servis talebi
reddediyor, raporlar kapalı günü dolu saymıyor. Her ekranda ayrı ayrı
"kapalı mı" diye sormak gerekmedi — ve gerekmediği için bir ekranda
unutulma ihtimali de yok.

**Şalter kapanışın yerini almıyor.** Kapanışın (`calendar_blocks`)
tarihi, sebebi ve iptal ettiği randevuları var; şalterin hiçbiri yok.
Şalter **onaylanmış randevuları iptal etmiyor** — etseydi "bir dakika
kapatıp açayım" diyen biri bütün haftayı silerdi. Randevu kaldırmak
öğrenciye sebep yazmayı ve mail göndermeyi gerektiriyor; o iş
kapanışın.

Şalter Takvim ekranında, Ayarlar'da değil: `center.toggle` yetkisi
moderatörde, `settings.manage` yalnızca süper adminde. Aynı tabloda
durmaları aynı ekranda durmaları için sebep değil.

Hata mesajı da ayrı: `centerNotAcceptingRequests()`. "Şu gün şu saat
kapalı" demek başka bir saat denemeye davet eder, burada denenecek
saat yok.

**Ayarlar ekranı: var olan ama erişilemeyen beş değer.** Kota, en
kısa/en uzun süre, iptal süresi ve talep düşme süresi baştan beri
`settings` tablosundaydı — hiçbir ekrandan değiştirilemiyordu.
Ayarı koda gömüp "sonra bakarız" demekle veritabanına koyup ekranını
yazmamak aynı yere çıkıyor. İletişim bilgileri (e-posta, telefon,
Instagram, adres, footer notu) de buraya eklendi ve aydınlatma
metninin altında `<x-contact-footer />` ile görünüyor; boş bırakılan
alan hiç çizilmiyor.

Ekranda gösterilecek anahtarların listesi bileşenin kendi `RULES`
dizisinden geliyor, tablonun tamamından değil. Tabloya ileride
eklenecek ve gösterilmemesi gereken bir anahtar (ana şalter gibi)
kendiliğinden ekranda belirmiyor.

**İki sessiz hata kapatıldı.**

`Setting::put()` `where()->update()` kullanıyordu: anahtar tabloda
yoksa sıfır satır günceller ve **hata vermez**. Yeni bir ayar ekleyip
canlıda seeder'ı çalıştırmayı unutmak, "kaydedildi" diyen ama hiçbir
şey kaydetmeyen bir ekran demekti. Artık yoksa oluşturuyor.

`SettingSeeder` `updateOrCreate` ile her çalıştığında bütün değerleri
varsayılana döndürüyordu. Deploy sırasında `db:seed` çalıştırmak,
yöneticinin panelden kapattığı merkezi sessizce geri açardı. Artık
var olan satırın yalnızca etiket/grup/tip bilgisi güncelleniyor,
**değer yöneticiye ait**.

**Bir testin sihirli sayısı düzeltildi.** `test_gun_seridi_sabit_sayida_sorgu_atar`
"tam 4 sorgu" diyordu; şalter sabit maliyetli bir kaynak eklediği için
5'e çıktı ve test kırıldı. Ölçmek istediği şey sayı değil, sayının gün
sayısından bağımsız olmasıydı — artık 1 gün ile 7 günü karşılaştırıyor.
Sihirli sayı, testin ölçtüğü davranışın kendisi değildi.

**Testler 276 → 304.** `CenterToggleTest` (10) şalterin davranışını,
`SystemSettingsScreenTest` (13) ekranı ve doğrulamayı sabitliyor;
`ModeratorAccessTest` süper admine özel ekran listesiyle genişledi.

**Menüdeki isim çakışması.** Panel ayarları için `Ayarlar` yazılmıştı;
kullanıcı menüsünde zaten `Settings → Ayarlar` var. Menüde iki farklı
yere giden aynı ad olacaktı, panel tarafı **Sistem ayarları** oldu.

**Doğrulama notu.** Ekranlar geçici bir testle HTML'e dökülüp
tarayıcıda 1100 px ve 375 px'te incelendi. Dökümde `wire:model` bağlı
input ve select'ler **boş görünüyor** — Livewire değerleri sunucuda
değil tarayıcıda yazıyor ve statik dosyada Livewire çalışmıyor. Mevcut
Takvim ekranının tarih alanı da aynı şekilde boş çıkıyor; yani bu bir
hata değil, yöntemin sınırı. Yerleşim ve metin bu yolla doğrulanır,
alan değerleri doğrulanamaz.

**Açık kalan karar — çalışma saatleri haftaya özel mi?**
Bugünkü ekran *kalıcı* haftalık kural tutuyor: "her Pazartesi 09–23".
İstenen "hafta başında çalışma saati seçme" ise ikisinden biri olabilir:
(a) her hafta aynı ekranı açıp kuralı güncellemek — sıfır iş, ama geçmiş
tutulmaz ve değişiklik bütün geleceği etkiler; (b) haftaya özel kayıt
(`week_starts_on` taşıyan yeni tablo) — geçmiş kalır, "bu hafta
böyleydi" sorusu cevaplanır, pazartesi hatırlatması yazılabilir.
Karar verilmedi, kod yazılmadı. **→ 42'de (b) seçildi.**

---

### 42 — 05.12.2026 · Nöbet çizelgesi: boş saat beyanı, otomatik dağıtım, takas

41'de açık bırakılan karar verildi ve (b) yapıldı: çalışma saatleri
haftaya özel. Gerekçesi Aydın'ın anlattığı gerçek durumdan geliyor —
**merkezde çalışan herkes öğrenci.** Kimse her saat müsait değil, ders
programı da her hafta aynı değil. Kalıcı bir "her Pazartesi 09–23"
kuralı kimin geleceğini söylemiyor; söylediği tek şey kapının o saatte
açık *olabileceği*.

Akış şöyle: hafta başında herkes o haftaki boş saatlerini işaretler,
sistem kimsenin müsait olmadığı saatleri çıkarır, kalan saatleri boş
olduğunu söyleyenlere **sorumluluk** olarak dağıtır, nöbetçilere
bildirim gider ve ortaya çıkan çizelge bütün ekibin ekranında görünür.

**Katmanlı saat hesabı.** Randevu saatleri artık dört kapıdan geçiyor
ve hepsi tek yerde, `AvailabilityService::openHours()` içinde
çözülüyor:

```
ana şalter → haftalık çalışma saatleri → nöbet çizelgesi → kapanışlar
```

Her katman **yalnızca daraltır**, hiçbiri genişletmez. Bu kural
olmasaydı "çizelge açık diyor ama takvim kapalı diyor" durumunda hangi
cevabın doğru olduğu belirsiz kalırdı. Yeni katman (`staffedHours()`)
`null` döndürebiliyor: o günü kapsayan **yayınlanmış** hafta yoksa
çizelge hiç konuşmuyor ve eski düzen aynen işliyor. Bu bilinçli bir
emniyet — çizelge yazılmadığı hafta merkez kapanmıyor.

**Taslak / yayın ayrımı.** `WorkWeekStatus`: *Toplanıyor → Taslak →
Yayında*. Randevu saatlerini **yalnızca yayınlanmış** hafta daraltıyor.
Cron pazar 18:00'de taslağı hazırlıyor, yayınlamıyor; yayınlama
yöneticinin işi. Makine yayınlasaydı formu doldurmayı unutan iki kişi
yüzünden merkez yarım gün randevuya kapanırdı ve bunu kimse fark
etmeden önce öğrenciler saatleri boş görürdü.

**Dağıtım algoritması — asıl mesele sıra.** Haftayı pazartesiden pazara
yürüyüp her saati "o ana kadar en az nöbeti olana" vermek sezgisel ama
bozuk: Pazartesi 14:00'te üç kişi boşken birini seçersin, Perşembe
09:00'a geldiğinde o saatte *yalnızca* o kişi boştur — ama zaten
yüklenmiştir. Yine de vermek zorundasın, başka aday yok.

Çözüm, saatleri **aday sayısına göre artan** sıralamak: önce seçeneği
olmayan saatler dağıtılır, yükleri sayılır, sonra esnek saatler kalan
boşlukları dengeleyecek şekilde yerleşir. Aynı veri, aynı kod, çok daha
dengeli çizelge — tek fark hangi sırayla yürüdüğü. Eşitlik bozulurken
sırasıyla (1) en az nöbeti olan, (2) bitişik saati zaten almış olan,
(3) id'ye bakılıyor; ikinci kural olmasa kişi kampüse 10:00 için bir,
15:00 için bir daha gelirdi.

**Takas yönetici onayı istemiyor.** Aydın'ın cümlesi şuydu: *"burası tam
iş gibi değil zaten eğlenmeye de geliyoruz biz sürekli."* İki kişi
kendi arasında anlaşıyor, sistem yalnızca çizelgenin tutarlı kalmasını
sağlıyor. Devir ve takas **tek tabloda**: `target_assignment_id` boşsa
devir, doluysa takas. İkiye bölünseydi "karşılıksız takas" diye ikinci
bir kavram doğardı.

Takasın kritik özelliği: **merkezin açık saatlerini değiştirmez.** Aynı
saatlerin sorumlusu değişiyor, sayısı değil — yoksa bir öğrencinin almış
olduğu randevu, haberi olmadan geçersiz saatte kalırdı. Bu bir testle
sabitlendi (`test_takas_randevu_saatlerini_degistirmez`).

**Yetki yerleşimi.** `availability.declare` moderatörde (kendi boş
saatini bildirmek ve kendi nöbetini takas etmek kişinin kendi işi),
`schedule.publish` yöneticide (yayınlamak bütün ekibin haftasını bağlar
ve randevu saatlerini daraltır). İlk yazımda ikisi de moderatördeydi;
ekran testi bunu yakaladı.

**Bulunan hata — `firstOrCreate` haftayı iki kez yazıyordu.**
`starts_on` tarih olarak cast ediliyor ve sürücü kolona saatiyle
yazıyor (`2027-01-11 00:00:00`); `firstOrCreate`'in ürettiği
`where starts_on = '2027-01-11'` var olan satırı bulamıyor ve aynı
haftayı tekrar yazmaya kalkıyordu. Tekil kısıt da bunu teknik bir hata
olarak döndürüyordu. `whereDate` ile çözüldü — projede aynı sebeple
başka yerlerde de `whereDate` kullanılıyor.

**Zamanlanmış görevler.** `shifts:remind` cuma 19:00 (gelecek haftaya
hiç satır girmemiş personele hatırlatma), `shifts:draft` pazar 18:00
(taslak üretimi). Sıra önemli: hatırlatma taslaktan **sonra** gitseydi
bir işe yaramazdı. Hatırlatma yalnızca *hiç* satır girmemişe gidiyor —
az saat girene de gitseydi "bu hafta yoğunum" diyen kişi her hafta
dürtülürdü.

**Yeni dosyalar.** 4 migration (`work_weeks`, `staff_availabilities`,
`shift_assignments`, `shift_swap_requests`), 2 enum, 4 model, 2 servis
(`ShiftPlanner`, `ShiftSwapService`), 4 bildirim, 1 exception, 2 ekran
(`/panel/musaitlik`, `/panel/cizelge`), 2 komut.

**Testler.** 58 yeni test: `ShiftPlannerTest` (24, ağırlığı dağılımın
adaletinde), `ShiftSwapTest` (21, ağırlığı reddedilen durumlarda),
`AvailabilityScreenTest` (24), `ScheduleScreenTest` (23),
`ShiftCommandTest` (10). Toplam 400 test yeşil.

**Yazarken düzeltilen bir test.** `ShiftPlannerTest` içinde "Ali 3, Veli
2 saat alır" diye bir iddia vardı ve kırmızı döndü. Algoritmayı elle
takip edince **testin yanlış** olduğu görüldü: 5 saat iki kişiye her
hâlükârda 3-2 bölünür ve fazla saatin kime gideceğine bitişiklik kuralı
karar verir. Kod değiştirilmedi; iddia, gerçekten doğrulanması gereken
üç şeyle değiştirildi (zorunlu saat tek adayına gider, aynı müsaitliğe
sahip iki kişi arasında fark en fazla 1 saat, kimseye bildirmediği saat
yazılmaz).

**Ekran yerleşimi.** İlk dökümde "Senin nöbetlerin" saat saat
listeleniyordu — yoğun bir haftada 23 satır — ve ekranın asıl işi olan
ızgarayı görüntünün dışına itiyordu. Izgara yukarı alındı, liste gün
başına tek satıra toplandı (saatler buton). 1100 px ve 375 px'te
doğrulandı; 7 sütunlu ızgara telefonda yatay kaydırma olmadan sığıyor.

---

### 43 — 05.12.2026 · Mobil geçiş ve textarea kuralı

**Textarea'lar elle büyütülemiyor.** `resize: none`, sınıfla değil
eleman seçicisiyle: bundan sonra eklenecek kutular da kurala uyuyor.
Flux'ın kendi CSS'inde `textarea{resize:vertical}` var; benimki
`@layer` dışında olduğu için kazanıyor, ama bu varsayılmadı — gerçek
bir Flux kutusunun computed değeri tarayıcıda ölçüldü. Kutu dar
gelirse çözüm sürükletmek değil, `rows` değerini büyütmek.

**Mobil geçiş.** 42'de eklenen ekranlar 320 / 360 / 768 / 1100 px'te
ölçüldü. Ekran görüntüsüne bakmak yetmiyor; yatay taşma `scrollWidth`
ile `clientWidth` karşılaştırılarak ölçüldü, çünkü taşan içerik
görüntüde "yok" gibi duruyor.

Bulunan ve düzeltilen gerçek sorun **buydu**: 320 px'te çizelge
ızgarası `minmax(34px, 1fr)` yüzünden 307 px'e çıkıyor, kapsayıcı 270
px, aradaki fark yatay kaydırmaya gidiyordu — yani **PAZAR sütunu
kimsenin fark etmeyeceği bir yerde kalıyordu.** 420 px altında sütun
`minmax(0, 1fr)` yapıldı ve ölçüler küçültüldü; hafta tamamı sığıyor.

Küçük düzeltmeler:

- Izgara açıklamasında renk örneği ile etiketi satır arasından
  bölünüyordu (`.sched__ki` ile tek parça).
- Dağılım satırında "23 saat" alt satıra düşüyor, iki kelimelik satır
  71 px yer kaplıyordu (dar ekranda `mine__when` tabanı 120 px).
- Takas dugmeleri sağda sıkışık duruyordu; artık satırı paylaşıyorlar.
- Kendi nöbetlerindeki saatler sağa yaslıydı, her gün farklı yerde
  başlıyordu; sola alındı.
- Hafta gezinmesinde "← Önceki hafta" telefonda tek başına satır
  kaplıyordu. Etiketler kısaltıldı (çizelge ekranıyla da aynı söz) ve
  iki düğme satırı eşit bölüşüyor.

Ayarlar, Takvim ana şalteri ve iletişim footer'ı da aynı genişliklerde
kontrol edildi, dokunulması gereken bir şey çıkmadı.

---

### 44 — 05.12.2026 · Boş saat formu doldurulmadan panel açılmıyor

İstek: form herkesin ekranına çıksın ve doldurulana kadar kapanmasın.
Kapsam Aydın'ın kararı: **"randevu da onaylanmasın, bu form
doldurulmadan başka hiçbir iş yapılmasın."** Zamanlama: cuma
hatırlatmasından sonra.

**Önce veri modelindeki bir boşluk kapatıldı.** Sistem "cevap
vermedi" ile "sıfır saat verdi" arasını ayıramıyordu: ikisi de
`staff_availabilities` tablosunda hiç satır bırakmıyor. Engel bu ayrım
olmadan yazılamazdı — sınav haftasındaki kişi işaretleyecek saat
bulamadığı için panele bir daha hiç giremezdi. Yeni tablo
`staff_week_responses` yalnızca "bu kişi bu hafta için cevap verdi"
bilgisini tutuyor; kaç saat verdiği hâlâ eski tabloda.

Bu boşluk zaten mevcut iki yeri de bozuyormuş: hatırlatma maili
gerçekten müsait olmayan kişiye de gidiyordu, çizelgedeki "henüz
girmeyenler" listesi de onu bekliyor gösteriyordu. İkisi de artık
cevap kaydına bakıyor.

Ekrana **"Bu hafta hiç müsait değilim"** düğmesi eklendi: sıfır
saatlik geçerli bir cevap, ve kilidin tek çıkış yolu.

**Yazarken değiştirilen tasarım — tetikleyici takvim değil veri.**
İlk yazımda kilit "cuma 19:00 geçti mi" diye hesaplıyordu. İki sorunu
vardı:

1. Zamanlanmış görev çalışmasa bile kilit iniyordu. Yani kimse
   hatırlatma almadan panelden dışarı atılabilirdi — kendisine hiç
   gönderilmemiş bir isteğin cezası. Kurtaracak ekran da panelin
   içinde olduğu için bu ucuz bir hata değil.
2. Aynı tarih aritmetiği hem cron'da hem middleware'de duruyordu.

Testler bunu yüzüme vurdu: **takvim/cihaz/güvenlik gibi konuyla hiç
ilgisi olmayan on iki test birden kırmızıya düştü, çünkü bugün
cumartesi.** Aynı testler salı günü yeşildi. Hangi gün çalıştırıldığına
göre sonuç değiştiren bir test takımına güvenilemez.

İlk refleksim testlerin saatini sabitlemekti; o da fotoğraf yükleme ve
oturum testlerini bozdu — yani yanlış katmana müdahaleydi. Doğru çözüm
tetikleyiciyi veriye bağlamaktı: `work_weeks.reminded_at`.
`shifts:remind` çalıştığında bu sütunu işaretliyor, kilit de ona
bakıyor. Hatırlatma gitmediyse kilit yok. Testlerin saatiyle oynamaya
gerek kalmadı, on iki test kendiliğinden düzeldi ve ürün davranışı da
doğrulandı.

**Kilidin açıldığı yollar** (hepsi testli — bir kilidin tutması kolay,
tehlikeli olan açılmaması):

- Saatleri kaydetmek
- "Bu hafta hiç müsait değilim" demek
- Taslağın üretilmesi (pazar 18:00, pencere kapanır)
- **Pazartesinin gelmesi** — hedef hafta bir ileri kayar, yeni hedefin
  hatırlatması henüz gönderilmemiştir. Taslak üretimi hiç çalışmasa
  bile kimse haftalarca kilitli kalmaz.

**Nasıl zorluyor.** `profile.complete` ile aynı desen: middleware,
rota grubunun tamamında. Kapatılamayan bir pencere değil, çünkü o
tarayıcı araçlarıyla kaldırılabilir — sunucu tarafında gerçek bir
engel değildir. Form ekranının kendisi dışarıda bırakıldı, yoksa
sonsuz yönlendirme olurdu. Kilitliyken hafta gezinmesi de kapalı:
başka bir haftayı kaydedip "doldurdum" sanmak mümkün olmamalı.

`profile.complete`'ten ayrıldığı yer şu: o kapıyı kaynağın önüne
koyuyor (profil yalnızca randevu için gerekli). Burada aynı mantık
geçerli değil — çizelge bir kişinin değil **ekibin** işi ve cevap
vermeyen kişi herkesin haftasını bekletiyor.

**Testler.** `AvailabilityLockTest` (16). Toplam 418 yeşil.

**Bilinçli bırakılan.** Kilitliyken kenar menüsündeki diğer bağlantılar
duruyor; tıklayan forma geri düşüyor. Gizlemek için her sayfa
render'ında kilit sorgusu gerekirdi; uyarı kutusu sebebi zaten
yazıyor.

---

### 45 — 05.12.2026 · Alan adı kararı ve ana sayfa yer tutucusu

Soru: sistem `randevu.hruespor.com`'da mı `hruespor.com/randevu`'da
mı çalışsın, ve kökte ne dursun.

**Alt alan adı seçildi.** Ölçtük: uygulamadaki bütün bağlantılar
`route()` üzerinden üretiliyor, tüm `resources/views` içinde kökten
başlayan sadece 3 mutlak yol var (favicon). Yani alt alan adı
**sıfır kod değişikliği** istiyor — `.env`'de `APP_URL`, Google
redirect URI ve Hostinger'da doküman kökü yeter.

Alt dizin çalışırdı ama beş yerden sızardı: favicon yolları kök
sitenin alanına düşer; kökteki `.htaccess` `/randevu`'yu yutmamak
zorunda; `SESSION_PATH=/` çerezi tanıtım sitesine de gönderir;
kuyruktaki mailler `route()`'u istek olmadan çağırdığı için
`APP_URL` da `/randevu` içermek zorunda — bir kez yanlış yazılırsa
mailler kırık link taşır ve bunu kimse test etmez; ve iki site aynı
doküman kökünü paylaşır.

Alt dizinin tek gerçek avantajı ortak oturumdu (tanıtım sitesinde
"Merhaba X" yazabilmek). O da alt alan adında
`SESSION_DOMAIN=.hruespor.com` ile çözülüyor, yani avantaj kalmıyor.

**Tanıtım sitesi ileride aynı uygulamanın içinde yaşayacak.**
Listelenen sayfaların yarısı (duyurular, turnuvalar, etkinlikler)
panelden düzenlenecek içerik; duyuru modülü ve galeri zaten var.
Ayrı statik site kurmak içerik girişini ikiye bölerdi.

Ama **şimdi yapılmadı**, bilerek. Domain ayrımı panel rotalarını
host'a bağlar ve 418 testin bir kısmını çalkalar; bu bedeli, henüz
içeriği olmayan bir sayfa için, sistem canlıya çıkmadan ödemek
yanlış. Kararın ertelenmesi bedava: yer tutucu bu uygulamanın
içinde olduğu için sonradan A'ya geçmek, tanıtım sayfalarına bir
`Route::domain()` grubu eklemekten ibaret.

Sırası gelince kısıt **yalnızca tanıtım sayfalarına** konacak,
uygulama rotalarına değil — o zaman testler host belirtmeden
çalışmaya devam eder. Dikkat edilecek tek şey: iki host aynı
uygulamaya baktığı için `hruespor.com/panel` de açılır; `auth` ve
`staff` kapıları yerinde ama oturum çerezi ve Google redirect URI
tek host'a sabitlenmek zorunda.

**Kökte duran şey değişti.** `/` hâlâ Laravel'in fabrika çıkışı
sayfasını gösteriyordu — İngilizce, "Let's get started", Laravel
dokümantasyon linkleri. Yerine `resources/views/home.blade.php`
kondu: marka, tek cümle, randevu sistemine bağlantı, ve "tanıtım
sayfaları buraya gelecek" notu.

Panel ya da auth kabuğunu kullanmıyor: ikisi de giriş yapmış (ya da
yapmak üzere olan) kullanıcı için kurulmuş. Burası kamuya açık
yüzün kökü, kendi kabuğunu taşıyor ki tanıtım sayfaları eklenince o
kabuk büyüsün.

Yeni görsel dil icat edilmedi: zemin lacivert, çünkü kamuya açık yüz
projede zaten lacivert (auth ekranlarının sol panosu). Dügmeler
`.btn-onnavy`, marka çipi `.au__mark`, footer `x-contact-footer` —
hepsi zaten duran bileşenler. Gold **tek yerde**: birincil düğmede.
Başlığın altına ince gold çizgi çekilmedi; hiçbir bilgi
taşımayacaktı, yalnızca süsleyecekti.

320 / 375 / 1024'te ölçüldü: yatay taşma yok, dokunma hedefleri
42px. İki sessiz metnin kontrastı AA eşiğinin altında kalıyordu,
alfa değerleri yükseltildi (.45 → .58, .38 → .52).

**Testler.** 418 yeşil — `ExampleTest` zaten `/` adresini çağırıyordu
ve yeni görünümle de 200 dönüyor.

**Temizlik.** `resources/views/welcome.blade.php` silindi: tek çağıran
yer kök rotasıydı, o da artık `home`'u gösteriyor. Laravel'in başlangıç
kitinden kalan son parça.

---

### Not — doğrulama maili nereye gidiyor

`.env` içinde `MAIL_MAILER=log`. Mail gerçekten üretiliyor ama SMTP yerine
`storage/logs/laravel.log` dosyasına yazılıyor. Yerelde hesap doğrulamak
için en son bağlantıyı almak yeterli:

```bash
grep -o 'http://espormerkezi\.test/email/verify/[0-9]*/[a-f0-9]*?expires=[0-9]*&signature=[a-f0-9]*' storage/logs/laravel.log | tail -1
```

Veritabanından `users.email_verified_at` alanını doldurmak da çalışır ama
kırık mail yapılandırmasını gizler; log'daki bağlantı akışın gerçekten
çalıştığını her seferinde doğrular.

**Açık iş:** doğrulama maili hâlâ İngilizce ("Verify your email address").
Laravel'in hazır bildirimi çevrilmemiş. Canlıya çıkmadan `lang/tr.json`'a
eklenecek.

---

### 46 — 05.12.2026 · Canlıya alma hazırlığı: kuyruk işçisi ve dağıtım listesi

**Telegram bildirimi gruba alındı.** `TELEGRAM_CHAT_ID` bir özel sohbete
bakıyordu (pozitif id), yani yeni randevu bildirimi tek kişiye gidiyordu.
Yönetici grubu kuruldu, bot eklendi, chat id `getUpdates` üzerinden alındı.
Gruba göndermek doğru tercih: ekibe yeni biri katıldığında yapılacak tek şey
onu gruba eklemek — kodda ya da `.env`'de hiçbir şey değişmiyor.

Grup **bilerek süpergruba yükseltildi.** Basit bir grubun id'si, grup bir gün
süpergruba dönüştüğünde değişiyor (`-100` önekli yeni id) ve eskisi geçersiz
oluyor. Yükselme kendiliğinden tetiklenebiliyor: herkese açık bağlantı
tanımlanması, "yeni üyeler geçmişi görsün" ayarı, üye sayısı sınırı.
`TelegramNotifier` hatayı fırlatmıyor, `Log::warning` yazıp `false` dönüyor —
yani o an geldiğinde bildirimler **sessizce durur** ve grupta kimse fark
etmez. Üstelik o anın ne zaman geleceği öngörülemez. Yükseltmeyi şimdi
kontrollü yapmak id'yi kalıcı kıldı.

**Kuyruk işçisi zamanlayıcıya eklendi.** Sekiz bildirimin tamamı ve Telegram
işi `ShouldQueue`; istek sırasında yalnızca `jobs` tablosuna satır yazılıyor.
İşi yapacak süreç olmazsa randevu onaylanır, mail gitmez, Telegram mesajı
düşmez ve **panelde hiçbir hata görünmez**. Paylaşımlı sunucuda sürekli
çalışan bir `queue:work` daemon'ı başlatılamadığı için işçi dakikada bir
başlayıp kuyruk boşalınca kendiliğinden çıkıyor:

```php
Schedule::command('queue:work --stop-when-empty --max-time=55')
    ->everyMinute()
    ->withoutOverlapping();
```

Ayrı bir cron satırı yerine zamanlayıcıya kondu. Gerekçe: cron zaten zorunlu
(beş görev ona bağlıydı), `withoutOverlapping()` iki işçinin çakışmasını
engelliyor ve bütün zamanlama tek dosyada kalıyor. `schedule:list` artık altı
görev gösteriyor.

**`DAGITIM.md` yazıldı.** Yedi aşamalı kontrol listesi, kodun kendisinden
çıkarıldı. Başında dört "sessiz kırılma" maddesi var, çünkü dağıtımda
tehlikeli olan hata veren şeyler değil, hata vermeden yanlış çalışanlar:

1. Kuyruk işçisi yoksa hiçbir bildirim gitmez
2. `public/hot` canlıya giderse varlıklar `localhost:5173`'ten çekilir
3. Cron dakikada bir koşmazsa `shifts:remind` (`0 19 * * 5`) hiç çalışmaz
4. `APP_URL` https değilse passkey tamamen çalışmaz — `relying_party_id` ve
   `allowed_origins` o değerden türüyor

Dosya olarak tutulmasının sebebi ikinci kurulum: sunucu değişirse ya da işi
başkası devralırsa liste elde kalıyor.

418 test yeşil, Pint temiz.

---

### Çalıştırma notu — 502 hatası

Herd'de `espormerkezi.test` **502** verirse: nginx ayakta ama PHP'ye
ulaşamıyor demektir. Laravel'in haberi bile olmadığı için `storage/logs`
boş kalır; bakılacak yer web sunucusunun kendi logudur:

```bash
tail -25 ~/.config/herd/log/nginx-error.log
```

26.11.2026'da nginx `fastcgi://127.0.0.1:9083` (PHP 8.3) portuna gidiyordu
ama o portta kimse dinlemiyordu — yapılandırma eski sürümde takılı
kalmıştı. `herd restart` config'i yeniden üretti, havuz 9084'te (PHP 8.4)
açıldı, site düzeldi.

**502 ile 500'ü karıştırma:** 500 = PHP çalıştı ve patladı, Laravel loguna
bak. 502 = PHP'ye hiç ulaşılamadı, web sunucusunun loguna bak.

---

## Kapsam

### MVP (canlıya çıkacak)

Kayıt + mail doğrulama + Google ile giriş · `@harran.edu.tr` kısıtı · roller ·
cihaz yönetimi (kapasite, aktif/pasif) · çalışma takvimi + kapanışlar ·
müsaitlik ızgarası · randevu talebi + grup randevusu · çift rezervasyon kilidi ·
onay/ret + gerekçe · iptal · değiştirilemez log · KVKK onayı ·
mail + Telegram bildirimi · duyuru · fotoğraf galerisi · yedekleme · 2FA · mobil uyum

### İkinci dalga

Tanıtım sitesi (ana domain)

### Üçüncü dalga

Rapor motoru + metrikler + yoğunluk haritası · ay sonu PDF raporu + cron ·
geri bildirim moderasyonu · vardiya takvimi + geldi/gelmedi işaretlemesi

---

## Bekleyen kararlar

- **Grup randevusunda kota kimin hanesine?** Şu an talebi açan öğrencinin saati
  sayılıyor (cihaz-saat değil). Kota 24 saat olduğu için şimdilik etkisi yok.
- **KVKK aydınlatma metni** üniversitenin KVKK biriminden alınacak.
- **Yedeğin gideceği yer** belirlenecek (Google Drive / S3 / ikinci hosting).
- **Hesap silme akışı:** yumuşak silme yüzünden aynı e-postayla tekrar kayıt
  olunamıyor. Çözüm: silmede e-postayı anonimleştirmek.

---

## Çalıştırma

Gerekli servisler: **XAMPP → MySQL** (Apache'yi başlatma) ve **Laravel Herd**.

```bash
php artisan migrate        # tabloları kur
php artisan db:seed        # başlangıç verisi
php artisan test           # testleri çalıştır
```

Superadmin giriş bilgileri `.env` dosyasında `SUPERADMIN_EMAIL` ve
`SUPERADMIN_PASSWORD` satırlarında.
