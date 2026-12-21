<x-admin-layout title="AI Fact-Checking">
    @php
        $output = $generation?->output ?? [];
        $input = $generation?->input ?? [];
        $score = (int) ($output['score'] ?? 0);
        $scoreColor = $score >= 80 ? 'text-emerald-600 dark:text-emerald-400' : ($score >= 60 ? 'text-amber-600 dark:text-amber-400' : 'text-red-600 dark:text-red-400');
        $verdictMap = [
            'didukung' => ['label' => 'Didukung', 'class' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'],
            'tidak_didukung' => ['label' => 'Tidak Didukung', 'class' => 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300'],
            'perlu_verifikasi' => ['label' => 'Perlu Verifikasi', 'class' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300'],
        ];
    @endphp

    <x-admin.page-header
        eyebrow="AI Newsroom"
        title="AI Fact-Checking"
        description="Periksa klaim dalam berita dan dapatkan penilaian awal beserta catatan yang perlu diverifikasi redaksi.">
    </x-admin.page-header>

    @include('admin.ai.partials.tabs')
    @include('admin.ai.partials.alerts')

    <div class="grid grid-cols-1 gap-4 sm:gap-5 xl:grid-cols-12">
        <section class="min-w-0 xl:col-span-5" aria-labelledby="fact-form-title">
            <form action="{{ route('admin.ai.fact-check.generate') }}" method="POST" class="adm-card p-4 sm:p-5" data-loading data-loading-text="Memeriksa fakta...">
                @csrf
                <h2 id="fact-form-title" class="adm-section-title mb-1">Periksa Fakta</h2>
                <p class="mb-4 text-xs leading-relaxed text-stone-500 dark:text-stone-400">Pilih artikel atau tempel teks. Hasil AI bersifat pendamping dan tidak menggantikan verifikasi redaksi.</p>

                <div class="space-y-4">
                    <div>
                        <label for="article_slug" class="adm-label">Artikel (opsional)</label>
                        <select name="article_slug" id="article_slug" class="adm-input">
                            <option value="">— Periksa teks manual —</option>
                            @foreach ($articles as $item)
                                <option value="{{ $item->slug }}" {{ old('article_slug', $input['article_slug'] ?? '') === $item->slug ? 'selected' : '' }}>
                                    [{{ ucfirst($item->status) }}] {{ \Illuminate\Support\Str::limit($item->title, 60) }}
                                </option>
                            @endforeach
                        </select>
                        <p class="adm-help">Kosongkan teks di bawah untuk memeriksa seluruh isi artikel terpilih.</p>
                        @error('article_slug')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="text" class="adm-label">Teks yang Diperiksa</label>
                        <textarea name="text" id="text" rows="7" maxlength="20000"
                            placeholder="Tempel naskah berita atau daftar klaim di sini..."
                            class="adm-input">{{ old('text', $input['text'] ?? '') }}</textarea>
                        @error('text')<p class="adm-error">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="focus" class="adm-label">Fokus Pemeriksaan</label>
                        <input type="text" name="focus" id="focus" maxlength="1000"
                            value="{{ old('focus', $input['focus'] ?? '') }}"
                            placeholder="Contoh: angka anggaran, nama pejabat, tanggal kejadian" class="adm-input">
                    </div>

                    <button type="submit" class="adm-btn adm-btn-primary w-full" data-loading-text="Memeriksa fakta...">
                        <x-admin.icon name="shield" class="h-[18px] w-[18px]" /> Mulai Pemeriksaan
                    </button>
                </div>
            </form>
        </section>

        <section class="min-w-0 xl:col-span-7" aria-labelledby="fact-result-title">
            @if ($generation)
                <div class="adm-card overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                        <div class="min-w-0">
                            <h2 id="fact-result-title" class="adm-section-title">Laporan Pemeriksaan</h2>
                            <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">{{ $generation->created_at->diffForHumans() }} · Model {{ $generation->meta['model'] ?? '-' }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <p class="text-[10px] font-bold uppercase tracking-widest text-stone-400">Skor</p>
                                <p class="font-display text-2xl font-bold leading-none {{ $scoreColor }}">{{ $score }}<span class="text-sm text-stone-400">/100</span></p>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5">
                        <div class="adm-card-soft p-4">
                            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-stone-400">Ringkasan</p>
                            <p class="mt-1.5 text-sm leading-relaxed text-stone-700 dark:text-stone-200">{{ $output['summary'] ?? '-' }}</p>
                        </div>

                        <h3 class="mt-5 text-[13px] font-bold uppercase tracking-wide text-stone-500 dark:text-stone-400">
                            Klaim Diperiksa ({{ count($output['claims'] ?? []) }})
                        </h3>
                        <div class="mt-2.5 space-y-2.5">
                            @forelse ($output['claims'] ?? [] as $claim)
                                @php $verdict = $verdictMap[$claim['verdict']] ?? $verdictMap['perlu_verifikasi']; @endphp
                                <div class="adm-card-soft p-3.5">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <p class="min-w-0 flex-1 text-sm font-semibold leading-snug text-stone-900 dark:text-stone-100">{{ $claim['claim'] }}</p>
                                        <span class="adm-chip shrink-0 {{ $verdict['class'] }}">{{ $verdict['label'] }}</span>
                                    </div>
                                    @if (!empty($claim['explanation']))
                                        <p class="mt-1.5 text-[13px] leading-relaxed text-stone-500 dark:text-stone-400">{{ $claim['explanation'] }}</p>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-stone-500 dark:text-stone-400">AI tidak menemukan klaim yang dapat diperiksa dari teks tersebut.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @else
                <div class="adm-card flex h-full min-h-[260px] flex-col items-center justify-center px-5 py-10 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-400 dark:bg-white/5">
                        <x-admin.icon name="shield" class="h-6 w-6" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-stone-600 dark:text-stone-300">Belum ada laporan pemeriksaan fakta.</p>
                    <p class="mt-1 max-w-sm text-xs leading-relaxed text-stone-500 dark:text-stone-400">Isi form di sebelah kiri untuk memeriksa artikel atau teks berita.</p>
                </div>
            @endif
        </section>
    </div>
</x-admin-layout>
