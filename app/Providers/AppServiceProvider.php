<?php

namespace App\Providers;

use App\Services\SiteSettingService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SiteSettingService::class, fn () => new SiteSettingService());

        if (class_exists(\Illuminate\Foundation\Console\ServeCommand::class)) {
            \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables = array_values(array_unique(array_merge(
                \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables,
                [
                    'SystemRoot',
                    'windir',
                    'WINDIR',
                    'SystemDrive',
                    'SYSTEMDRIVE',
                    'TEMP',
                    'TMP',
                    'ComSpec',
                    'OPENSSL_CONF',
                    'CURL_CA_BUNDLE',
                    'SSL_CERT_FILE',
                ]
            )));
        }
    }

    public function boot(): void
    {
        try {
            $this->app->make(SiteSettingService::class)->applyRuntimeConfigs();
        } catch (\Throwable $e) {
            // Abaikan saat bootstrap awal sebelum tabel terbuat
        }
    }
}
