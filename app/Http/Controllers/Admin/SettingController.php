<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SettingController extends Controller
{
    /**
     * Key pengaturan yang boleh diubah dari halaman pengaturan.
     */
    private const ALLOWED_KEYS = [
        'site_name',
        'site_description',
        'contact_email',
        'contact_phone',
        'contact_address',
        'social_facebook_url',
        'social_twitter_url',
        'social_instagram_url',
    ];

    private const LOGO_MIMES = 'png,jpg,jpeg,webp';

    private const LOGO_MIMETYPES = 'image/png,image/jpeg,image/webp';

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $settings = Setting::all()->keyBy('key');

        return view('admin.settings.index', compact('settings'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $hasLogo = $request->hasFile('site_logo_url');

        $rules = [
            'site_name' => ['nullable', 'string', 'max:150'],
            'site_description' => ['nullable', 'string', 'max:500'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'social_facebook_url' => ['nullable', 'url', 'max:255'],
            'social_twitter_url' => ['nullable', 'url', 'max:255'],
            'social_instagram_url' => ['nullable', 'url', 'max:255'],
        ];

        if ($hasLogo) {
            $rules['site_logo_url'] = [
                'required',
                'file',
                'image',
                'mimes:' . self::LOGO_MIMES,
                'mimetypes:' . self::LOGO_MIMETYPES,
                'extensions:' . self::LOGO_MIMES,
                'max:2048',
                new \App\Rules\SafeRasterImage(),
            ];
        }

        $validated = $request->validate($rules);

        // Hanya simpan key yang masuk whitelist.
        foreach (self::ALLOWED_KEYS as $key) {
            if (array_key_exists($key, $validated)) {
                Setting::updateOrCreate(['key' => $key], ['value' => $validated[$key]]);
            }
        }

        // File logo
        if ($hasLogo) {
            $setting = Setting::firstOrCreate(['key' => 'site_logo_url'], ['value' => '']);
            $setting->clearMediaCollection('site_logo_url');
            $setting->addMediaFromRequest('site_logo_url')->toMediaCollection('site_logo_url');
        }

        Cache::forget(Setting::CACHE_KEY);

        return redirect()->route('admin.settings.index')
            ->with('success', 'Pengaturan berhasil diperbarui.');
    }
}
