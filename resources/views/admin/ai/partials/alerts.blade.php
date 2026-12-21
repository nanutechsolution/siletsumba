@if ($errors->any())
    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-4 text-red-800 dark:border-red-500/25 dark:bg-red-500/10 dark:text-red-200" role="alert">
        <x-admin.icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
        <div class="min-w-0 text-sm">
            <p class="font-semibold">Periksa kembali isian berikut:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5 text-[13px]">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@if (!($configured ?? true))
    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-amber-900 dark:border-amber-500/25 dark:bg-amber-500/10 dark:text-amber-200" role="status">
        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
            <x-admin.icon name="key" class="h-4 w-4" />
        </span>
        <div class="min-w-0 text-sm">
            <p class="font-semibold">API key AI belum diatur</p>
            <p class="mt-0.5 text-[13px] leading-relaxed opacity-90">
                Lengkapi konfigurasi layanan AI (NVIDIA NIM / OpenCode Console) di
                <a href="{{ route('admin.ai.settings.index') }}" class="font-semibold underline underline-offset-2">Pengaturan AI</a>
                agar seluruh fitur AI Newsroom dapat digunakan.
            </p>
        </div>
    </div>
@endif
