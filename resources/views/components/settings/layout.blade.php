{{--
    Ayarlar kabugu: sayfa basligi, sekmeler ve icerik kolonu.
    Uc ayar sayfasi da bunun icinden geciyor.

    Onceki surumde sayfanin icinde 220px'lik ikinci bir dikey menu
    vardi. Solda zaten uygulamanin menusu duruyor; ikinci bir dikey
    menu hem 1366px'lik ekranda yer yiyordu hem de "hangi menudeyim"
    sorusunu dogurdu. Uc kardes sayfadan biri acik: sekme.
--}}
<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">{{ __('Settings') }}</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            {{ __('Manage your profile and account settings') }}
        </p>
    </div>

    <nav class="tabs" aria-label="{{ __('Settings') }}">
        @foreach ([
            ['profile.edit', __('Profile')],
            ['security.edit', __('Security')],
            ['appearance.edit', __('Appearance')],
        ] as [$route, $label])
            <a
                href="{{ route($route) }}"
                class="tab"
                wire:navigate
                @if (request()->routeIs($route)) aria-current="page" @endif
            >{{ $label }}</a>
        @endforeach
    </nav>

    <div class="flex max-w-2xl flex-col gap-6">
        {{ $slot }}
    </div>
</div>
