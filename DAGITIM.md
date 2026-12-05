# Canlıya Alma — Kontrol Listesi

Randevu sisteminin Hostinger'a ilk kurulumu. Sırayla işaretleyerek ilerlenir.
Listenin kaynağı kodun kendisi; her maddenin yanında neden gerektiği yazılı,
çünkü bir yıl sonra "bu niye vardı" sorusunun cevabı burada olmalı.

| | |
|---|---|
**Hedef sunucu** | Hostinger Premium — PHP 8.3.35 |
**Alan adı** | `randevu.hruespor.com` |
**Document root** | `public/` (proje kökü **değil**) |
**Ana alan adı** | `hruespor.com` — ayrı bir düz PHP tanıtım sitesi olacak, bu projenin parçası değil |

---

## Sessizce kırılacak dört şey

Listenin geri kalanından önemli. Bunlar hata vermez, yanlış çalışır.

### 1. Kuyruk işçisi

Sekiz bildirimin tamamı ve Telegram işi `ShouldQueue`:

```
AvailabilityReminder · ReservationApproved · ReservationRejected
ReservationCancelledByCenter · ReservationExpired
ShiftSchedulePublished · ShiftSwapRequested · ShiftSwapResolved
SendTelegramMessage
```

İşçi koşmazsa randevu onaylanır, öğrenciye mail **gitmez**, gruba Telegram
mesajı **düşmez**, panelde hiçbir hata görünmez — işler `jobs` tablosunda
birikir.

`routes/console.php` içindeki `queue:work --stop-when-empty` satırı bunu
çözüyor, ama o satır da cron'a bağlı. **Yani cron kurulmadan sistem yarım
çalışır.**

### 2. `public/hot` dosyası

`npm run dev` artığı, `.gitignore`'da. Canlıya giderse Laravel varlıkları
`localhost:5173`'ten çekmeye çalışır ve hiçbir CSS/JS yüklenmez.
`public/fonts-manifest.dev.json` de aynı şekilde.

### 3. Cron'un dakika hizası

`shifts:remind` cuma **19:00**'da, tek bir dakika içinde tetiklenir
(`0 19 * * 5`). Cron o dakikada `schedule:run` çağırmazsa görevin sırası hiç
gelmez — hatırlatma gönderilmez, panel kilidi de `reminded_at` işaretine
baktığı için devreye girmez. hPanel'de aralığın gerçekten `* * * * *`
olduğunu doğrula.

### 4. `APP_URL` tam doğru olmalı

`config/fortify.php` passkey ayarlarını buradan türetiyor:

```php
'relying_party_id' => parse_url(config('app.url'), PHP_URL_HOST),
'allowed_origins' => [config('app.url')],
```

`http://` yazılırsa tarayıcı `https://` origin gönderir, eşleşmez, passkey
kaydı ve girişi sessizce reddedilir. Tam olarak `https://randevu.hruespor.com`
— sonunda eğik çizgi yok.

Ayrıca kuyrukta koşan bildirimler (`ReservationApproved`,
`AvailabilityReminder`) bağlantılarını `toMail()` içinde üretiyor; orası hiçbir
HTTP isteğinin içinde olmadığı için `route()` doğrudan `APP_URL`'e düşer.
Yanlışsa öğrenciye giden maildeki düğme yanlış adrese gider.

> Yerelde kaydedilmiş passkey'ler `espormerkezi.test` alan adına bağlı,
> canlıda çalışmaz. Hata değil, passkey'in doğası — canlıda yeniden kaydedilir.

---

## A — Kod dışı, önceden hazırlanacaklar

- [ ] **KVKK aydınlatma metni** üniversiteden alınacak. `/kvkk` rotası var,
      içerik yok. Kişisel veri toplanıyor; bu yasal olarak bloke edici.
- [ ] **SMTP hesabı** (Hostinger maili ya da Gmail SMTP). Şu an
      `MAIL_MAILER=log`, yani hiçbir mail gitmiyor.
- [ ] **Google Cloud Console** → yetkili yönlendirme adreslerine
      `https://randevu.hruespor.com/auth/google/callback` eklenecek.
      Burada kayıtlı olmayan adres `redirect_uri_mismatch` ile reddedilir.
- [ ] **Yedek hedefi** kararı. `BACKUP_DISK=local` ile başlanabilir ama yedek
      kişisel veri içeriyor ve sunucu bozulursa yedek de gider.

## B — Yerelde, yüklemeden önce

- [ ] `npm run build`
- [ ] Testler yeşil:

```powershell
C:\Users\aydin\.config\herd\bin\php84.bat artisan test
```

- [ ] `public/hot` ve `public/fonts-manifest.dev.json` **yok** (bkz. tuzak 2)
- [ ] `.env.example` içindeki `APP_LOCALE=en` satırı — sunucuda `tr` yazılacak,
      yoksa Laravel'in doğrulama mesajları İngilizce çıkar ve `lang/tr` boşa gider
