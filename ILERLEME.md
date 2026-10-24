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
