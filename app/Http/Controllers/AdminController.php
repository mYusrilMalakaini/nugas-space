<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Space;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
    // BAGIAN YUSRIL — Manajemen Transaksi, Verifikasi, Pembatalan, & Export CSV
    // =========================================================================

    /**
     * Menampilkan halaman Manajemen Transaksi & Monitoring 88 Unit (/admin/transaksi)
     * Daftar Transaksi Reservasi menggunakan page-based pagination (10 data per halaman)
     * dengan payload hemat (summary SQL + halaman aktif + monitoring per tanggal).
     */
    public function transaksi(Request $request): View|JsonResponse
    {
        Booking::expireStalePendingBookings();

        $monitorDate = trim((string) $request->query('monitor_date', now()->toDateString()));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $monitorDate)) {
            $monitorDate = now()->toDateString();
        }

        $partial = (string) $request->query('partial', '');

        if ($request->expectsJson() && $partial === 'table') {
            return response()->json([
                'success'   => true,
                'paginated' => $this->getPaginatedTransactions($request, 10),
            ]);
        }

        $spaces = Space::orderBy('id')->get()->map(fn (Space $space) => [
            'id'              => $space->id,
            'unit_id'         => $space->unit_id,
            'code'            => $space->code,
            'name'            => $space->name,
            'category'        => $space->category,
            'floor'           => $space->floor,
            'physical_status' => $space->status,
        ])->values();

        if ($request->expectsJson() && $partial === 'monitor') {
            return response()->json([
                'success'             => true,
                'monitor_date'        => $monitorDate,
                'monitoring_bookings' => $this->getMonitoringBookings($monitorDate),
                'spaces'              => $spaces,
            ]);
        }

        $summary               = $this->getTransactionSummary();
        $paginatedTransactions = $this->getPaginatedTransactions($request, 10);
        $monitoringBookings    = $this->getMonitoringBookings($monitorDate);

        if ($request->expectsJson()) {
            return response()->json([
                'success'             => true,
                'summary'             => $summary,
                'paginated'           => $paginatedTransactions,
                'monitor_date'        => $monitorDate,
                'monitoring_bookings' => $monitoringBookings,
                'spaces'              => $spaces,
            ]);
        }

        return view('admin.transaksi', [
            'summary'               => $summary,
            'paginatedTransactions' => $paginatedTransactions,
            'monitorDate'           => $monitorDate,
            'monitoringBookings'    => $monitoringBookings,
            'spaces'                => $spaces,
        ]);
    }

    /**
     * Memverifikasi pembayaran transaksi dengan proteksi anti-bentrok jadwal (PATCH /admin/transaksi/{booking}/verify)
     */
    public function verifyTransaction(Request $request, Booking $booking): JsonResponse|RedirectResponse
    {
        return DB::transaction(function () use ($request, $booking) {
            $lockedBooking = Booking::with(['space', 'user'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($lockedBooking->status === 'verified') {
                return $this->transactionActionResponse($request, false, 'Transaksi ini sudah terverifikasi sebelumnya.', 422);
            }

            if ($lockedBooking->status === 'cancelled') {
                return $this->transactionActionResponse($request, false, 'Transaksi yang sudah dibatalkan tidak dapat diverifikasi.', 422);
            }

            $bookingDate = $lockedBooking->booking_date->toDateString();

            // Pastikan belum ada transaksi lain yang sudah TERVERIFIKASI pada unit, tanggal, dan irisan jam yang sama
            $hasVerifiedConflict = Booking::where('id', '!=', $lockedBooking->id)
                ->where('space_id', $lockedBooking->space_id)
                ->whereDate('booking_date', $bookingDate)
                ->where('status', 'verified')
                ->where('start_time', '<', $lockedBooking->end_time)
                ->where('end_time', '>', $lockedBooking->start_time)
                ->lockForUpdate()
                ->exists();

            if ($hasVerifiedConflict) {
                $unitCode = $lockedBooking->space?->code ?? 'Unit ini';
                return $this->transactionActionResponse(
                    $request,
                    false,
                    "Gagal verifikasi! {$unitCode} sudah memiliki transaksi terverifikasi pada tanggal dan jam tersebut.",
                    422
                );
            }

            $lockedBooking->update([
                'status'      => 'verified',
                'verified_at' => now(),
            ]);

            // Tambahkan cashback poin ke akun pelanggan saat pembayaran resmi diverifikasi
            if ($lockedBooking->user && $lockedBooking->points_earned > 0) {
                $lockedBooking->user->increment('points', (int) $lockedBooking->points_earned);
            }

            if ($lockedBooking->user_id) {
                $spaceLabel = $lockedBooking->space?->name ?? 'Ruangan';
                BookingNotification::create([
                    'user_id'     => $lockedBooking->user_id,
                    'booking_id'  => $lockedBooking->id,
                    'type'        => 'success',
                    'title'       => 'Pembayaran Terverifikasi!',
                    'description' => "Pembayaran reservasi {$lockedBooking->booking_code} ({$spaceLabel}) telah diverifikasi admin. Selamat belajar di Urban Space!",
                ]);
            }

            // Otomatis batalkan transaksi pending lain yang bentrok di unit, tanggal, dan jam yang sama agar tidak bisa diverifikasi ganda
            $conflictingPendings = Booking::where('id', '!=', $lockedBooking->id)
                ->where('space_id', $lockedBooking->space_id)
                ->whereDate('booking_date', $bookingDate)
                ->whereIn('status', ['pending_payment', 'waiting_verification'])
                ->where('start_time', '<', $lockedBooking->end_time)
                ->where('end_time', '>', $lockedBooking->start_time)
                ->lockForUpdate()
                ->get();

            foreach ($conflictingPendings as $conflict) {
                $conflict->update(['status' => 'cancelled']);
                $refundedPoints = $conflict->refundPointsIfNeeded();

                if ($conflict->user_id) {
                    $refundInfo = $refundedPoints > 0
                        ? " Sebanyak {$refundedPoints} poin telah dikembalikan ke saldo kamu."
                        : '';

                    BookingNotification::create([
                        'user_id'     => $conflict->user_id,
                        'booking_id'  => $conflict->id,
                        'type'        => 'warning',
                        'title'       => 'Reservasi Dibatalkan (Slot Terisi)',
                        'description' => "Reservasi {$conflict->booking_code} dibatalkan karena slot waktu tersebut telah lebih dulu terverifikasi oleh pemesan lain.{$refundInfo}",
                    ]);
                }
            }

            // Kirim email E-Ticket otomatis ke pemesan setelah verifikasi admin berhasil di-commit
            $bookingForMail = $lockedBooking->fresh('space');
            DB::afterCommit(function () use ($bookingForMail) {
                $bookingForMail?->sendInvoiceEmailSafely();
            });

            return $this->transactionActionResponse(
                $request,
                true,
                "Transaksi {$lockedBooking->booking_code} berhasil diverifikasi dan E-Ticket telah dikirim ke email pemesan!"
            );
        });
    }

    /**
     * Membatalkan transaksi reservasi agar kursi kembali tersedia di denah (PATCH /admin/transaksi/{booking}/cancel)
     */
    public function cancelTransaction(Request $request, Booking $booking): JsonResponse|RedirectResponse
    {
        return DB::transaction(function () use ($request, $booking) {
            $lockedBooking = Booking::with('space')
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($lockedBooking->status === 'cancelled') {
                return $this->transactionActionResponse($request, false, 'Transaksi ini sudah dibatalkan.', 422);
            }

            if ($lockedBooking->status === 'verified') {
                return $this->transactionActionResponse($request, false, 'Transaksi yang sudah terverifikasi tidak dapat dibatalkan.', 422);
            }

            $lockedBooking->update([
                'status' => 'cancelled',
            ]);

            $refundedPoints = $lockedBooking->refundPointsIfNeeded();

            if ($lockedBooking->user_id) {
                $spaceLabel = $lockedBooking->space?->name ?? 'Ruangan';
                $refundInfo = $refundedPoints > 0
                    ? " Sebanyak {$refundedPoints} poin telah dikembalikan ke saldo kamu."
                    : '';

                BookingNotification::create([
                    'user_id'     => $lockedBooking->user_id,
                    'booking_id'  => $lockedBooking->id,
                    'type'        => 'warning',
                    'title'       => 'Reservasi Dibatalkan',
                    'description' => "Reservasi {$lockedBooking->booking_code} ({$spaceLabel}) telah dibatalkan oleh admin.{$refundInfo}",
                ]);
            }

            $refundMsg = $refundedPoints > 0
                ? " ({$refundedPoints} poin dikembalikan ke pemesan)."
                : '.';

            return $this->transactionActionResponse(
                $request,
                true,
                "Transaksi {$lockedBooking->booking_code} telah dibatalkan{$refundMsg}"
            );
        });
    }

    /**
     * Mengunduh laporan seluruh transaksi dari MySQL dalam format CSV (GET /admin/transaksi/export)
     */
    public function exportCsv(): StreamedResponse
    {
        $filename = 'laporan-transaksi-urban-space-' . now()->format('Y-m-d') . '.csv';
        $bookings = Booking::with('space')->latest()->get();

        return response()->streamDownload(function () use ($bookings) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM supaya rapi saat dibuka di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Booking',
                'Nama Pemesan',
                'Email Pemesan',
                'Kode Unit',
                'Nama Ruang',
                'Tanggal',
                'Jam Mulai',
                'Jam Selesai',
                'Durasi (Jam)',
                'Metode Pembayaran',
                'Provider Pembayaran',
                'Total (IDR)',
                'Cashback Poin',
                'Status',
                'Dibuat Pada',
                'Diverifikasi Pada',
            ]);

            foreach ($bookings as $booking) {
                fputcsv($handle, array_map(
                    fn ($cell) => $this->sanitizeCsvCell($cell),
                    [
                        $booking->booking_code,
                        $booking->customer_name,
                        $booking->customer_email ?? '-',
                        $booking->space?->code ?? '-',
                        $booking->space?->name ?? '-',
                        $booking->booking_date?->format('Y-m-d'),
                        substr((string) $booking->start_time, 0, 5),
                        substr((string) $booking->end_time, 0, 5),
                        $booking->duration,
                        $booking->payment_method,
                        $booking->payment_provider ?? '-',
                        $booking->total_price,
                        $booking->points_earned,
                        $this->formatStatusLabel($booking->status),
                        $booking->created_at?->format('Y-m-d H:i:s'),
                        $booking->verified_at?->format('Y-m-d H:i:s') ?? '-',
                    ]
                ));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    private function getTransactionSummary(): array
    {
        $total = Booking::count();
        $pending = Booking::whereIn('status', ['pending_payment', 'waiting_verification'])->count();
        $verified = Booking::where('status', 'verified')->count();
        $verifiedRevenue = (int) Booking::where('status', 'verified')->sum('total_price');

        $cashCount = Booking::where('status', '!=', 'cancelled')
            ->where('payment_method', 'cash')
            ->count();
        $cashRevenue = (int) Booking::where('status', 'verified')
            ->where('payment_method', 'cash')
            ->sum('total_price');

        $noncashCount = Booking::where('status', '!=', 'cancelled')
            ->where('payment_method', 'noncash')
            ->count();
        $noncashRevenue = (int) Booking::where('status', 'verified')
            ->where('payment_method', 'noncash')
            ->sum('total_price');

        return [
            'total_transactions'    => $total,
            'pending_transactions'  => $pending,
            'verified_transactions' => $verified,
            'verified_revenue'      => $verifiedRevenue,
            'cash_count'            => $cashCount,
            'cash_revenue'          => $cashRevenue,
            'noncash_count'         => $noncashCount,
            'noncash_revenue'       => $noncashRevenue,
        ];
    }

    private function getMonitoringBookings(string $date)
    {
        return Booking::with('space:id,unit_id,code,name')
            ->whereDate('booking_date', $date)
            ->where('status', '!=', 'cancelled')
            ->get()
            ->map(fn (Booking $booking) => [
                'db_id'         => $booking->id,
                'booking_code'  => $booking->booking_code,
                'customer_name' => $booking->customer_name,
                'unit_id'       => $booking->space?->unit_id ?? '-',
                'date'          => $booking->booking_date?->format('Y-m-d'),
                'start_time'    => substr((string) $booking->start_time, 0, 5),
                'end_time'      => substr((string) $booking->end_time, 0, 5),
                'status'        => $booking->status,
            ])
            ->values();
    }

    private function formatTransaction(Booking $booking, bool $hasVerifiedConflict = false): array
    {
        return [
            'db_id'                 => $booking->id,
            'booking_code'          => $booking->booking_code,
            'customer_name'         => $booking->customer_name,
            'customer_email'        => $booking->customer_email ?? '-',
            'unit_id'               => $booking->space?->unit_id ?? '-',
            'space_code'            => $booking->space?->code ?? '-',
            'space_name'            => $booking->space?->name ?? 'Ruangan',
            'category'              => $booking->space?->category ?? '-',
            'date'                  => $booking->booking_date?->format('Y-m-d'),
            'start_time'            => substr((string) $booking->start_time, 0, 5),
            'end_time'              => substr((string) $booking->end_time, 0, 5),
            'duration'              => (int) $booking->duration,
            'payment_method'        => $booking->payment_method,
            'payment_provider'      => $booking->payment_provider ?? '-',
            'total_price'           => (int) $booking->total_price,
            'points_earned'         => (int) $booking->points_earned,
            'status'                => $booking->status,
            'status_label'          => $this->formatStatusLabel($booking->status),
            'has_verified_conflict' => $hasVerifiedConflict,
            'created_at'            => $booking->created_at?->toIso8601String(),
            'verified_at'           => $booking->verified_at?->toIso8601String(),
        ];
    }

    private function getPaginatedTransactions(Request $request, int $perPage = 10): array
    {
        $query = Booking::with('space')->latest();

        $status = trim((string) $request->query('status', 'all'));
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhereHas('space', function ($spaceQuery) use ($search) {
                        $spaceQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        $requestedPage = max(1, (int) $request->query('page', 1));
        $paginator     = $query->paginate($perPage, ['*'], 'page', $requestedPage)->withQueryString();

        if ($requestedPage > $paginator->lastPage() && $paginator->lastPage() >= 1) {
            $paginator = $query->paginate($perPage, ['*'], 'page', $paginator->lastPage())->withQueryString();
        }

        $pageBookings = $paginator->getCollection();

        // Hitung konflik jadwal hanya terhadap booking verified pada tanggal & ruang di halaman aktif
        $pendingItems = $pageBookings->filter(
            fn (Booking $b) => in_array($b->status, ['pending_payment', 'waiting_verification'], true)
        );

        $verifiedBySpaceDate = collect();
        if ($pendingItems->isNotEmpty()) {
            $spaceIds = $pendingItems->pluck('space_id')->unique()->values();
            $dates    = $pendingItems->map(fn (Booking $b) => $b->booking_date?->toDateString())->filter()->unique()->values();

            $verifiedBySpaceDate = Booking::whereIn('space_id', $spaceIds)
                ->whereIn('booking_date', $dates)
                ->where('status', 'verified')
                ->get(['id', 'space_id', 'booking_date', 'start_time', 'end_time']);
        }

        $items = $pageBookings
            ->map(function (Booking $booking) use ($verifiedBySpaceDate) {
                $hasConflict = false;
                if (in_array($booking->status, ['pending_payment', 'waiting_verification'], true)) {
                    $bDate = $booking->booking_date?->toDateString();
                    $hasConflict = $verifiedBySpaceDate->contains(function (Booking $other) use ($booking, $bDate) {
                        return $other->id !== $booking->id
                            && $other->space_id === $booking->space_id
                            && $other->booking_date?->toDateString() === $bDate
                            && $booking->start_time < $other->end_time
                            && $other->start_time < $booking->end_time;
                    });
                }

                return $this->formatTransaction($booking, $hasConflict);
            })
            ->values();

        return [
            'items'      => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'from'         => $paginator->firstItem() ?? 0,
                'to'           => $paginator->lastItem() ?? 0,
            ],
        ];
    }

    private function formatStatusLabel(string $status): string
    {
        return match ($status) {
            'verified'             => 'Terverifikasi',
            'waiting_verification' => 'Menunggu verifikasi',
            'cancelled'            => 'Dibatalkan',
            default                => 'Menunggu pembayaran',
        };
    }

    private function transactionActionResponse(
        Request $request,
        bool $success,
        string $message,
        int $statusCode = 200
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            $monitorDate = trim((string) $request->query('monitor_date', now()->toDateString()));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $monitorDate)) {
                $monitorDate = now()->toDateString();
            }

            return response()->json([
                'success'             => $success,
                'message'             => $message,
                'summary'             => $this->getTransactionSummary(),
                'paginated'           => $this->getPaginatedTransactions($request, 10),
                'monitor_date'        => $monitorDate,
                'monitoring_bookings' => $this->getMonitoringBookings($monitorDate),
            ], $statusCode);
        }

        return redirect()
            ->route('admin.transaksi')
            ->with($success ? 'success' : 'error', $message);
    }
}