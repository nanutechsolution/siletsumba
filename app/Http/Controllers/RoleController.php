<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->get();
        $permissions = Permission::all()->map(fn($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'label' => ucwords(str_replace('_', ' ', $p->name))
        ]);
        return view('admin.roles.index', compact('roles', 'permissions'));
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|unique:roles,name']);
        $role = Role::create(['name' => $request->name]);
        $permissions = Permission::whereIn('id', $request->permissions ?? [])->get();
        $role->syncPermissions($permissions);

        AuditLogger::record($role, 'role', 'created', 'Membuat role', [
            'permissions' => $role->permissions()->pluck('name')->values()->all(),
        ]);

        return redirect()->back()->with('success', 'Role berhasil ditambahkan!');
    }

    public function update(Request $request, Role $role)
    {
        $request->validate(['name' => 'required|string|unique:roles,name,' . $role->id]);

        $oldName = $role->name;
        $oldPermissions = $role->permissions()->pluck('name')->values()->all();

        $role->update(['name' => $request->name]);
        $permissions = Permission::whereIn('id', $request->permissions ?? [])->get();
        $role->syncPermissions($permissions);

        $newPermissions = $role->permissions()->pluck('name')->values()->all();

        $properties = [];
        if ($oldName !== $role->name) {
            $properties['old_name'] = $oldName;
            $properties['new_name'] = $role->name;
        }
        if ($oldPermissions !== $newPermissions) {
            $properties['old_permissions'] = $oldPermissions;
            $properties['new_permissions'] = $newPermissions;
        }

        if ($properties !== []) {
            AuditLogger::record($role, 'role', 'updated', 'Mengubah role', $properties);
        }

        return redirect()->back()->with('success', 'Role berhasil diperbarui!');
    }

    public function destroy(Role $role)
    {
        $properties = [
            'name' => $role->name,
            'permissions' => $role->permissions()->pluck('name')->values()->all(),
        ];

        $role->delete();

        AuditLogger::record($role, 'role', 'deleted', 'Menghapus role', $properties);

        return redirect()->back()->with('success', 'Role berhasil dihapus!');
    }
}
