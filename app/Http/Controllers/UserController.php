<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of users across 7 RBAC roles.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = User::query();

        if ($request->filled('q')) {
            $search = (string) $request->input('q');
            $query->where(function ($q) use ($search): void {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', (string) $request->input('role'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $users = $query->orderBy('id_user', 'asc')->paginate($perPage)->withQueryString();

        $stats = [
            'total' => User::count(),
            'admin' => User::where('role', 'ADMIN')->count(),
            'admin_master' => User::where('role', 'ADMIN_MASTER')->count(),
            'medis' => User::whereIn('role', ['DOKTER', 'PERAWAT'])->count(),
            'farmasi' => User::where('role', 'APOTEKER')->count(),
            'aktif' => User::where('status', 'AKTIF')->count(),
        ];

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'data' => $users->items(),
                'meta' => [
                    'current_page' => $users->currentPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                    'last_page' => $users->lastPage(),
                ],
                'stats' => $stats,
            ]);
        }

        return view('users.index', [
            'users' => $users,
            'stats' => $stats,
            'roles' => UserRole::cases(),
            'statuses' => UserStatus::cases(),
            'search' => $request->input('q', ''),
            'roleFilter' => $request->input('role', ''),
            'statusFilter' => $request->input('status', ''),
        ]);
    }

    /**
     * Store a newly created user with hashed password.
     */
    public function store(StoreUserRequest $request): JsonResponse|RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $request->user();

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $validated['password'] = Hash::make((string) $validated['password']);
        $validated['created_by'] = $currentUser?->id_user;

        /** @var User $user */
        $user = User::query()->create($validated);

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'message' => 'User baru berhasil didaftarkan.',
                'data' => $user,
            ], 201);
        }

        return redirect()->route('users.index')
            ->with('success', "Pengguna {$user->nama_lengkap} (@{$user->username}) berhasil ditambahkan.");
    }

    /**
     * Display the specified user.
     */
    public function show(int $id): JsonResponse
    {
        /** @var User $user */
        $user = User::query()->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $user,
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateUserRequest $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $request->user();

        /** @var User $user */
        $user = User::query()->findOrFail($id);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make((string) $validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['updated_by'] = $currentUser?->id_user;
        $user->update($validated);

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'message' => 'Data user berhasil diperbarui.',
                'data' => $user->fresh(),
            ]);
        }

        return redirect()->route('users.index')
            ->with('success', "Data pengguna {$user->nama_lengkap} berhasil diperbarui.");
    }

    /**
     * Remove the specified user (soft delete).
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        /** @var User|null $currentUser */
        $currentUser = $request->user();

        if ($currentUser && (int) $currentUser->id_user === $id) {
            if ($request->expectsJson() && ! $request->acceptsHtml()) {
                throw ValidationException::withMessages([
                    'id_user' => 'Tidak dapat menghapus akun Anda sendiri yang sedang aktif.',
                ]);
            }
            return redirect()->route('users.index')
                ->with('error', 'Tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        /** @var User $user */
        $user = User::query()->findOrFail($id);
        $user->delete();

        if ($request->expectsJson() && ! $request->acceptsHtml()) {
            return response()->json([
                'status' => true,
                'message' => 'User berhasil dihapus.',
            ]);
        }

        return redirect()->route('users.index')
            ->with('success', "Akun pengguna {$user->nama_lengkap} berhasil dinonaktifkan/dihapus.");
    }
}
