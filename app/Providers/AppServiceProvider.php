<?php

namespace App\Providers;

use App\Enums\Ability;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->registerAbilities();
    }

    /**
     * Her yetkiyi ayni adla bir Gate olarak tanimlar; boylece Blade
     * icinde @can('announcement.publish') yazilabiliyor.
     *
     * Dongu elle yazilmis bir listeye tercih edildi: Ability'ye yeni bir
     * case eklendiginde Gate kendiliginden olusuyor, "enum'a ekledim ama
     * Gate tanimlamayi unuttum" diye sessiz bir yetkisizlik dogmuyor.
     */
    protected function registerAbilities(): void
    {
        foreach (Ability::cases() as $ability) {
            Gate::define(
                $ability->value,
                fn (User $user): bool => $user->hasAbility($ability),
            );
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
