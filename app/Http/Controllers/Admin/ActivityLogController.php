<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ad;
use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Page;
use App\Models\Prompt;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Support\SensitiveKey;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ActivityLogController extends Controller
{
    private const PER_PAGE = 15;

    /**
     * Label jenis log (log_name) yang dikenal di portal.
     *
     * @var array<string, string>
     */
    private const LOG_LABELS = [
        'article' => 'Berita',
        'category' => 'Kategori',
        'tag' => 'Tag',
        'page' => 'Halaman',
        'setting' => 'Pengaturan',
        'user' => 'Pengguna',
        'comment' => 'Komentar',
        'auth' => 'Sesi',
        'ad' => 'Iklan',
        'prompt' => 'Prompt',
        'role' => 'Role',
        'permission' => 'Izin',
    ];

    /**
     * Label event standar + event kustom portal.
     *
     * @var array<string, string>
     */
    private const EVENT_LABELS = [
        'created' => 'Dibuat',
        'updated' => 'Diubah',
        'deleted' => 'Dihapus',
        'restored' => 'Dipulihkan',
        'login' => 'Masuk',
        'logout' => 'Keluar',
        'role_changed' => 'Role diubah',
        'permission_changed' => 'Izin diubah',
    ];

    /**
     * Label kolom atribut yang ramah dibaca.
     *
     * @var array<string, string>
     */
    private const ATTRIBUTE_LABELS = [
        'title' => 'Judul',
        'slug' => 'Slug',
        'status' => 'Status',
        'scheduled_at' => 'Jadwal terbit',
        'excerpt' => 'Ringkasan',
        'category_id' => 'Kategori',
        'is_breaking' => 'Berita utama',
        'location_short' => 'Lokasi',
        'user_id' => 'Penulis',
        'published_by' => 'Diterbitkan oleh',
        'updated_by' => 'Diperbarui oleh',
        'name' => 'Nama',
        'color' => 'Warna',
        'key' => 'Kunci',
        'value' => 'Nilai',
        'show_in_footer' => 'Tampil di footer',
        'email' => 'Email',
        'role' => 'Role',
        'phone' => 'Nomor WhatsApp',
        'bio' => 'Bio',
        'is_active' => 'Aktif',
        'body' => 'Isi komentar',
        'article_id' => 'Artikel',
        'ip' => 'Alamat IP',
        'user_agent' => 'Perangkat',
        'old_roles' => 'Role lama',
        'new_roles' => 'Role baru',
        'old_permissions' => 'Izin lama',
        'new_permissions' => 'Izin baru',
        'permissions' => 'Izin',
        'content' => 'Konten',
        'prompt_template' => 'Template prompt',
        'button_text' => 'Teks tombol',
        'image' => 'Gambar',
        'url' => 'Tautan',
        'position' => 'Posisi',
        'description' => 'Deskripsi',
        'old_name' => 'Nama lama',
        'new_name' => 'Nama baru',
    ];

    /**
     * Nilai status yang diterjemahkan ke bahasa Indonesia.
     *
     * @var array<string, string>
     */
    private const VALUE_LABELS = [
        'published' => 'Diterbitkan',
        'draft' => 'Draf',
        'scheduled' => 'Terjadwal',
        'archived' => 'Arsip',
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];

    /**
     * Atribut internal yang tidak perlu ditampilkan.
     *
     * @var array<int, string>
     */
    private const IGNORED_ATTRIBUTES = ['id', 'created_at', 'updated_at', 'deleted_at'];

    public function index(Request $request): View
    {
        $eventFilter = $this->validOption($request->query('event'), array_keys(self::EVENT_LABELS));
        $logFilter = $this->validOption($request->query('log'), array_keys(self::LOG_LABELS));
        $searchFilter = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $fromFilter = $this->validDate($request->query('from'));
        $toFilter = $this->validDate($request->query('to'));
        $sortFilter = $request->query('sort') === 'oldest' ? 'oldest' : 'latest';

        if ($fromFilter && $toFilter && $fromFilter > $toFilter) {
            [$fromFilter, $toFilter] = [$toFilter, $fromFilter];
        }

        $today = now()->toDateString();
        $weekAgo = now()->subDays(6)->toDateString();

        $stats = [
            'total' => Activity::query()->count(),
            'today' => Activity::query()
                ->whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])
                ->count(),
            'week' => Activity::query()
                ->where('created_at', '>=', now()->subDays(6)->startOfDay())
                ->count(),
            'login' => Activity::query()->where('event', 'login')->count(),
        ];

        $query = Activity::query()->with(['causer', 'subject']);

        if ($eventFilter) {
            $query->where('event', $eventFilter);
        }

        if ($logFilter) {
            $query->where('log_name', $logFilter);
        }

        if ($fromFilter) {
            $query->where('created_at', '>=', Carbon::parse($fromFilter)->startOfDay());
        }

        if ($toFilter) {
            $query->where('created_at', '<=', Carbon::parse($toFilter)->endOfDay());
        }

        if ($searchFilter !== '') {
            $like = '%' . $searchFilter . '%';

            $query->where(function ($query) use ($like) {
                $query->where('description', 'like', $like)
                    ->orWhere('properties', 'like', $like)
                    ->orWhereHas('causer', function ($causerQuery) use ($like) {
                        $causerQuery->where('name', 'like', $like)
                            ->orWhere('email', 'like', $like);
                    })
                    ->orWhereHasMorph(
                        'subject',
                        [
                            Article::class,
                            Page::class,
                            Ad::class,
                            Category::class,
                            Tag::class,
                            User::class,
                            Prompt::class,
                            Role::class,
                            Permission::class,
                            Setting::class,
                            Comment::class,
                        ],
                        function ($subjectQuery, string $type) use ($like) {
                            if ($type === Comment::class) {
                                $subjectQuery->where(function ($commentQuery) use ($like) {
                                    $commentQuery->where('name', 'like', $like)
                                        ->orWhere('email', 'like', $like)
                                        ->orWhere('body', 'like', $like);
                                });

                                return;
                            }

                            $column = match ($type) {
                                Article::class, Page::class, Ad::class => 'title',
                                Category::class, Tag::class, User::class, Prompt::class, Role::class, Permission::class => 'name',
                                Setting::class => 'key',
                            };

                            $subjectQuery->where($column, 'like', $like);
                        }
                    );
            });
        }

        if ($sortFilter === 'oldest') {
            $query->oldest('created_at')->orderBy('id');
        } else {
            $query->latest('created_at')->orderByDesc('id');
        }

        $activities = $query->paginate(self::PER_PAGE)->withQueryString();

        $activities->setCollection(
            $activities->getCollection()->map(fn (Activity $activity) => $this->presentActivity($activity))
        );

        $filters = [
            'event' => $eventFilter,
            'log' => $logFilter,
            'q' => $searchFilter,
            'from' => $fromFilter,
            'to' => $toFilter,
            'sort' => $sortFilter,
        ];

        return view('admin.activity.index', [
            'activities' => $activities,
            'stats' => $stats,
            'filters' => $filters,
            'eventLabels' => self::EVENT_LABELS,
            'logLabels' => self::LOG_LABELS,
            'today' => $today,
            'weekAgo' => $weekAgo,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentActivity(Activity $activity): array
    {
        $event = (string) ($activity->event ?? 'updated');
        $logName = (string) ($activity->log_name ?? 'default');
        $logLabel = self::LOG_LABELS[$logName] ?? Str::title(str_replace(['_', '-'], ' ', $logName));
        $eventLabel = self::EVENT_LABELS[$event] ?? Str::title(str_replace(['_', '-'], ' ', $event));

        $causer = $activity->causer;
        $causerName = $causer?->name ?? 'Sistem';
        $causerEmail = $causer?->email ?? null;

        $subject = $activity->subject;
        $subjectLabel = $this->subjectLabel($subject, $logName, $activity->subject_id);
        if (! $subject) {
            $propertyName = $activity->properties?->get('name');
            if (is_string($propertyName) && trim($propertyName) !== '') {
                $subjectLabel = $propertyName;
            }
        }

        $rawDescription = trim((string) $activity->description);
        if ($rawDescription === '' || $rawDescription === $event || in_array($rawDescription, array_keys(self::EVENT_LABELS), true)) {
            $verb = match ($event) {
                'created' => 'Membuat',
                'updated' => 'Mengubah',
                'deleted' => 'Menghapus',
                'restored' => 'Memulihkan',
                default => $eventLabel,
            };
            $description = $verb . ' ' . $logLabel;
        } else {
            $description = $rawDescription;
        }

        $changes = $this->buildChanges($activity, $event, $logName);

        return [
            'id' => $activity->id,
            'log_name' => $logName,
            'log_label' => $logLabel,
            'event' => $event,
            'event_label' => $eventLabel,
            'event_tone' => $this->eventTone($event),
            'description' => $description,
            'subject_label' => $subjectLabel,
            'causer_name' => $causerName,
            'causer_email' => $causerEmail,
            'causer_initials' => $this->initialsFor($causerName),
            'created_at' => $activity->created_at,
            'changes' => $changes,
        ];
    }

    private function subjectLabel(?object $subject, string $logName, ?int $subjectId): ?string
    {
        if (! $subject) {
            return $subjectId ? '#' . $subjectId : null;
        }

        return match (true) {
            $subject instanceof Article, $subject instanceof Page, $subject instanceof Ad => $subject->title,
            $subject instanceof Category, $subject instanceof Tag, $subject instanceof User,
            $subject instanceof Prompt, $subject instanceof Role, $subject instanceof Permission => $subject->name,
            $subject instanceof Setting => $subject->key,
            $subject instanceof Comment => Str::limit(trim((string) $subject->name) ?: 'Komentar #' . $subject->id, 60),
            default => class_basename($subject) . ' #' . $subject->getKey(),
        };
    }

    /**
     * Susun daftar perubahan (lama → baru) yang siap ditampilkan.
     *
     * @return array<int, array{label: string, old: ?string, new: ?string, cleared: bool}>
     */
    private function buildChanges(Activity $activity, string $event, string $logName): array
    {
        $rawChanges = $activity->attribute_changes?->toArray() ?? [];
        $new = is_array($rawChanges['attributes'] ?? null) ? $rawChanges['attributes'] : [];
        $old = is_array($rawChanges['old'] ?? null) ? $rawChanges['old'] : [];

        $changes = [];

        $settingKey = '';
        if ($logName === 'setting') {
            $settingKey = (string) ($new['key'] ?? $old['key'] ?? $activity->subject?->key ?? '');
        }

        $keys = array_values(array_unique(array_merge(array_keys($new), array_keys($old))));
        foreach ($keys as $key) {
            if (in_array($key, self::IGNORED_ATTRIBUTES, true)) {
                continue;
            }

            $isSettingValue = $key === 'value' && $settingKey !== '' && SensitiveKey::isSensitive($settingKey);
            $isSensitiveKey = SensitiveKey::isSensitive((string) $key);

            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $new);

            if ($event === 'updated' && $hasOld && $hasNew && $old[$key] === $new[$key]) {
                continue;
            }

            if ($isSettingValue || $isSensitiveKey) {
                $oldValue = $hasOld ? $this->redactedValue($old[$key], false) : null;
                $newValue = $hasNew ? $this->redactedValue($new[$key], $event === 'updated') : null;
            } else {
                $oldValue = $hasOld ? $this->formatValue($key, $old[$key]) : null;
                $newValue = $hasNew ? $this->formatValue($key, $new[$key]) : null;
            }

            if ($event === 'updated' && $oldValue !== null && $newValue !== null && $oldValue === $newValue) {
                continue;
            }

            $changes[] = [
                'label' => self::ATTRIBUTE_LABELS[$key] ?? Str::title(str_replace('_', ' ', $key)),
                'old' => $oldValue,
                'new' => $newValue,
                'cleared' => $event === 'updated' && array_key_exists($key, $old) && $newValue === null,
            ];
        }

        // Event non-model (login, logout, perubahan role/izin) menyimpan info di properties.
        $properties = $activity->properties?->toArray() ?? [];
        if (! empty($properties)) {
            $handled = [];

            if (array_key_exists('old_roles', $properties) || array_key_exists('new_roles', $properties)) {
                $changes[] = [
                    'label' => 'Role',
                    'old' => $this->formatList($properties['old_roles'] ?? []),
                    'new' => $this->formatList($properties['new_roles'] ?? []),
                    'cleared' => false,
                ];
                $handled[] = 'old_roles';
                $handled[] = 'new_roles';
            }

            if (array_key_exists('old_permissions', $properties) || array_key_exists('new_permissions', $properties)) {
                $changes[] = [
                    'label' => 'Izin',
                    'old' => $this->formatList($properties['old_permissions'] ?? []),
                    'new' => $this->formatList($properties['new_permissions'] ?? []),
                    'cleared' => false,
                ];
                $handled[] = 'old_permissions';
                $handled[] = 'new_permissions';
            }

            if (array_key_exists('old_name', $properties) || array_key_exists('new_name', $properties)) {
                $changes[] = [
                    'label' => 'Nama',
                    'old' => $this->formatValue('name', $properties['old_name'] ?? null),
                    'new' => $this->formatValue('name', $properties['new_name'] ?? null),
                    'cleared' => false,
                ];
                $handled[] = 'old_name';
                $handled[] = 'new_name';
            }

            foreach ($properties as $key => $value) {
                if (in_array($key, $handled, true)) {
                    continue;
                }

                if (SensitiveKey::isSensitive((string) $key)) {
                    $changes[] = [
                        'label' => self::ATTRIBUTE_LABELS[$key] ?? Str::title(str_replace('_', ' ', (string) $key)),
                        'old' => null,
                        'new' => $value === null || $value === '' ? null : SensitiveKey::REDACTED,
                        'cleared' => false,
                    ];

                    continue;
                }

                $changes[] = [
                    'label' => self::ATTRIBUTE_LABELS[$key] ?? Str::title(str_replace('_', ' ', (string) $key)),
                    'old' => null,
                    'new' => $this->formatValue((string) $key, $value),
                    'cleared' => false,
                ];
            }
        }

        return $changes;
    }

    private function redactedValue(mixed $value, bool $preferUpdatedMarker): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (in_array($value, [SensitiveKey::REDACTED, SensitiveKey::UPDATED], true)) {
            return (string) $value;
        }

        return $preferUpdatedMarker ? SensitiveKey::UPDATED : SensitiveKey::REDACTED;
    }

    private function formatValue(string $key, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_array($value)) {
            return $this->formatList($value);
        }

        $string = (string) $value;

        if ($key === 'status' && isset(self::VALUE_LABELS[$string])) {
            return self::VALUE_LABELS[$string];
        }

        $isLongField = in_array($key, ['value', 'body', 'excerpt', 'bio', 'user_agent', 'content'], true);
        $limit = $key === 'user_agent' ? 60 : 90;

        return Str::limit($string, $isLongField ? $limit : 120, '…');
    }

    private function formatList(mixed $value): ?string
    {
        if (! is_array($value)) {
            return $value === null || $value === '' ? null : (string) $value;
        }

        $items = array_values(array_filter(array_map(fn ($item) => is_scalar($item) ? (string) $item : '', $value), fn ($item) => $item !== ''));

        return $items === [] ? null : implode(', ', $items);
    }

    private function eventTone(string $event): string
    {
        return match ($event) {
            'created', 'login' => 'emerald',
            'updated', 'restored', 'role_changed', 'permission_changed' => 'amber',
            'deleted' => 'rose',
            'logout' => 'stone',
            default => 'stone',
        };
    }

    private function initialsFor(?string $name): string
    {
        $initials = collect(preg_split('/\s+/', trim((string) $name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'S';
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function validOption(mixed $value, array $allowed): ?string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }

    private function validDate(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = Carbon::createFromFormat('Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
