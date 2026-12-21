<x-admin-layout title="Role & Permission">
    <div x-data="rolesApp()">
        <x-admin.page-header
            eyebrow="Sistem"
            title="Role & Permission"
            description="Kelola peran pengguna dan atur hak akses tiap role.">
            <x-slot:actions>
                <button type="button" @click="openModal()" class="adm-btn adm-btn-primary">
                    <x-admin.icon name="plus" class="h-[18px] w-[18px]" /> Tambah Role
                </button>
            </x-slot:actions>
        </x-admin.page-header>

        {{-- Mobile cards --}}
        <div class="space-y-3 md:hidden">
            <template x-for="role in roles" :key="role.id">
                <article class="adm-card p-4">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                            <x-admin.icon name="shield" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-display text-base font-bold capitalize text-stone-900 dark:text-stone-100" x-text="role.name"></h3>
                            <p class="mt-0.5 text-[11px] text-stone-400">
                                <span x-text="(role.permissions || []).length"></span> permission
                                <span class="text-stone-300 dark:text-stone-600">·</span>
                                ID <span x-text="role.id"></span>
                            </p>
                            <div class="mt-2 flex flex-wrap gap-1">
                                <template x-for="perm in (role.permissions || []).slice(0, 4)" :key="perm.id">
                                    <span class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-500 dark:bg-white/5 dark:text-stone-400"
                                        x-text="formatPermission(perm.name)"></span>
                                </template>
                                <span x-show="(role.permissions || []).length > 4"
                                    class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-500 dark:bg-white/5 dark:text-stone-400"
                                    x-text="'+' + ((role.permissions || []).length - 4) + ' lainnya'"></span>
                                <span x-show="(role.permissions || []).length === 0" class="text-[11px] text-stone-400">Belum ada permission</span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3.5 grid grid-cols-2 gap-2 border-t border-stone-100 pt-3 dark:border-stone-800">
                        <button type="button" @click="editRole(role)" class="adm-btn adm-btn-sm adm-btn-secondary w-full">
                            <x-admin.icon name="edit" class="h-4 w-4" /> Edit
                        </button>
                        <form :action="`/admin/roles/${role.id}`" method="POST"
                            @submit.prevent="confirmDelete($event, role)">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="adm-btn adm-btn-sm adm-btn-danger-soft w-full">
                                <x-admin.icon name="trash" class="h-4 w-4" /> Hapus
                            </button>
                        </form>
                    </div>
                </article>
            </template>
            <template x-if="roles.length === 0">
                <div class="adm-card px-5 py-12 text-center">
                    <p class="text-sm text-stone-500 dark:text-stone-400">Belum ada role.</p>
                </div>
            </template>
        </div>

        {{-- Desktop table --}}
        <div class="adm-card hidden overflow-hidden md:block">
            <div class="adm-table-wrap">
                <table class="adm-table min-w-[720px]">
                    <thead>
                        <tr>
                            <th>Role</th>
                            <th>Permission</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="role in roles" :key="role.id">
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-stone-100 text-stone-500 dark:bg-white/5 dark:text-stone-400">
                                            <x-admin.icon name="shield" class="h-4 w-4" />
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold capitalize text-stone-900 dark:text-stone-100" x-text="role.name"></p>
                                            <p class="text-[11px] text-stone-400">ID <span x-text="role.id"></span></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex max-w-[420px] flex-wrap gap-1">
                                        <template x-for="perm in (role.permissions || []).slice(0, 5)" :key="perm.id">
                                            <span class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-500 dark:bg-white/5 dark:text-stone-400"
                                                x-text="formatPermission(perm.name)"></span>
                                        </template>
                                        <span x-show="(role.permissions || []).length > 5"
                                            class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[10px] font-medium text-stone-500 dark:bg-white/5 dark:text-stone-400"
                                            x-text="'+' + ((role.permissions || []).length - 5) + ' lainnya'"></span>
                                        <span x-show="(role.permissions || []).length === 0" class="text-xs text-stone-400">—</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" @click="editRole(role)" class="adm-icon-btn !h-9 !w-9" title="Edit" aria-label="Edit role">
                                            <x-admin.icon name="edit" class="h-4 w-4" />
                                        </button>
                                        <form :action="`/admin/roles/${role.id}`" method="POST"
                                            @submit.prevent="confirmDelete($event, role)">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="adm-icon-btn !h-9 !w-9 hover:!bg-red-50 hover:!text-red-600 dark:hover:!bg-red-500/10"
                                                title="Hapus" aria-label="Hapus role">
                                                <x-admin.icon name="trash" class="h-4 w-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <template x-if="roles.length === 0">
                            <tr>
                                <td colspan="3" class="py-12 text-center">
                                    <p class="text-sm text-stone-500 dark:text-stone-400">Belum ada role.</p>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ===== Modal Role ===== --}}
        <div x-show="modalOpen" x-cloak id="role-modal" class="fixed inset-0 z-[80] flex items-end justify-center sm:items-center sm:p-4"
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
                        <p class="mt-0.5 text-xs text-stone-500 dark:text-stone-400">Pilih permission yang dimiliki role ini.</p>
                    </div>
                    <button type="button" @click="closeModal()" class="adm-icon-btn !h-9 !w-9 shrink-0" aria-label="Tutup modal">
                        <x-admin.icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <form @submit.prevent="submitRole" class="flex min-h-0 flex-1 flex-col">
                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 py-4 sm:px-5">
                        <div x-show="formError" x-cloak class="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2.5 text-xs font-medium text-red-700 dark:border-red-500/25 dark:bg-red-500/10 dark:text-red-300" role="alert">
                            <x-admin.icon name="alert" class="mt-0.5 h-4 w-4 shrink-0" />
                            <span x-text="formError"></span>
                        </div>

                        <div>
                            <label for="role-name" class="adm-label">Nama Role <span class="text-silet-red">*</span></label>
                            <input id="role-name" type="text" x-model="roleName" placeholder="Contoh: moderator"
                                class="adm-input" required autocomplete="off">
                        </div>

                        <div>
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <span class="adm-label !mb-0">Permissions</span>
                                <span class="text-[11px] font-medium text-stone-400">
                                    <span x-text="rolePermissions.length"></span> dipilih
                                </span>
                            </div>
                            <div class="max-h-60 space-y-0.5 overflow-y-auto rounded-xl border border-stone-200 bg-stone-50/50 p-1.5 dark:border-stone-700 dark:bg-white/[0.02]">
                                <template x-for="perm in permissionsList" :key="perm.id">
                                    <label class="flex min-h-[44px] cursor-pointer items-center gap-3 rounded-lg px-2.5 py-2 transition hover:bg-white dark:hover:bg-white/[0.05]">
                                        <input type="checkbox" :value="perm.id" x-model="rolePermissions" class="adm-check shrink-0">
                                        <span class="min-w-0">
                                            <span class="block truncate text-sm font-medium text-stone-800 dark:text-stone-100" x-text="perm.label"></span>
                                            <span class="block truncate font-mono text-[10px] text-stone-400" x-text="perm.name"></span>
                                        </span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label for="new-permission" class="adm-label">Tambah Permission Baru</label>
                            <div class="flex gap-2">
                                <input id="new-permission" type="text" x-model="newPermission" placeholder="Contoh: kelola_iklan"
                                    class="adm-input min-w-0 flex-1" autocomplete="off"
                                    @keydown.enter.prevent="addPermission()">
                                <button type="button" @click="addPermission()" :disabled="addingPermission || !newPermission.trim()"
                                    class="adm-btn adm-btn-secondary shrink-0 disabled:cursor-not-allowed disabled:opacity-50">
                                    <x-admin.icon name="plus" class="h-4 w-4" />
                                    Tambah
                                </button>
                            </div>
                            <p class="adm-help">Permission baru langsung tercentang untuk role ini.</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-stone-100 bg-stone-50/70 px-4 py-3.5 dark:border-stone-800 dark:bg-white/[0.02] sm:px-5 adm-safe-bottom">
                        <button type="button" @click="closeModal()" class="adm-btn adm-btn-secondary flex-1 sm:flex-none">Batal</button>
                        <button type="submit" :disabled="saving" class="adm-btn adm-btn-primary flex-1 sm:flex-none">
                            <span x-show="!saving" class="inline-flex items-center gap-2">
                                <x-admin.icon name="save" class="h-[18px] w-[18px]" /> Simpan Role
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
        function rolesApp() {
            return {
                roles: @json($roles),
                permissionsList: @json($permissions),
                roleName: '',
                rolePermissions: [],
                newPermission: '',
                roleId: null,
                modalOpen: false,
                modalTitle: 'Tambah Role',
                saving: false,
                addingPermission: false,
                formError: '',

                formatPermission(name) {
                    return (name || '').replaceAll('_', ' ');
                },

                openModal() {
                    this.openModalReset();
                    this.modalTitle = 'Tambah Role';
                },

                openModalReset() {
                    this.modalOpen = true;
                    this.roleName = '';
                    this.rolePermissions = [];
                    this.roleId = null;
                    this.formError = '';
                },

                closeModal() {
                    if (this.saving) return;
                    this.modalOpen = false;
                    this.formError = '';
                },

                editRole(role) {
                    this.openModalReset();
                    this.roleId = role.id;
                    this.roleName = role.name;
                    this.rolePermissions = (role.permissions || []).map(p => p.id);
                    this.modalTitle = 'Edit Role';
                },

                confirmDelete(event, role) {
                    if (confirm(`Yakin mau hapus role ${role.name}?`)) {
                        event.target.submit();
                    }
                },

                submitRole() {
                    if (this.saving) return;
                    this.saving = true;
                    this.formError = '';

                    const url = this.roleId ? `/admin/roles/${this.roleId}` : '/admin/roles';
                    const method = this.roleId ? 'put' : 'post';

                    axios({
                        method: method,
                        url: url,
                        data: {
                            name: this.roleName,
                            permissions: this.rolePermissions,
                            _token: '{{ csrf_token() }}'
                        }
                    }).then(() => {
                        location.reload();
                    }).catch(err => {
                        console.error(err);
                        this.formError = err.response?.data?.message || 'Gagal menyimpan role.';
                    }).finally(() => {
                        this.saving = false;
                    });
                },

                addPermission() {
                    const name = this.newPermission.trim();
                    if (!name || this.addingPermission) return;
                    this.addingPermission = true;
                    this.formError = '';

                    axios.post('/admin/permissions', {
                        name: name,
                        _token: '{{ csrf_token() }}'
                    }).then(res => {
                        const permission = res.data.permission;
                        this.permissionsList.push(permission);
                        this.rolePermissions.push(permission.id);
                        this.newPermission = '';
                    }).catch(err => {
                        console.error(err);
                        this.formError = err.response?.data?.message || 'Gagal tambah permission.';
                    }).finally(() => {
                        this.addingPermission = false;
                    });
                }
            }
        }
    </script>
</x-admin-layout>
