<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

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
        $this->configureInertiaErrorPages();
    }

    /**
     * Render Carely error pages through Inertia so they keep the app look
     * instead of falling back to Laravel's default error screen. JSON and
     * API requests keep their normal protocol response.
     */
    protected function configureInertiaErrorPages(): void
    {
        Inertia::handleExceptionsUsing(function (ExceptionResponse $response): ?ExceptionResponse {
            $request = $response->request;

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return null;
            }

            return match ($response->statusCode()) {
                403 => $response
                    ->render('errors/Forbidden', [
                        'status' => 403,
                        'appName' => config('app.name'),
                        'title' => 'Anda tidak punya akses ke halaman ini.',
                        'description' => 'Akun Anda tidak memiliki izin untuk membuka halaman ini. Kembali ke beranda untuk melanjutkan.',
                        'homeLabel' => 'Kembali ke beranda',
                        'homeUrl' => route('home'),
                    ])
                    ->withSharedData(),
                404 => $response
                    ->render('errors/NotFound', [
                        'status' => 404,
                        'appName' => config('app.name'),
                        'title' => 'Halaman Tidak Ditemukan',
                        'description' => 'Halaman yang Anda cari tidak tersedia atau mungkin telah dipindahkan.',
                        'homeLabel' => 'Kembali ke Beranda',
                        'homeUrl' => route('home'),
                    ])
                    ->withSharedData(),
                default => null,
            };
        });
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
