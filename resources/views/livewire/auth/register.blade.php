<x-layouts::auth :title="__('Register')">
    <div class="flex flex-col gap-6">
        <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf
            <!-- Name -->
            <flux:input
                name="name"
                :label="__('Name')"
                :value="old('name')"
                type="text"
                required
                autofocus
                autocomplete="name"
                :placeholder="__('Full name')"
            />

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Üniversite e-posta adresi')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="ad.soyad@{{ config('espor.allowed_email_domains')[0] ?? 'harran.edu.tr' }}"
            />

            <!-- Ogrenci bilgileri -->
            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input
                    name="student_no"
                    :label="__('Öğrenci numarası')"
                    :value="old('student_no')"
                    type="text"
                    required
                />

                <flux:input
                    name="phone"
                    :label="__('Telefon')"
                    :value="old('phone')"
                    type="tel"
                    required
                    autocomplete="tel"
                    placeholder="05XX XXX XX XX"
                />
            </div>

            <flux:input
                name="department"
                :label="__('Bölüm')"
                :value="old('department')"
                type="text"
                required
                placeholder="Bilgisayar Mühendisliği"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- Confirm Password -->
            <flux:input
                name="password_confirmation"
                :label="__('Confirm password')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Confirm password')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <!-- KVKK acik riza -->
            <div>
                <flux:checkbox
                    name="kvkk"
                    value="1"
                    :checked="(bool) old('kvkk')"
                />
                <span class="ms-2 text-sm">
                    <flux:link href="{{ route('kvkk') }}" target="_blank">Aydınlatma metnini</flux:link>
                    okudum, kişisel verilerimin işlenmesine onay veriyorum.
                </span>

                @error('kvkk')
                    <div class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</div>
                @enderror
            </div>

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('Create account') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600 dark:text-zinc-400">
            <span>{{ __('Already have an account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Log in') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
