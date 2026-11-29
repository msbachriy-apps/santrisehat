<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreSantriRequest;
use App\Http\Requests\UpdateSantriRequest;
use App\Models\Santri;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MasterSantriController extends Controller
{
    /**
     * Display a listing of santri with search and filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Santri::query();

        if ($request->filled('q')) {
            $search = (string) $request->input('q');
            $query->where(function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('id_santri', 'like', "%{$search}%")
                    ->orWhere('no_induk', 'like', "%{$search}%");
            });
        }

        if ($request->filled('asrama')) {
            $query->where('asrama', (string) $request->input('asrama'));
        }

        if ($request->filled('kelas')) {
            $query->where('kelas', (string) $request->input('kelas'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $perPage = max(1, min(100, (int) $request->input('per_page', 20)));
        $santri = $query->orderBy('nama', 'asc')->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $santri->items(),
            'meta' => [
                'current_page' => $santri->currentPage(),
                'per_page' => $santri->perPage(),
                'total' => $santri->total(),
                'last_page' => $santri->lastPage(),
            ],
        ]);
    }

    /**
     * Store a newly created santri with auto-generated PK if omitted.
     */
    public function store(StoreSantriRequest $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        if (empty($validated['id_santri'])) {
            $today = Carbon::now('Asia/Jakarta')->format('Ymd');
            $prefix = "SIS-{$today}-";

            $lastSantri = Santri::withTrashed()
                ->where('id_santri', 'like', "{$prefix}%")
                ->orderByDesc('id_santri')
                ->value('id_santri');

            $seq = 1;
            if ($lastSantri && preg_match('/-(\d{4})$/', (string) $lastSantri, $matches)) {
                $seq = ((int) $matches[1]) + 1;
            }

            $validated['id_santri'] = sprintf('%s%04d', $prefix, $seq);
        }

        $validated['created_by'] = $user?->id_user;

        /** @var Santri $santri */
        $santri = Santri::query()->create($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data santri berhasil ditambahkan.',
            'data' => $santri,
        ], 201);
    }

    /**
     * Display the specified santri.
     */
    public function show(string $id): JsonResponse
    {
        /** @var Santri $santri */
        $santri = Santri::query()->findOrFail($id);

        return response()->json([
            'status' => true,
            'data' => $santri,
        ]);
    }

    /**
     * Update the specified santri.
     */
    public function update(UpdateSantriRequest $request, string $id): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        /** @var Santri $santri */
        $santri = Santri::query()->findOrFail($id);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $validated['updated_by'] = $user?->id_user;

        $santri->update($validated);

        return response()->json([
            'status' => true,
            'message' => 'Data santri berhasil diperbarui.',
            'data' => $santri->fresh(),
        ]);
    }

    /**
     * Remove the specified santri (soft delete).
     */
    public function destroy(string $id): JsonResponse
    {
        /** @var Santri $santri */
        $santri = Santri::query()->findOrFail($id);
        $santri->delete();

        return response()->json([
            'status' => true,
            'message' => 'Data santri berhasil dihapus.',
        ]);
    }
}
