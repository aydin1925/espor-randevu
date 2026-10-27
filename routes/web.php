<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Livewire\Admin\Announcements\Index as AnnouncementIndex;
use App\Livewire\Admin\Calendar\Index as CalendarIndex;
use App\Livewire\Admin\Devices\Index as DeviceIndex;
use App\Livewire\Admin\Reservations\Index as ReservationIndex;
use App\Livewire\Reservations\Create as ReservationCreate;
use App\Livewire\Admin\Feedbacks\Index as FeedbackIndex;
use App\Livewire\Admin\Photos\Index as PhotoIndex;
use App\Livewire\Dashboard;
use App\Livewire\Gallery;
use App\Livewire\Profile\Complete as ProfileComplete;
use App\Livewire\Reservations\Index as MyReservations;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Herkese acik
|--------------------------------------------------------------------------
*/

Route::view('/', 'welcome')->name('home');
Route::view('kvkk', 'kvkk')->name('kvkk');

// Google ile giris. Callback adresi Google Cloud Console'da kayitli
// olanla birebir ayni olmak zorunda.
Route::get('auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
Route::get('auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');

/*
|--------------------------------------------------------------------------
| Giris yapmis kullanicilar (ogrenci + personel)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', Dashboard::class)->name('dashboard');

    // Profil ekrani kapinin DISINDA kalmali, yoksa eksik profilli kullanici
    // profilini tamamlayacagi sayfaya da giremez ve sonsuz donguye girer.
    Route::livewire('profil-tamamla', ProfileComplete::class)->name('profile.complete');
    Route::livewire('galeri', Gallery::class)->name('gallery');

    Route::middleware('profile.complete')->group(function () {
        Route::livewire('randevu', ReservationCreate::class)->name('reservations.create');
        Route::livewire('randevularim', MyReservations::class)->name('reservations.index');
    });
});

/*
|--------------------------------------------------------------------------
| Yonetim paneli (sadece superadmin ve admin)
|--------------------------------------------------------------------------
|
| 'staff' middleware'i ogrencileri ve askiya alinmis hesaplari disarida tutar.
|
*/

Route::middleware(['auth', 'verified', 'staff', 'idle.timeout'])
    ->prefix('panel')
    ->name('panel.')
    ->group(function () {
        Route::redirect('/', '/panel/randevular');

        Route::livewire('randevular', ReservationIndex::class)->name('reservations.index');
        Route::livewire('cihazlar', DeviceIndex::class)->name('devices.index');
        Route::livewire('takvim', CalendarIndex::class)->name('calendar.index');
        Route::livewire('duyurular', AnnouncementIndex::class)->name('announcements.index');
        Route::livewire('galeri', PhotoIndex::class)->name('photos.index');
        Route::livewire('geri-bildirimler', FeedbackIndex::class)->name('feedbacks.index');
    });

require __DIR__.'/settings.php';
