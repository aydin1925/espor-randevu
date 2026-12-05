<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Menü')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="calendar-days" :href="route('reservations.create')" :current="request()->routeIs('reservations.create')" wire:navigate>
                        {{ __('Randevu al') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="list-bullet" :href="route('reservations.index')" :current="request()->routeIs('reservations.index')" wire:navigate>
                        {{ __('Randevularım') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="photo" :href="route('gallery')" :current="request()->routeIs('gallery')" wire:navigate>
                        {{ __('Galeri') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                @if (auth()->user()->isStaff())
                    {{-- Her baglanti kendi yetkisine bagli: moderatorun
                         goremeyecegi bir ekranin adi menude de durmasin.
                         Yetki adlari Ability enum'undan geliyor; Gate
                         tanimlari AppServiceProvider icinde dongu ile
                         olusuyor, yani enum'a eklenen her yetki burada
                         da kullanilabilir hale geliyor. --}}
                    <flux:sidebar.group :heading="__('Yönetim')" class="grid">
                        @can('reservation.decide')
                            <flux:sidebar.item icon="clipboard-document-check" :href="route('panel.reservations.index')" :current="request()->routeIs('panel.reservations.*')" wire:navigate>
                                {{ __('Randevular') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('device.status')
                            <flux:sidebar.item icon="computer-desktop" :href="route('panel.devices.index')" :current="request()->routeIs('panel.devices.*')" wire:navigate>
                                {{ __('Cihazlar') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('calendar.manage')
                            <flux:sidebar.item icon="calendar" :href="route('panel.calendar.index')" :current="request()->routeIs('panel.calendar.*')" wire:navigate>
                                {{ __('Takvim') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('availability.declare')
                            <flux:sidebar.item icon="clock" :href="route('panel.availability.index')" :current="request()->routeIs('panel.availability.*')" wire:navigate>
                                {{ __('Boş saatlerim') }}
                            </flux:sidebar.item>

                            <flux:sidebar.item icon="table-cells" :href="route('panel.schedule.index')" :current="request()->routeIs('panel.schedule.*')" wire:navigate>
                                {{ __('Nöbet çizelgesi') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('announcement.publish')
                            <flux:sidebar.item icon="megaphone" :href="route('panel.announcements.index')" :current="request()->routeIs('panel.announcements.*')" wire:navigate>
                                {{ __('Duyurular') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('gallery.manage')
                            <flux:sidebar.item icon="photo" :href="route('panel.photos.index')" :current="request()->routeIs('panel.photos.*')" wire:navigate>
                                {{ __('Galeri yönetimi') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('feedback.moderate')
                            <flux:sidebar.item icon="star" :href="route('panel.feedbacks.index')" :current="request()->routeIs('panel.feedbacks.*')" wire:navigate>
                                {{ __('Geri bildirimler') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('user.manage.moderator')
                            <flux:sidebar.item icon="users" :href="route('panel.users.index')" :current="request()->routeIs('panel.users.*')" wire:navigate>
                                {{ __('Kullanıcılar') }}
                            </flux:sidebar.item>
                        @endcan

                        @can('settings.manage')
                            <flux:sidebar.item icon="adjustments-horizontal" :href="route('panel.system-settings.index')" :current="request()->routeIs('panel.system-settings.*')" wire:navigate>
                                {{ __('Sistem ayarları') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="shield-check" :href="route('kvkk')" target="_blank">
                    {{ __('Aydınlatma metni') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                {{-- Mobil basliktaki tek kimlik dugmesi. aria-label olmadan
                     ekran okuyucu sadece "button" diyordu. --}}
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                    aria-label="Hesap menüsü"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
