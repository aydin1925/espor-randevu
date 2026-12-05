<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>
    {{ filled($title ?? null) ? $title.' - '.config('app.name', 'Laravel') : config('app.name', 'Laravel') }}
</title>

<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">

@fonts

{{-- Basliklar ve saat rakamlari icin. latin-ext altkumesi Turkce
     karakterleri (ı ğ ş ü ö ç) kapsiyor. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700&display=swap" rel="stylesheet">

@vite(['resources/css/app.css', 'resources/js/app.js'])

{{-- Varsayilan tema acik. localStorage'a yalnizca ILK ziyarette
     dokunuyoruz; sonrasinda kullanicinin Gorunum ayarindaki secimi
     ("Sistem" dahil) bozulmuyor. @fluxAppearance bu degeri okudugu
     icin bu blok ondan once gelmek zorunda. --}}
<script>
    if (! localStorage.getItem('espor.appearance.seeded')) {
        localStorage.setItem('espor.appearance.seeded', '1');

        if (! localStorage.getItem('flux.appearance')) {
            localStorage.setItem('flux.appearance', 'light');
        }
    }
</script>

@fluxAppearance
