<?php

namespace App\Http\Controllers;

use App\Models\Space;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    // =========================================================================
    // BAGIAN JIWA — Dashboard Inventaris, Denah Admin, & Update Data Ruang
    // =========================================================================

    /**
     * Menampilkan metrik analitik & tabel manajemen 88 unit (/admin/dashboard)
     */
    public function dashboard(Request $request): View
    {
        $allSpaces = Space::orderBy('id')->get();

        $totalUnits       = $allSpaces->count();
        $availableUnits   = $allSpaces->where('status', 'available')->count();
        $occupiedUnits    = $allSpaces->where('status', 'occupied')->count();
        $maintenanceUnits = $allSpaces->where('status', 'maintenance')->count();

        $individualCount  = $allSpaces->where('category', 'Individual Desk')->count();
        $meetingCount     = $allSpaces->where('category', 'Meeting Room')->count();

        $individualPercent = $totalUnits > 0 ? round(($individualCount / $totalUnits) * 100, 1) : 0;
        $meetingPercent    = $totalUnits > 0 ? round(($meetingCount / $totalUnits) * 100, 1) : 0;

        // Potensi pendapatan maksimal per jam dari seluruh unit (dan unit non-maintenance)
        $maxHourlyRevenue       = (int) $allSpaces->sum('price');
        $activeHourlyRevenue    = (int) $allSpaces->where('status', '!=', 'maintenance')->sum('price');

        // Filter opsional untuk tabel inventaris via query string
        $query = Space::query()->orderBy('id');

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('floor') && $request->floor !== 'all') {
            $query->where('floor', $request->floor);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('unit_id', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('floor', 'like', "%{$search}%");
            });
        }

        $spaces = $query->get();

        $metrics = [
            'total'                 => $totalUnits,
            'available'             => $availableUnits,
            'occupied'              => $occupiedUnits,
            'maintenance'           => $maintenanceUnits,
            'individual_count'      => $individualCount,
            'individual_percent'    => $individualPercent,
            'meeting_count'         => $meetingCount,
            'meeting_percent'       => $meetingPercent,
            'max_hourly_revenue'    => $maxHourlyRevenue,
            'active_hourly_revenue' => $activeHourlyRevenue,
        ];

        return view('admin.dashboard', [
            'spaces'    => $spaces,
            'allSpaces' => $allSpaces,
            'metrics'   => $metrics,
        ]);
    }

    /**
     * Menampilkan halaman pemantauan denah interaktif mode Admin (/admin/denah)
     */
    public function denah(): View
    {
        $spaces = Space::orderBy('id')->get();

        return view('admin.denah', [
            'spaces'      => $spaces,
            'defaultDate' => now()->toDateString(),
        ]);
    }

    /**
     * Menyimpan perubahan detail unit dari Modal Edit (PUT /admin/spaces/{space})
     */
    public function updateSpace(Request $request, Space $space): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'price'      => ['required', 'integer', 'min:0'],
            'facilities' => ['nullable', 'string'],
            'status'     => ['required', 'in:available,occupied,maintenance'],
        ]);

        $space->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Unit {$space->code} berhasil diperbarui.",
                'data'    => $space->fresh(),
            ]);
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('success', "Unit {$space->code} berhasil diperbarui.");
    }

    /**
     * Mengubah status ketersediaan unit secara cepat dari tabel (PATCH /admin/spaces/{space}/status)
     */
    public function updateSpaceStatus(Request $request, Space $space): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:available,occupied,maintenance'],
        ]);

        $space->update(['status' => $validated['status']]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Status unit {$space->code} diubah menjadi {$space->status}.",
                'data'    => $space->fresh(),
            ]);
        }

        return redirect()
            ->back()
            ->with('success', "Status unit {$space->code} diubah menjadi {$space->status}.");
    }

    /**
     * Mengembalikan status seluruh 88 unit menjadi available (POST /admin/spaces/set-all-available)
     */
    public function setAllAvailable(Request $request): JsonResponse|RedirectResponse
    {
        Space::query()->update(['status' => 'available']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Seluruh 88 unit berhasil diatur menjadi tersedia (available).',
            ]);
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'Seluruh 88 unit berhasil diatur menjadi tersedia (available).');
    }

    // =========================================================================
    // BAGIAN ULIL — Manajemen Transaksi, Verifikasi, Pembatalan, & Export CSV
    // =========================================================================

    public function transaksi(): View
    {
        return view('admin.transaksi');
    }
}