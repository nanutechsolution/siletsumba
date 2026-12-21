<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class SettingServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // View Composer hanya untuk view yang benar-benar membutuhkan setting situs.
        View::composer([
            'welcome',
            'components.admin-layout',
            'components.auth-layout',
            'layouts.navigation',
            'admin.settings.index',
        ], function ($view) {
            try {
                $payload = Cache::remember(Setting::CACHE_KEY, 3600, function () {
                    $settings = Setting::all()->keyBy('key');
                    $logoSetting = $settings->get('site_logo_url');

                    $logoFromMedia = null;
                    $faviconFromMedia = null;

                    if ($logoSetting) {
                        try {
                            $logoFromMedia = $logoSetting->getFirstMediaUrl('site_logo_url') ?: null;
                            $faviconFromMedia = $logoSetting->getFirstMediaUrl('site_logo_url', 'thumb') ?: $logoFromMedia;
                        } catch (\Throwable $e) {
                            $logoFromMedia = null;
                            $faviconFromMedia = null;
                        }
                    }

                    // Kompatibilitas data lama: nilai berupa path relatif di public/.
                    $legacyLogo = null;
                    if (! $logoFromMedia && $logoSetting && filled($logoSetting->value)) {
                        $path = ltrim((string) $logoSetting->value, '/');
                        if ($path !== '' && is_file(public_path($path))) {
                            $legacyLogo = asset($path);
                        }
                    }

                    // Fallback yang benar-benar tersedia di public/.
                    $siteLogoUrl = $logoFromMedia ?: ($legacyLogo ?: asset('images/logo-fallback.png'));
                    $siteFaviconUrl = $faviconFromMedia ?: ($legacyLogo ?: asset('favicon.ico'));

                    return compact('settings', 'siteLogoUrl', 'siteFaviconUrl');
                });
            } catch (\Throwable $e) {
                $payload = [
                    'settings' => collect(),
                    'siteLogoUrl' => asset('images/logo-fallback.png'),
                    'siteFaviconUrl' => asset('favicon.ico'),
                ];
            }

            $view->with($payload);
        });
    }
}