- [ ] **Doğrulama maili hâlâ İngilizce** ("Verify your email address").
      Laravel'in hazır bildirimi çevrilmemiş; `lang/tr.json`'a eklenecek.
      Kullanıcının sistemle ilk teması bu mail — Türkçe olmalı.
      (`ILERLEME.md` 45. maddedeki açık iş.)

## C — Hostinger kurulumu

- [ ] `randevu.hruespor.com` alt alan adı oluşturuldu
- [ ] **Document root → `public/`.** Proje kökü gösterilirse `.env`, `vendor/`,
      `storage/` internetten okunabilir hale gelir. Tek en kritik ayar bu.
- [ ] SSL (Let's Encrypt) kuruldu, HTTP → HTTPS yönlendirmesi açık
- [ ] PHP sürümü **8.3** seçildi (`composer.json` platformu `8.3.35`'e sabitli)
- [ ] MySQL veritabanı ve kullanıcısı oluşturuldu
- [ ] Cron eklendi, aralık `* * * * *`:

```
cd ~/domains/hruespor.com/randevu && /usr/bin/php8.3 artisan schedule:run >> /dev/null 2>&1
```

Klasör yolu kuruluma göre düzeltilir. Tek satır yeterli — altı zamanlanmış
görevin hangisinin sırası geldiğine Laravel karar veriyor.

## D — Yükleme

**Yüklenmeyecekler:** `node_modules/` · `.git/` · `tests/` ·
`storage/logs/*` · `public/hot` · `public/fonts-manifest.dev.json` · `.env`

**Unutulması kolay ikisi:**

- [ ] `public/.htaccess` — FTP istemcileri nokta ile başlayan dosyaları sık
      atlar. Bu dosya olmadan hiçbir rota çalışmaz.
- [ ] `public/build/` — `.gitignore`'da olduğu için git'le gitmez, elle
      yüklenir. Hostinger'da Node yok, sunucuda derlenemez.

## E — Sunucuda sırayla

- [ ] Bağımlılıklar:

```
composer install --no-dev --optimize-autoloader
```

SSH yoksa `vendor/` yerelden yüklenir — ama o zaman yerelde
`composer install --no-dev` koşup yükledikten sonra dev paketlerini
`composer install` ile geri getirmek gerekir. SSH varsa sunucuda koşmak temiz.

- [ ] `.env` oluşturuldu, aşağıdaki değerler yerelden farklı:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://randevu.hruespor.com
APP_LOCALE=tr
SESSION_SECURE_COOKIE=true
MAIL_MAILER=smtp
GOOGLE_REDIRECT_URI=https://randevu.hruespor.com/auth/google/callback
SUPERADMIN_EMAIL=...
SUPERADMIN_PASSWORD=...
TELEGRAM_CHAT_ID=-1005755338742
```

`APP_DEBUG=false` özellikle önemli: `true` kalırsa bir hata anında veritabanı
şifresi ve bütün `.env` değerleri hata sayfasında görünür.

`SUPERADMIN_PASSWORD` güçlü seçilir ve ilk girişten sonra panelden
değiştirilir — `.env`'de düz metin duruyor.

- [ ] Uygulama anahtarı, şema, başlangıç verisi:

```
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
php artisan optimize
```

`db:seed` güvenli: `DatabaseSeeder` yalnızca Device, OpeningHour, Setting ve
Admin seeder'larını çağırıyor. `TestStudentSeeder` listede **yok**, test hesabı
canlıya gitmiyor.

`storage:link` gerekli: galeri fotoğrafları `Storage::disk('public')` üzerinden
yazılıyor ve `/public/storage` gitignore'da.

- [ ] `storage/` ve `bootstrap/cache/` yazılabilir

> `optimize` sonrası `.env` artık okunmuyor (config önbelleği). Değişiklik
> yapılırsa `php artisan config:clear` gerekir. Kodda `config/` dışında hiç
> `env()` çağrısı yok, kontrol edildi — yani config önbelleği hiçbir şeyi
> bozmuyor.

## F — Duman testi

- [ ] `https://randevu.hruespor.com/up` yanıt veriyor
- [ ] Kayıt ol → **doğrulama maili geldi** (kuyruk işçisinin ilk kanıtı)
- [ ] Google ile giriş çalışıyor
- [ ] Profil tamamla → randevu al → **Telegram grubuna mesaj düştü**
- [ ] Süper admin ile giriş → randevuyu onayla → **öğrenciye mail gitti**
- [ ] Duyuru yayınla, cihaz durumu değiştir
- [ ] Galeri fotoğrafı yükle → görüntüleniyor (`storage:link` kanıtı)
- [ ] 2FA kur, passkey kaydet (bkz. tuzak 4)
- [ ] `php artisan queue:failed` → boş
- [ ] *Ertesi gün:* `storage/app/backups/` içinde 03:00 yedeği var (cron kanıtı)

## G — Canlıya aldıktan sonra

- [ ] `database/seeders/TestStudentSeeder.php` silinecek
- [ ] Yedek hedefi dış bir yere taşınacak
- [ ] Kalan bekleyen kararlar (bkz. `ILERLEME.md` → "Bekleyen kararlar")
