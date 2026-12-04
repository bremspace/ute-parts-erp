<?php

namespace App\Modules\Rbac\Controllers;

use App\Models\User;
use App\Modules\Hr\Services\UserHrSyncService;
use App\Modules\Rbac\Models\Cabang;
use App\Modules\Rbac\Services\AuditService;
use App\Modules\Rbac\Services\DatabaseManagementService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RbacController extends Controller
{
    use ApiResponse;

    // [API: RBAC-01] List users
    public function index(Request $request)
    {
        $query = User::with('roles');

        // Scope to cabang_id if not super-admin
        $cabangId = session('cabang_id');
        if (! auth()->user()->hasRole('super-admin') && $cabangId) {
            $query->whereHas('cabangs', function ($q) use ($cabangId) {
                $q->where('cabang_id', $cabangId);
            });
        }

        $users = $query->paginate(20);

        return $this->success($users, 'Data pengguna berhasil diambil');
    }

    public function clearCache(): JsonResponse
    {
        try {
            $res = app(DatabaseManagementService::class)->clearServerCache();

            return $this->success(['message' => $res['message']], $res['message']);
        } catch (\Throwable $e) {
            return $this->error('Gagal membersihkan cache: '.$e->getMessage(), 500);
        }
    }

    // [API: RBAC-01] Create user
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|string',
            'cabang_ids' => 'required|array',
            'cabang_ids.*' => 'integer|exists:cabang,id',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
        ]);

        $user->assignRole($request->role);

        $cabangIds = array_map('intval', $request->cabang_ids);
        $syncData = [];
        foreach ($cabangIds as $idx => $cabangId) {
            $syncData[$cabangId] = ['is_default' => ($idx === 0)];
        }
        $user->cabangs()->sync($syncData);

        app(UserHrSyncService::class)->syncUserToKaryawan($user);

        app(AuditService::class)->catat(
            'User', 'create', $user->id,
            "User {$user->name} dibuat, role {$request->role}"
        );

        return $this->success($user->load('roles', 'cabangs'), 'Pengguna berhasil dibuat', 201);
    }

    // [API: RBAC-01] Update user
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,'.$user->id,
            'password' => 'sometimes|required|string|min:8',
            'role' => 'sometimes|required|string',
            'cabang_ids' => 'sometimes|required|array',
            'cabang_ids.*' => 'integer|exists:cabang,id',
        ]);

        if ($request->has('name')) {
            $user->name = $request->name;
        }
        if ($request->has('email')) {
            $user->email = $request->email;
        }
        if ($request->has('password')) {
            $user->password = bcrypt($request->password);
        }
        $user->save();

        if ($request->has('role')) {
            $user->syncRoles($request->role);
        }

        if ($request->has('cabang_ids')) {
            $user->cabangs()->sync($request->cabang_ids);
        }

        app(UserHrSyncService::class)->syncUserToKaryawan($user);

        app(AuditService::class)->catat(
            'User', 'update', $user->id,
            "User {$user->name} diperbarui"
        );

        return $this->success($user->load('roles', 'cabangs'), 'Pengguna berhasil diperbarui');
    }

    // [API: RBAC-02] My permissions
    public function permissions(Request $request)
    {
        $user = $request->user();

        return $this->success([
            'permissions' => $user->getAllPermissions()->pluck('name'),
            'roles' => $user->roles->pluck('name'),
            'cabang' => session('cabang_id') ? Cabang::find(session('cabang_id')) : null,
            'cabang_id' => session('cabang_id'),
        ], 'Data izin berhasil diambil');
    }

    /**
     * Stream unduhan berkas backup/snapshot langsung lewat HTTP agar tidak membebani memori Livewire.
     */
    public function downloadDatabaseBackup(string $filename, DatabaseManagementService $dbService): BinaryFileResponse
    {
        $user = auth()->user();
        if (! $user || (! $user->hasRole('super-admin') && ! $user->hasRole('owner'))) {
            abort(403, 'Akses ditolak: Hanya Super Admin dan Owner yang dapat mengunduh backup database.');
        }

        $safeName = basename($filename);
        if (! preg_match('/^(backup|snapshot)-[A-Za-z0-9._-]+\.(sql|sql\.gz|zip)$/', $safeName)) {
            abort(400, 'Nama berkas backup tidak valid.');
        }

        $path = $dbService->getBackupDirectory().DIRECTORY_SEPARATOR.$safeName;
        if (! is_file($path)) {
            abort(404, 'Berkas backup tidak ditemukan di server.');
        }

        return response()->download($path, $safeName);
    }
}
