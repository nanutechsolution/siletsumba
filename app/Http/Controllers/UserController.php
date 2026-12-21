<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use App\Models\User;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('roles.permissions')->get();
        $roles = Role::with('permissions')->get();
        // ambil permissions dari roles untuk frontend
        $users->transform(function ($user) {
            $userPermissions = $user->roles->flatMap(fn($r) => $r->permissions)->pluck('name')->unique();
            $user->permissions = $userPermissions;
            return $user;
        });

        return view('admin.users.index', compact('users', 'roles'));
    }


    public function assignRoles(Request $request, User $user)
    {
        $before = $user->getRoleNames()->values()->all();
        $user->syncRoles($request->roles ?? []);
        $after = $user->getRoleNames()->values()->all();

        if ($before !== $after) {
            $this->logAccessChange($user, 'role_changed', 'Mengubah role pengguna', [
                'old_roles' => $before,
                'new_roles' => $after,
            ]);
        }

        return response()->json(['success' => true, 'roles' => $user->roles]);
    }

    public function assignPermissions(Request $request, User $user)
    {
        $before = $user->getDirectPermissions()->pluck('name')->values()->all();
        $user->syncPermissions($request->permissions ?? []);
        $after = $user->getDirectPermissions()->pluck('name')->values()->all();

        if ($before !== $after) {
            $this->logAccessChange($user, 'permission_changed', 'Mengubah izin langsung pengguna', [
                'old_permissions' => $before,
                'new_permissions' => $after,
            ]);
        }

        return response()->json(['success' => true, 'permissions' => $user->permissions]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'roles' => 'array'
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => bcrypt($data['password'])
        ]);

        if (!empty($data['roles'])) {
            $user->syncRoles($data['roles']);
            $this->logAccessChange($user, 'role_changed', 'Mengubah role pengguna', [
                'old_roles' => [],
                'new_roles' => $user->getRoleNames()->values()->all(),
            ]);
        }

        $user->load('roles.permissions');

        return response()->json(['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'roles' => 'array'
        ]);

        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        $before = $user->getRoleNames()->values()->all();
        $user->syncRoles($data['roles'] ?? []);
        $after = $user->getRoleNames()->values()->all();

        if ($before !== $after) {
            $this->logAccessChange($user, 'role_changed', 'Mengubah role pengguna', [
                'old_roles' => $before,
                'new_roles' => $after,
            ]);
        }

        $user->load('roles.permissions');

        return response()->json(['user' => $user]);
    }

    public function destroy(User $user)
    {
        $user->delete();
        return response()->json(['message' => 'User berhasil dihapus']);
    }

    /**
     * Catat perubahan role/izin (relasi Spatie tidak memicu event model User).
     */
    private function logAccessChange(User $user, string $event, string $description, array $properties = []): void
    {
        AuditLogger::record($user, 'user', $event, $description, $properties);
    }
}
