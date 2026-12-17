<?php

namespace App\Providers;

use App\Models\StoreSetting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->loadStoreSettingsIntoConfig();

        $timezone = config('pos.timezone', 'Asia/Jakarta');
        config(['app.timezone' => $timezone]);
        date_default_timezone_set($timezone);

        Paginator::defaultView('vendor.pagination.smartcash');
        Paginator::defaultSimpleView('vendor.pagination.smartcash');

        Gate::define('manage-users', fn($user) => $user->role === 'admin');
    }

    private function loadStoreSettingsIntoConfig(): void
    {
        try {
            if (!Schema::hasTable('store_settings')) {
                return;
            }

            $stored = StoreSetting::getMap();
            if ($stored === []) {
                return;
            }

            $overrides = [];
            foreach (['store_name', 'store_address', 'store_phone', 'receipt_footer'] as $textKey) {
                if (array_key_exists($textKey, $stored) && $stored[$textKey] !== '') {
                    $overrides["pos.{$textKey}"] = $stored[$textKey];
                }
            }

            if (isset($stored['low_stock_threshold'])) {
                $overrides['pos.low_stock_threshold'] = max(1, (int) $stored['low_stock_threshold']);
            }
            if (isset($stored['member_discount_rate'])) {
                $overrides['pos.member_discount_rate'] = max(0, min(100, (float) $stored['member_discount_rate']));
            }
            if (isset($stored['point_rupiah_value'])) {
                $overrides['pos.point_rupiah_value'] = max(1, (int) $stored['point_rupiah_value']);
            }
            if (isset($stored['point_earn_divisor'])) {
                $overrides['pos.point_earn_divisor'] = max(100, (int) $stored['point_earn_divisor']);
            }

            if ($overrides !== []) {
                config($overrides);
            }
        } catch (Throwable) {
            // Abaikan bila database belum siap (misal saat instalasi awal atau migrate)
        }
    }
}
