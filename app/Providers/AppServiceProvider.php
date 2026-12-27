<?php

namespace App\Providers;

use App\Models\Hotel;
use App\Models\HotelSetting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureRateLimiting();

        Paginator::useBootstrapFive();

        View::composer('*', function ($view) {
            try {
                if (Schema::hasTable('hotel_settings')) {
                    $setting = HotelSetting::with(['hotel', 'currency'])->first();
                    $hotel = $setting?->hotel ?? Hotel::first();
                    $view->with('globalSetting', $setting);
                    $view->with('globalHotel', $hotel);
                    $view->with('currencySymbol', $setting?->currency?->symbol ?? '₹');
                }
            } catch (\Throwable $e) {
                $view->with('globalSetting', null);
                $view->with('globalHotel', null);
                $view->with('currencySymbol', '₹');
            }
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login-ip', function (Request $request) {
            return Limit::perMinutes(5, 30)->by('login-ip:'.(string) $request->ip());
        });

        RateLimiter::for('forgot-password', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinutes(15, 3)->by('forgot-password:email-ip:'.$email.'|'.(string) $request->ip()),
                Limit::perMinutes(15, 20)->by('forgot-password:ip:'.(string) $request->ip()),
            ];
        });

        RateLimiter::for('reset-password-ip', function (Request $request) {
            return Limit::perMinutes(15, 30)->by('reset-password-ip:'.(string) $request->ip());
        });
    }
}
