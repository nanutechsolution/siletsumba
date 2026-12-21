<x-admin-layout title="Pengguna">
    <div x-data="usersApp()" x-init="init()">
        <x-admin.page-header
            eyebrow="Sistem"
            title="Manajemen Pengguna"
            description="Kelola akun redaksi, peran, dan hak akses pengguna.">
            <x-slot:actions>
                <button type="button" @click="openAddUser()" class="adm-btn adm-btn-primary">
                    <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tambah Pengguna
                </button>
            </x-slot:actions>
        </x-admin.page-header>

        <div class="mb-4 flex items-center justify-between gap-2">
            <p class="text-xs font-medium text-stone-500 dark:text-stone-400">
                <span class="font-semibold text-stone-800 dark:text-stone-200" x-text="users.length"></span> pengguna terdaftar
            </p>
        </div>

        {{-- Mobile cards --}}
        <div class="space-y-3 md:hidden">
            <template x-for="user in users" :key="user.id">
                <article class="adm-card p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sumba-gold to-silet-red text-sm font-bold text-white"
                            x-text="initials(user.name)"></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-base font-bold leading-tight text-stone-900 dark:text-stone-100" x-text="user.name"></p>
                            <p class="truncate text-xs text-stone-500 dark:text-stone-400" x-text="user.email"></p>
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <template x-for="role in user.roles" :key="role.id">
                                    <span class="adm-chip bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-300" x-text="role.name"></span>
                                </template>
                                <span class="adm-chip bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                                    <span x-text="(user.permissions || []).length"></span> izin
                                </span>
                            </div>
                        </div>
                    </div>
                    <template x-if="(user.permissions || []).length > 0">
                        <div class="mt-3 flex flex-wrap gap-1">
                            <template x-for="perm in (user.permissions || []).slice(0, 4)" :key="perm">
                                <span class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-500 dark:bg-white/5 dark:text-stone-400" x-text="perm.replaceAll('_', ' ')"></span>
                            </template>
                            <span x-show="(user.permissions || []).length > 4"
                                class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-500 dark:bg-white/5 dark:text-stone-400"
                                x-text="'+' + ((user.permissions || []).length - 4) + ' lainnya'"></span>
                        </div>
                    </template>
                    <div class="mt-3.5 grid grid-cols-2 gap-2 border-t border-stone-100 pt-3 dark:border-stone-800">
                        <button type="button" @click="editUser(user)" class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                            <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                        </button>
                        <button type="button" @click="deleteUser(user)" class="adm-btn adm-btn-sm adm-btn-danger-soft w-full">
                            <x-admin.icon name="trash" class="h-4 w-4" /> Hapus
                        </button>
                    </div>
                </article>
            </template>
        </div>

        {{-- Desktop table --}}
        <div class="adm-card hidden overflow-hidden md:block">
            <div class="adm-table-wrap">
                <table class="adm-table min-w-[820px]">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>Permission</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="user in users" :key="user.id">
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sumba-gold to-silet-red text-xs font-bold text-white"
                                            x-text="initials(user.name)"></span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-stone-900 dark:text-stone-100" x-text="user.name"></p>
                                            <p class="truncate text-xs text-stone-500 dark:text-stone-400" x-text="user.email"></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="role in user.roles" :key="role.id">
                                            <span class="adm-chip bg-silet-red/10 text-silet-red dark:bg-silet-red/15 dark:text-red-300" x-text="role.name"></span>
                                        </template>
                                        <span x-show="!user.roles || user.roles.length === 0" class="text-xs text-stone-400">—</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        <template x-for="perm in (user.permissions || []).slice(0, 3)" :key="perm">
                                            <span class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-500 dark:bg-white/5 dark:text-stone-400" x-text="perm.replaceAll('_', ' ')"></span>
                                        </template>
                                        <span x-show="(user.permissions || []).length > 3"
                                            class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-500 dark:bg-white/5 dark:text-stone-400"
                                            x-text="'+' + ((user.permissions || []).length - 3)"></span>
                                        <span x-show="(user.permissions || []).length === 0" class="text-xs text-stone-400">—</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" @click="editUser(user)" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit pengguna">
                                            <x-admin.icon name="edit" class="h-4 w-4" />
                                        </button>
                                        <button type="button" @click="deleteUser(user)" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                            title="Hapus" aria-label="Hapus pengguna">
                                            <x-admin.icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <template x-if="users.length === 0">
                            <tr>
                                <td colspan="4" class="py-12 text-center">
                                    <p class="text-sm text-stone-500 dark:text-stone-400">Belum ada pengguna.</p>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ===== Modal Tambah / Edit Pengguna ===== --}}
        <div x-show="modalOpen" x-cloak id="user-modal" class="fixed inset-0 z-[80] flex items-end justify-center sm:items-center sm:p-4"
            role="dialog" aria-modal="true" :aria-label="modalTitle"
            @keydown.escape.window="closeModal()">
            <div x-show="modalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="closeModal()"></div>

            <div x-show="modalOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-6 opacity-0 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-y-0 opacity-100 sm:scale-100"
                x-transition:leave-end="translate-y-6 opacity-0 sm:translate-y-0 sm:scale-95"
                class="relative z-10 flex max-h-[92dvh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-stone-200 bg-white shadow-2xl dark:border-stone-700 dark:bg-[#1a1614] sm:rounded-2xl">

                <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-4 dark:border-stone-800 sm:px-5">
                    <div class="min-w-0">
                        <h2 class="font-display text-lg font-bold text-stone-900 dark:text-white" x-text="modalTitle"></h2>
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400" x-text="isAddMode ? 'Buat akun baru dan tetapkan role.' : 'Perbarui data dan role pengguna.'"></p>
                    </div>
                    <button type="button" @click="closeModal()" class="adm-icon-btn !h-9 !w-9 shrink-0" aria-label="Tutup modal">
                        <x-admin.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="saveUser()" class="flex min-h-0 flex-1 flex-col">
                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 py-4 sm:px-5">
                        <div x-show="formError" x-cloak class="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs font-medium text-red-700 dark:border-red-500/25 dark:bg-red-500/10 dark:text-red-300" role="alert">
                            <x-admin.icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                            <span x-text="formError"></span>
                        </div>

                        <div>
                            <label for="user-name" class="adm-label">Nama Lengkap <span class="text-silet-red">*</span></label>
                            <input id="user-name" type="text" x-model="formData.name" class="adm-input" placeholder="Nama pengguna" autocomplete="off">
                            <p class="adm-error" x-show="fieldErrors.name" x-text="fieldErrors.name"></p>
                        </div>

                        <div>
                            <label for="user-email" class="adm-label">Email <span class="text-silet-red">*</span></label>
                            <input id="user-email" type="email" x-model="formData.email" class="adm-input" placeholder="nama@siletsumba.com" autocomplete="off">
                            <p class="adm-error" x-show="fieldErrors.email" x-text="fieldErrors.email"></p>
                        </div>

                        <div x-show="isAddMode">
                            <label for="user-password" class="adm-label">Password <span class="text-silet-red">*</span></label>
                            <div class="relative">
                                <input id="user-password" :type="showPassword ? 'text' : 'password'" x-model="formData.password"
                                    class="adm-input pr-12" placeholder="Minimal 6 karakter" autocomplete="new-password">
                                <button type="button" @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-stone-400 hover:text-stone-700 dark:hover:text-stone-200"
                                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'">
                                    <x-admin.icon name="eye" class="h-[18px] w-[18px]" />
                                </button>
                            </div>
                            <p class="adm-error" x-show="fieldErrors.password" x-text="fieldErrors.password"></p>
                        </div>

                        <div>
                            <p class="adm-label">Role</p>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <template x-for="role in roles" :key="role.id">
                                    <label class="flex min-h-[48px] cursor-pointer items-center gap-3 rounded-xl border p-3 transition"
                                        :class="formData.roles.includes(role.name)
                                            ? 'border-silet-red bg-silet-red/[0.04] ring-1 ring-silet-red dark:bg-silet-red/10'
                                            : 'border-stone-200 bg-white hover:border-stone-300 dark:border-stone-700 dark:bg-white/[0.02]'">
                                        <input type="checkbox" :value="role.name" x-model="formData.roles" class="adm-check shrink-0">
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold capitalize text-stone-900 dark:text-stone-100" x-text="role.name"></span>
                                            <span class="block truncate text-[11px] text-stone-500 dark:text-stone-400"
                                                x-text="(role.permissions || []).length + ' permission'"></span>
                                        </span>
                                    </label>
                                </template>
                            </div>
                            <p class="adm-error" x-show="fieldErrors.roles" x-text="fieldErrors.roles"></p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-stone-100 bg-stone-50/70 px-4 py-3.5 dark:border-stone-800 dark:bg-white/[0.02] sm:px-5 adm-safe-bottom">
                        <button type="button" @click="closeModal()" class="adm-btn adm-btn-secondary flex-1 whitespace-nowrap sm:flex-none">Batal</button>
                        <button type="submit" :disabled="saving" class="adm-btn adm-btn-primary flex-[1.6] whitespace-nowrap sm:flex-none">
                            <span x-show="!saving" class="inline-flex items-center gap-2">
                                <x-admin.icon name="save" class="h-[18px] w-[18px]" />
                                <span x-text="isAddMode ? 'Simpan Pengguna' : 'Perbarui Pengguna'"></span>
                            </span>
                            <span x-show="saving" x-cloak class="inline-flex items-center gap-2">
                                <span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                Memproses...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function usersApp() {
            return {
                users: @json($users),
                roles: @json($roles),
                modalOpen: false,
                modalTitle: '',
                saving: false,
                showPassword: false,
                formError: '',
                fieldErrors: {},
                formData: {
                    id: null,
                    name: '',
                    email: '',
                    password: '',
                    roles: []
                },
                isAddMode: true,

                init() {
                    this.users = (this.users || []).map(u => this.normalizeUser(u));
                },

                normalizeUser(user) {
                    user.roles = user.roles || [];
                    if (!Array.isArray(user.permissions)) {
                        user.permissions = [...new Set(
                            user.roles.flatMap(r => (r.permissions || []).map(p => p.name))
                        )];
                    }
                    return user;
                },

                initials(name) {
                    return (name || '?').trim().split(/\s+/).slice(0, 2).map(w => w.charAt(0).toUpperCase()).join('');
                },

                resetErrors() {
                    this.formError = '';
                    this.fieldErrors = {};
                },

                openAddUser() {
                    this.modalTitle = 'Tambah Pengguna';
                    this.isAddMode = true;
                    this.showPassword = false;
                    this.resetErrors();
                    this.formData = {
                        id: null,
                        name: '',
                        email: '',
                        password: '',
                        roles: []
                    };
                    this.modalOpen = true;
                },

                editUser(user) {
                    this.modalTitle = 'Edit Pengguna';
                    this.isAddMode = false;
                    this.showPassword = false;
                    this.resetErrors();
                    this.formData = {
                        id: user.id,
                        name: user.name,
                        email: user.email,
                        password: '',
                        roles: (user.roles || []).map(r => r.name)
                    };
                    this.modalOpen = true;
                },

                closeModal() {
                    this.modalOpen = false;
                    this.resetErrors();
                    this.formData = {
                        id: null,
                        name: '',
                        email: '',
                        password: '',
                        roles: []
                    };
                },

                deleteUser(user) {
                    if (!confirm(`Apakah yakin ingin menghapus pengguna ${user.name}?`)) return;

                    axios.delete(`/admin/users/${user.id}`)
                        .then(() => {
                            this.users = this.users.filter(u => u.id !== user.id);
                        })
                        .catch(err => {
                            console.error(err);
                            alert(err.response?.data?.message || 'Gagal menghapus pengguna');
                        });
                },

                saveUser() {
                    if (this.saving) return;
                    this.saving = true;
                    this.resetErrors();

                    const url = this.isAddMode ? '/admin/users' : `/admin/users/${this.formData.id}`;
                    const method = this.isAddMode ? 'post' : 'put';

                    const payload = {
                        name: this.formData.name,
                        email: this.formData.email,
                        roles: this.formData.roles
                    };
                    if (this.isAddMode) payload.password = this.formData.password;

                    axios({
                        method: method,
                        url: url,
                        data: payload
                    })
                        .then(res => {
                            const user = this.normalizeUser(res.data.user);
                            if (this.isAddMode) {
                                this.users.push(user);
                            } else {
                                const index = this.users.findIndex(u => u.id === user.id);
                                if (index !== -1) this.users[index] = user;
                            }
                            this.closeModal();
                        })
                        .catch(err => {
                            if (err.response?.status === 422) {
                                const errors = err.response.data.errors || {};
                                const fields = {};
                                Object.keys(errors).forEach(key => {
                                    fields[key] = Array.isArray(errors[key]) ? errors[key][0] : errors[key];
                                });
                                this.fieldErrors = {
                                    name: fields.name || '',
                                    email: fields.email || '',
                                    password: fields.password || '',
                                    roles: fields.roles || ''
                                };
                                this.formError = err.response.data.message || 'Periksa kembali data yang diisi.';
                            } else {
                                this.formError = err.response?.data?.message || 'Gagal menyimpan pengguna.';
                            }
                        })
                        .finally(() => {
                            this.saving = false;
                        });
                }
            }
        }
    </script>
</x-admin-layout>
