<x-admin-layout title="Edit Komentar">
    <x-admin.page-header
        eyebrow="Interaksi Pembaca"
        title="Edit Komentar"
        :description="'Komentar dari ' . $comment->name . '.'"
        :actions="null">
    </x-admin.page-header>

    <div class="mx-auto max-w-3xl">
        <div class="adm-card p-4 sm:p-6">
            <div class="mb-5 flex flex-wrap items-center gap-2">
                <x-status-badge :status="$comment->status" />
                <span class="text-xs text-stone-400">{{ $comment->created_at->translatedFormat('d M Y, H:i') }}</span>
            </div>

            @if ($comment->article)
                <a href="{{ route('articles.show', $comment->article->slug) }}" target="_blank" rel="noopener"
                    class="mb-5 flex items-center gap-2.5 rounded-xl bg-stone-50 px-3.5 py-3 text-xs font-medium text-stone-600 transition hover:text-silet-red dark:bg-white/[0.03] dark:text-stone-300 dark:hover:text-red-400">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-stone-500 shadow-sm dark:bg-white/5 dark:text-stone-400">
                        <x-admin.icon name="newspaper" class="h-4 w-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-stone-400">Pada artikel</span>
                        <span class="block truncate font-semibold">{{ $comment->article->title }}</span>
                    </span>
                    <x-admin.icon name="external" class="h-4 w-4 shrink-0" />
                </a>
            @endif

            <form action="{{ route('admin.comments.update', $comment->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div>
                    <label for="body" class="adm-label">Isi Komentar</label>
                    <textarea name="body" id="body" rows="8" class="adm-input leading-relaxed" required>{{ old('body', $comment->body) }}</textarea>
                    @error('body')
                        <p class="adm-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2 border-t border-stone-100 pt-5 dark:border-stone-800 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('admin.comments.index') }}" class="adm-btn adm-btn-secondary">
                        <x-admin.icon name="arrow-left" class="h-4 w-4" /> Kembali
                    </a>
                    <button type="submit" class="adm-btn adm-btn-primary">
                        <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Perbarui Komentar
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
