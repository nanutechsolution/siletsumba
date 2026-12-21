<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AINewsroomService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class AISettingsController extends Controller
{
    public function index(AINewsroomService $service): View
    {
        return view('admin.ai.settings', [
            'aiConfig' => $service->settings(),
            'maskedKey' => $service->maskedApiKey(),
            'configured' => $service->isConfigured(),
            'canEdit' => $this->canManageSettings(),
        ]);
    }

    public function update(Request $request, AINewsroomService $service): RedirectResponse
    {
        $this->authorizeSettings();

        $validated = $request->validate([
            'ai_api_key' => 'nullable|string|max:1000',
            'ai_base_url' => 'required|url|max:255',
            'ai_model' => 'required|string|max:120',
            'ai_image_model' => 'required|string|max:120',
            'ai_temperature' => 'required|numeric|min:0|max:2',
            'ai_max_tokens' => 'required|integer|min:256|max:16000',
            'ai_system_prompt' => 'required|string|max:5000',
        ]);

        $values = [
            'ai_base_url' => rtrim(trim($validated['ai_base_url']), '/'),
            'ai_model' => trim($validated['ai_model']),
            'ai_image_model' => trim($validated['ai_image_model']),
            'ai_temperature' => (string) $validated['ai_temperature'],
            'ai_max_tokens' => (string) $validated['ai_max_tokens'],
            'ai_system_prompt' => trim($validated['ai_system_prompt']),
        ];

        if ($request->filled('ai_api_key')) {
            $values['ai_api_key'] = trim($validated['ai_api_key']);
        }

        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $service->forgetCache();

        return redirect()
            ->route('admin.ai.settings.index')
            ->with('success', 'Pengaturan AI berhasil disimpan. Seluruh fitur AI Newsroom memakai konfigurasi ini.');
    }

    public function test(AINewsroomService $service): RedirectResponse
    {
        $this->authorizeSettings();

        try {
            $result = $service->testConnection();
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Koneksi ke layanan AI berhasil. ' . $result['models'] . ' model tersedia di endpoint.');
    }

    protected function canManageSettings(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return $user->hasAnyRole(['admin', 'super-admin'])
            || (method_exists($user, 'checkPermissionTo') && $user->checkPermissionTo('kelola_pengaturan_ai'));
    }

    protected function authorizeSettings(): void
    {
        abort_unless($this->canManageSettings(), 403, 'Anda tidak memiliki izin untuk mengubah Pengaturan AI.');
    }
}
