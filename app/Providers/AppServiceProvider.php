<?php

namespace App\Providers;

use App\Models\Hotel;
use App\Models\HotelSetting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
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
}
