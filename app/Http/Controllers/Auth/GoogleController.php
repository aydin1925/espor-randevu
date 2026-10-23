<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\SocialLoginException;
use App\Services\GoogleLoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

class GoogleController
{
    /** Kullaniciyi Google'in izin ekranina yollar. */
    public function redirect(): SymfonyRedirect|RedirectResponse
    {
        if (! GoogleLoginService::isConfigured()) {
            return redirect()->route('login')
                ->withErrors(['email' => SocialLoginException::notConfigured()->getMessage()]);
        }

        return Socialite::driver('google')->redirect();
    }

    /** Google'in geri yonlendirdigi adres. */
    public function callback(GoogleLoginService $google): RedirectResponse
    {
        if (! GoogleLoginService::isConfigured()) {
            return redirect()->route('login')
                ->withErrors(['email' => SocialLoginException::notConfigured()->getMessage()]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
            $user = $google->resolve($googleUser);
        } catch (SocialLoginException $exception) {
            return redirect()->route('login')->withErrors(['email' => $exception->getMessage()]);
        } catch (\Throwable) {
            // Ag hatasi, iptal edilen izin, gecersiz kod... Kullaniciya
            // teknik detay gostermeyiz.
            return redirect()->route('login')
                ->withErrors(['email' => SocialLoginException::failed()->getMessage()]);
        }

        Auth::login($user, remember: true);

        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
