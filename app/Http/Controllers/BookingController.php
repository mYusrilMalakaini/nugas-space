<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingNotification;
use App\Models\Space;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class BookingController extends Controller
{
    private const POINT_VALUE = 50;
    private const CASHBACK_RATE = 0.10;
    private const NONCASH_EXPIRE_MINUTES = 15;
    private const CASH_EXPIRE_MINUTES = 60;

    /**
     * Menampilkan halaman form Reservasi & Pembayaran (/reservasi)
     */
    public function reservasi(Request $request): View
    {
        Booking::expireStalePendingBookings();

        $individualPrice = (int) (Space::where('category', 'Individual Desk')->min('price') ?? 15000);
        $meetingPrice    = (int) (Space::where('category', 'Meeting Room')->min('price') ?? 40000);

        $spaceTypes = [
            [
                'value' => 'individual',
                'price' => $individualPrice,
                'label' => 'Individual Desk — Rp' . number_format($individualPrice, 0, ',', '.') . ' / jam',
            ],
            [
                'value' => 'meeting',
                'price' => $meetingPrice,
                'label' => 'Meeting Room — Rp' . number_format($meetingPrice, 0, ',', '.') . ' / jam',
            ],
        ];

        $spaces        = Space::orderBy('id')->get();
        $selectedSpace = $request->filled('unit_id')
            ? Space::where('unit_id', strtoupper(trim((string) $request->query('unit_id'))))->first()
            : null;
        $userPoints    = Auth::check() ? (int) Auth::user()->points : 0;

        return view('pages.reservasi', compact(
            'spaceTypes',
            'spaces',
            'selectedSpace',
            'userPoints'
        ));
    }

    /**
     * Menyimpan transaksi reservasi baru ke MySQL dengan proteksi anti double-booking (POST /reservasi)
     */
    public function store(Request $request): JsonResponse
    {
        Booking::expireStalePendingBookings();

        $validated = $request->validate([
            'unit_id'          => ['nullable', 'string', 'max:20'],
            'space_type'       => ['required', 'in:individual,meeting'],
            'customer_name'    => ['required', 'string', 'max:255'],
            'customer_email'   => ['required', 'email', 'max:255'],
            'customer_phone'   => ['nullable', 'string', 'max:30'],
            'booking_date'     => ['required', 'date', 'after_or_equal:today'],
            'start_time'       => ['required', 'date_format:H:i'],
            'duration'         => ['required', 'integer', 'min:1', 'max:9'],
            'payment_method'   => ['required', 'in:cash,noncash'],
            'payment_provider' => ['nullable', 'string', 'max:100'],
            'points_used'      => ['nullable', 'integer', 'min:0'],
        ], [
            'customer_name.required'      => 'Nama pemesan wajib diisi.',
            'customer_email.required'     => 'Alamat email wajib diisi.',
            'customer_email.email'        => 'Format alamat email tidak valid.',
            'booking_date.after_or_equal' => 'Tanggal reservasi tidak boleh di masa lalu.',
        ]);

        $date     = $validated['booking_date'];
        $duration = (int) $validated['duration'];

        $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$validated['start_time']}");
        $endCarbon   = $startCarbon->copy()->addHours($duration);

        // Validasi waktu tidak boleh di masa lalu (menggunakan timezone Asia/Jakarta)
        if ($startCarbon->lt(now())) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal dan jam reservasi tidak boleh berada di waktu yang sudah lewat.',
            ], 422);
        }

        // Validasi jam operasional 08.00 - 17.00 WIB
        $openCarbon  = Carbon::createFromFormat('Y-m-d H:i', "{$date} 08:00");
        $closeCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$date} 17:00");

        if ($startCarbon->lt($openCarbon) || $endCarbon->gt($closeCarbon)) {
            return response()->json([
                'success' => false,
                'message' => 'Jam reservasi harus berada dalam jam operasional 08.00 - 17.00 WIB.',
            ], 422);
        }

        $startFormatted = $startCarbon->format('H:i:s');
        $endFormatted   = $endCarbon->format('H:i:s');

        // Langkah 1: Buat booking & potong poin dalam transaksi database (tanpa HTTP call di dalam lock)
        $txResult = DB::transaction(function () use ($validated, $date, $duration, $startFormatted, $endFormatted, $endCarbon) {
            $categoryName = $validated['space_type'] === 'meeting' ? 'Meeting Room' : 'Individual Desk';

            if (!empty($validated['unit_id'])) {
                $space = Space::where('unit_id', strtoupper(trim($validated['unit_id'])))
                    ->lockForUpdate()
                    ->first();

                if (!$space) {
                    return [
                        'error'  => true,
                        'status' => 404,
                        'message' => 'Unit meja atau ruangan tidak ditemukan.',
                    ];
                }

                if ($space->status !== 'available') {
                    $reason = $space->status === 'maintenance' ? 'sedang dalam perbaikan (Maintenance)' : 'sedang tidak tersedia';
                    return [
                        'error'  => true,
                        'status' => 422,
                        'message' => "Maaf, unit {$space->code} {$reason}. Silakan pilih unit lain.",
                    ];
                }

                $hasConflict = Booking::where('space_id', $space->id)
                    ->whereDate('booking_date', $date)
                    ->whereIn('status', ['pending_payment', 'waiting_verification', 'verified'])
                    ->where('start_time', '<', $endFormatted)
                    ->where('end_time', '>', $startFormatted)
                    ->lockForUpdate()
                    ->exists();

                if ($hasConflict) {
                    return [
                        'error'  => true,
                        'status' => 422,
                        'message' => "Maaf, unit {$space->code} sudah dipesan pada rentang jam tersebut. Silakan pilih unit atau jam lain.",
                    ];
                }
            } else {
                $conflictingSpaceIds = Booking::whereDate('booking_date', $date)
                    ->whereIn('status', ['pending_payment', 'waiting_verification', 'verified'])
                    ->where('start_time', '<', $endFormatted)
                    ->where('end_time', '>', $startFormatted)
                    ->pluck('space_id');

                $space = Space::where('category', $categoryName)
                    ->where('status', 'available')
                    ->whereNotIn('id', $conflictingSpaceIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if (!$space) {
                    return [
                        'error'  => true,
                        'status' => 422,
                        'message' => "Maaf, seluruh unit {$categoryName} sudah penuh pada tanggal dan jam tersebut.",
                    ];
                }
            }

            // Snapshot harga per jam & hitung penukaran poin (1 Poin = Rp50)
            $unitPrice  = (int) $space->price;
            $subtotal   = $unitPrice * $duration;
            $pointsUsed = (int) ($validated['points_used'] ?? 0);
            $user       = Auth::user();

            if ($pointsUsed > 0) {
                if (!$user) {
                    return [
                        'error'  => true,
                        'status' => 422,
                        'message' => 'Silakan login terlebih dahulu untuk menukarkan poin.',
                    ];
                }

                $user->refresh();
                $maxPointsByBill = intdiv($subtotal, self::POINT_VALUE);
                $allowedPoints   = min((int) $user->points, $maxPointsByBill);

                if ($pointsUsed > $allowedPoints) {
                    return [
                        'error'  => true,
                        'status' => 422,
                        'message' => 'Jumlah poin yang ditukarkan melebihi saldo poin atau batas tagihan.',
                    ];
                }

                $user->decrement('points', $pointsUsed);
            }

            $discount   = $pointsUsed * self::POINT_VALUE;
            $totalPrice = max(0, $subtotal - $discount);

            // Cashback 10% dihitung dari nominal pembayaran riil setelah diskon poin ($totalPrice)
            $pointsEarned = (int) floor(($totalPrice * self::CASHBACK_RATE) / self::POINT_VALUE);

            $paymentProvider = $validated['payment_method'] === 'cash'
                ? 'Cash (bayar di lokasi)'
                : ($validated['payment_provider'] ?: 'Midtrans (Non-cash)');

            $expiresAt = $validated['payment_method'] === 'noncash'
                ? now()->addMinutes(self::NONCASH_EXPIRE_MINUTES)
                : now()->addMinutes(self::CASH_EXPIRE_MINUTES)->min($endCarbon);

            do {
                $bookingCode = 'NGS-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            } while (Booking::where('booking_code', $bookingCode)->exists());

            $booking = Booking::create([
                'booking_code'     => $bookingCode,
                'user_id'          => $user?->id,
                'space_id'         => $space->id,
                'customer_name'    => trim($validated['customer_name']),
                'customer_phone'   => !empty($validated['customer_phone']) ? trim($validated['customer_phone']) : ($user?->phone ?: '-'),
                'customer_email'   => trim($validated['customer_email']),
                'booking_date'     => $date,
                'start_time'       => $startFormatted,
                'end_time'         => $endFormatted,
                'duration'         => $duration,
                'unit_price'       => $unitPrice,
                'total_price'      => $totalPrice,
                'points_used'      => $pointsUsed,
                'points_refunded'  => false,
                'points_earned'    => $pointsEarned,
                'payment_method'   => $validated['payment_method'],
                'payment_provider' => $paymentProvider,
                'status'           => 'pending_payment',
                'expires_at'       => $expiresAt,
            ]);

            return [
                'error'      => false,
                'booking'    => $booking,
                'space'      => $space,
                'user'       => $user,
                'subtotal'   => $subtotal,
                'pointsUsed' => $pointsUsed,
                'discount'   => $discount,
                'totalPrice' => $totalPrice,
            ];
        });

        if (!empty($txResult['error'])) {
            return response()->json([
                'success' => false,
                'message' => $txResult['message'],
            ], $txResult['status']);
        }

        /** @var Booking $booking */
        $booking    = $txResult['booking'];
        /** @var Space $space */
        $space      = $txResult['space'];
        $user       = $txResult['user'];
        $subtotal   = $txResult['subtotal'];
        $pointsUsed = $txResult['pointsUsed'];
        $discount   = $txResult['discount'];
        $totalPrice = $txResult['totalPrice'];

        // Langkah 2: Minta Snap Token ke Midtrans DI LUAR DB::transaction agar lock tidak tertahan HTTP call
        if ($booking->payment_method === 'noncash' && $totalPrice > 0) {
            $serverKey = trim((string) config('services.midtrans.server_key', ''));

            if ($serverKey === '') {
                $this->abortFailedMidtransBooking($booking);
                return response()->json([
                    'success' => false,
                    'message' => 'Konfigurasi Midtrans Server Key belum diatur. Silakan hubungi admin atau gunakan metode Cash.',
                ], 503);
            }

            $snapUrl = config('services.midtrans.is_production')
                ? 'https://app.midtrans.com/snap/v1/transactions'
                : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

            try {
                $snapResponse = Http::timeout(15)
                    ->withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->post($snapUrl, [
                        'transaction_details' => [
                            'order_id'     => $booking->booking_code,
                            'gross_amount' => $totalPrice,
                        ],
                        'item_details' => [
                            [
                                'id'       => $space->code,
                                'price'    => $totalPrice,
                                'quantity' => 1,
                                'name'     => substr("{$space->name} ({$duration} jam)", 0, 50),
                            ],
                        ],
                        'customer_details' => [
                            'first_name' => $booking->customer_name,
                            'email'      => $booking->customer_email,
                        ],
                        'expiry' => [
                            'unit'     => 'minute',
                            'duration' => self::NONCASH_EXPIRE_MINUTES,
                        ],
                    ]);

                if ($snapResponse->failed() || !$snapResponse->json('token')) {
                    $midtransError = $snapResponse->json('error_messages.0') ?? 'Gagal membuat sesi pembayaran Midtrans.';
                    $this->abortFailedMidtransBooking($booking);

                    return response()->json([
                        'success' => false,
                        'message' => $midtransError,
                    ], 502);
                }

                $booking->update([
                    'snap_token' => $snapResponse->json('token'),
                ]);
            } catch (\Throwable $e) {
                Log::error('Midtrans Snap creation failed', [
                    'booking_code' => $booking->booking_code,
                    'error'        => $e->getMessage(),
                ]);
                $this->abortFailedMidtransBooking($booking);

                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat terhubung ke layanan Midtrans. Silakan coba lagi atau pilih pembayaran Cash.',
                ], 502);
            }
        }

        if ($user) {
            $expireInfo = $booking->expires_at
                ? ' Selesaikan sebelum pukul ' . $booking->expires_at->format('H:i') . ' WIB.'
                : '';

            BookingNotification::create([
                'user_id'     => $user->id,
                'booking_id'  => $booking->id,
                'type'        => 'warning',
                'title'       => 'Reservasi Berhasil Dibuat',
                'description' => "Reservasi {$booking->booking_code} untuk {$space->name} ({$date} pukul " . substr($startFormatted, 0, 5) . " WIB) menunggu pembayaran.{$expireInfo}",
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Reservasi berhasil dibuat!',
            'data'    => [
                'booking_code'     => $booking->booking_code,
                'unit_id'          => $space->unit_id,
                'space_code'       => $space->code,
                'space_name'       => $space->name,
                'category'         => $space->category,
                'customer_name'    => $booking->customer_name,
                'customer_email'   => $booking->customer_email,
                'customer_phone'   => $booking->customer_phone,
                'booking_date'     => $date,
                'start_time'       => substr($startFormatted, 0, 5),
                'end_time'         => substr($endFormatted, 0, 5),
                'duration'         => $duration,
                'unit_price'       => (int) $booking->unit_price,
                'subtotal'         => $subtotal,
                'points_used'      => $pointsUsed,
                'discount'         => $discount,
                'total_price'      => $totalPrice,
                'points_earned'    => (int) $booking->points_earned,
                'payment_method'   => $booking->payment_method,
                'payment_provider' => $booking->payment_provider,
                'snap_token'       => $booking->snap_token,
                'expires_at'       => $booking->expires_at?->toIso8601String(),
                'status'           => $booking->status,
                'remaining_points' => $user ? (int) $user->fresh()->points : 0,
            ],
        ], 201);
    }

    /**
     * Verifikasi status pembayaran non-cash langsung ke API Midtrans (PATCH /reservasi/{booking:booking_code}/pay)
     */
    public function simulatePay(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->user_id && $booking->user_id !== $request->user()?->id && $request->user()?->role !== 'staff') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke transaksi ini.',
            ], 403);
        }

        if ($booking->payment_method !== 'noncash') {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi otomatis Midtrans hanya berlaku untuk metode pembayaran Non-cash.',
            ], 422);
        }

        if ($booking->status === 'verified') {
            return response()->json([
                'success'          => true,
                'payment_status'   => 'verified',
                'message'          => 'Pembayaran sudah terverifikasi!',
                'remaining_points' => $booking->user ? (int) $booking->user->fresh()->points : 0,
                'data'             => $booking->fresh('space'),
            ]);
        }

        if ($booking->status === 'cancelled') {
            return response()->json([
                'success'        => false,
                'payment_status' => 'cancelled',
                'message'        => 'Transaksi ini sudah dibatalkan.',
            ], 422);
        }

        $paymentType = null;

        // Cek status pembayaran asli ke server Midtrans jika tagihan > Rp0
        if ((int) $booking->total_price > 0) {
            $serverKey = trim((string) config('services.midtrans.server_key', ''));
            if ($serverKey === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Konfigurasi Midtrans Server Key belum tersedia.',
                ], 503);
            }

            $statusUrl = config('services.midtrans.is_production')
                ? "https://api.midtrans.com/v2/{$booking->booking_code}/status"
                : "https://api.sandbox.midtrans.com/v2/{$booking->booking_code}/status";

            try {
                $midtransResponse = Http::timeout(15)
                    ->withBasicAuth($serverKey, '')
                    ->acceptJson()
                    ->get($statusUrl);
            } catch (\Throwable $e) {
                Log::error('Midtrans status check failed', [
                    'booking_code' => $booking->booking_code,
                    'error'        => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghubungi server Midtrans untuk memeriksa status pembayaran.',
                ], 502);
            }

            $transactionStatus = $midtransResponse->json('transaction_status');
            $fraudStatus       = $midtransResponse->json('fraud_status');
            $paymentType       = $midtransResponse->json('payment_type');

            $isPaid = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge');

            if (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
                $this->cancelAndRefundBooking(
                    $booking,
                    'Pembayaran Midtrans Dibatalkan / Kadaluarsa',
                    "Pembayaran Midtrans untuk reservasi {$booking->booking_code} dibatalkan atau kadaluarsa."
                );

                return response()->json([
                    'success'          => false,
                    'payment_status'   => 'cancelled',
                    'message'          => 'Pembayaran dibatalkan atau telah kadaluarsa di Midtrans. Poin yang dipakai (jika ada) telah dikembalikan.',
                    'remaining_points' => $booking->user ? (int) $booking->user->fresh()->points : 0,
                ], 422);
            }

            if (!$isPaid) {
                if ($booking->expires_at && $booking->expires_at->isPast()) {
                    $this->cancelAndRefundBooking(
                        $booking,
                        'Reservasi Kedaluwarsa Otomatis',
                        "Reservasi {$booking->booking_code} dibatalkan otomatis karena melewati batas waktu pembayaran."
                    );

                    return response()->json([
                        'success'          => false,
                        'payment_status'   => 'cancelled',
                        'message'          => 'Batas waktu pembayaran telah habis dan reservasi dibatalkan otomatis.',
                        'remaining_points' => $booking->user ? (int) $booking->user->fresh()->points : 0,
                    ], 422);
                }

                return response()->json([
                    'success'        => false,
                    'payment_status' => 'pending',
                    'message'        => 'Pembayaran belum selesai di Midtrans. Silakan selesaikan pembayaran terlebih dahulu.',
                ], 202);
            }
        }

        // Jika sudah LUNAS di Midtrans (atau Rp0 karena 100% pakai poin), verifikasi otomatis dengan proteksi anti-bentrok
        return $this->finalizeNoncashVerification($booking, $paymentType);
    }

    /**
     * Endpoint Midtrans Payment Notification Webhook (POST /webhooks/midtrans)
     */
    public function midtransWebhook(Request $request): JsonResponse
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));
        if ($serverKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'Midtrans Server Key belum dikonfigurasi.',
            ], 503);
        }

        $orderId           = (string) $request->input('order_id', '');
        $statusCode        = (string) $request->input('status_code', '');
        $grossAmount       = (string) $request->input('gross_amount', '');
        $signatureKey      = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus       = (string) $request->input('fraud_status', '');
        $paymentType       = $request->input('payment_type');

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if ($orderId === '' || $signatureKey === '' || !hash_equals($expectedSignature, $signatureKey)) {
            Log::warning('Invalid Midtrans webhook signature', ['order_id' => $orderId]);
            return response()->json([
                'success' => false,
                'message' => 'Signature Midtrans tidak valid.',
            ], 403);
        }

        $booking = Booking::where('booking_code', $orderId)->first();
        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan.',
            ], 404);
        }

        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge');

        if ($isPaid) {
            return $this->finalizeNoncashVerification($booking, is_string($paymentType) ? $paymentType : null);
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
            $this->cancelAndRefundBooking(
                $booking,
                'Pembayaran Midtrans Dibatalkan / Kadaluarsa',
                "Pembayaran Midtrans untuk reservasi {$booking->booking_code} berstatus {$transactionStatus}."
            );

            return response()->json([
                'success'        => true,
                'payment_status' => 'cancelled',
                'message'        => 'Transaksi dibatalkan sesuai notifikasi Midtrans.',
            ]);
        }

        return response()->json([
            'success'        => true,
            'payment_status' => 'pending',
            'message'        => 'Notifikasi Midtrans diterima (menunggu pembayaran).',
        ]);
    }

    private function abortFailedMidtransBooking(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $locked = Booking::lockForUpdate()->find($booking->id);
            if ($locked && $locked->status === 'pending_payment') {
                $locked->update(['status' => 'cancelled']);
                $locked->refundPointsIfNeeded();
            }
        });
    }

    private function cancelAndRefundBooking(Booking $booking, string $notifTitle, string $notifDescription): void
    {
        DB::transaction(function () use ($booking, $notifTitle, $notifDescription) {
            $locked = Booking::lockForUpdate()->find($booking->id);
            if (!$locked || in_array($locked->status, ['verified', 'cancelled'], true)) {
                return;
            }

            $locked->update(['status' => 'cancelled']);
            $refunded = $locked->refundPointsIfNeeded();

            if ($locked->user_id) {
                $refundText = $refunded > 0
                    ? " Sebanyak {$refunded} poin yang digunakan telah dikembalikan ke saldo kamu."
                    : '';

                BookingNotification::create([
                    'user_id'     => $locked->user_id,
                    'booking_id'  => $locked->id,
                    'type'        => 'warning',
                    'title'       => $notifTitle,
                    'description' => $notifDescription . $refundText,
                ]);
            }
        });
    }

    private function finalizeNoncashVerification(Booking $booking, ?string $paymentType): JsonResponse
    {
        return DB::transaction(function () use ($booking, $paymentType) {
            $lockedBooking = Booking::with(['user', 'space'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($lockedBooking->status === 'verified') {
                return response()->json([
                    'success'          => true,
                    'payment_status'   => 'verified',
                    'message'          => 'Pembayaran sudah terverifikasi!',
                    'remaining_points' => $lockedBooking->user ? (int) $lockedBooking->user->fresh()->points : 0,
                    'data'             => $lockedBooking->fresh('space'),
                ]);
            }

            $bookingDate = $lockedBooking->booking_date->toDateString();

            // Cek anti-bentrok jadwal sebelum verifikasi otomatis
            $hasVerifiedConflict = Booking::where('id', '!=', $lockedBooking->id)
                ->where('space_id', $lockedBooking->space_id)
                ->whereDate('booking_date', $bookingDate)
                ->where('status', 'verified')
                ->where('start_time', '<', $lockedBooking->end_time)
                ->where('end_time', '>', $lockedBooking->start_time)
                ->lockForUpdate()
                ->exists();

            if ($hasVerifiedConflict) {
                $lockedBooking->update(['status' => 'cancelled']);
                $refunded = $lockedBooking->refundPointsIfNeeded();

                if ($lockedBooking->user_id) {
                    $refundNote = $refunded > 0 ? " {$refunded} poin telah dikembalikan." : '';
                    BookingNotification::create([
                        'user_id'     => $lockedBooking->user_id,
                        'booking_id'  => $lockedBooking->id,
                        'type'        => 'warning',
                        'title'       => 'Slot Sudah Terisi',
                        'description' => "Reservasi {$lockedBooking->booking_code} tidak dapat diverifikasi karena slot sudah lebih dulu terisi oleh pemesan lain.{$refundNote}",
                    ]);
                }

                return response()->json([
                    'success'          => false,
                    'payment_status'   => 'cancelled',
                    'message'          => 'Slot waktu tersebut sudah lebih dulu terverifikasi oleh pemesan lain.',
                    'remaining_points' => $lockedBooking->user ? (int) $lockedBooking->user->fresh()->points : 0,
                ], 422);
            }

            $providerLabel = $paymentType
                ? 'Midtrans (' . strtoupper(str_replace('_', ' ', $paymentType)) . ')'
                : ((int) $lockedBooking->total_price === 0 ? 'UrbanSpace Rewards (Poin)' : $lockedBooking->payment_provider);

            $lockedBooking->update([
                'status'           => 'verified',
                'verified_at'      => now(),
                'payment_provider' => $providerLabel,
            ]);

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
                    'description' => "Pembayaran untuk reservasi {$lockedBooking->booking_code} ({$spaceLabel}) berhasil diverifikasi otomatis.",
                ]);
            }

            // Otomatis batalkan booking pending lain yang bentrok & refund poin mereka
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
                $refundedConflict = $conflict->refundPointsIfNeeded();

                if ($conflict->user_id) {
                    $refundText = $refundedConflict > 0 ? " {$refundedConflict} poin telah dikembalikan ke saldo kamu." : '';
                    BookingNotification::create([
                        'user_id'     => $conflict->user_id,
                        'booking_id'  => $conflict->id,
                        'type'        => 'warning',
                        'title'       => 'Reservasi Dibatalkan (Slot Terisi)',
                        'description' => "Reservasi {$conflict->booking_code} dibatalkan karena slot waktu tersebut telah terverifikasi oleh pemesan lain.{$refundText}",
                    ]);
                }
            }

            // Kirim email E-Ticket otomatis ke pemesan setelah transaksi database resmi commit
            $bookingForMail = $lockedBooking->fresh('space');
            DB::afterCommit(function () use ($bookingForMail) {
                $bookingForMail?->sendInvoiceEmailSafely();
            });

            return response()->json([
                'success'          => true,
                'payment_status'   => 'verified',
                'message'          => 'Pembayaran berhasil diverifikasi otomatis dan E-Ticket telah dikirim ke email!',
                'remaining_points' => $lockedBooking->user ? (int) $lockedBooking->user->fresh()->points : 0,
                'data'             => $bookingForMail,
            ]);
        });
    }
}
