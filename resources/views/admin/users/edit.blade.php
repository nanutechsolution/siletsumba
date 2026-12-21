<x-admin-layout title="Edit Pengguna">
    <x-admin.page-header
        eyebrow="Sistem"
        title="Edit Pengguna"
        :description="'Perbarui data pengguna ' . $user->name . '.'"
        :actions="null">
    </x-admin.page-header>

    <livewire:user-edit :user="$user" />
</x-admin-layout>
