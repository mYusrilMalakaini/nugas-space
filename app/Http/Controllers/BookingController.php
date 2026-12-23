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
use Illuminate\View\View;

class BookingController extends Controller
{
    private const POINT_VALUE = 50;
    private const CASHBACK_RATE = 0.10;

    /**
     * Menampilkan halaman form Reservasi & Pembayaran (/reservasi)
     */
    public function reservasi(Request $request): View
    {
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
            ? Space::where('unit_id', strtoupper(trim($request->query('unit_id'))))->first()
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

        // Validasi waktu tidak boleh di masa lalu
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

        return DB::transaction(function () use ($validated, $date, $duration, $startFormatted, $endFormatted) {
            $categoryName = $validated['space_type'] === 'meeting' ? 'Meeting Room' : 'Individual Desk';

            // 1. Tentukan unit spesifik (dari pilihan denah, atau pilihkan unit kosong otomatis jika datang langsung ke /reservasi)
            if (!empty($validated['unit_id'])) {
                $space = Space::where('unit_id', strtoupper(trim($validated['unit_id'])))
                    ->lockForUpdate()
                    ->first();

                if (!$space) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unit meja atau ruangan tidak ditemukan.',
                    ], 404);
                }

                if ($space->status !== 'available') {
                    $reason = $space->status === 'maintenance' ? 'sedang dalam perbaikan (Maintenance)' : 'sedang tidak tersedia';
                    return response()->json([
                        'success' => false,
                        'message' => "Maaf, unit {$space->code} {$reason}. Silakan pilih unit lain.",
                    ], 422);
                }

                $hasConflict = Booking::where('space_id', $space->id)
                    ->whereDate('booking_date', $date)
                    ->whereIn('status', ['pending_payment', 'waiting_verification', 'verified'])
                    ->where('start_time', '<', $endFormatted)
                    ->where('end_time', '>', $startFormatted)
                    ->lockForUpdate()
                    ->exists();

                if ($hasConflict) {
                    return response()->json([
                        'success' => false,
                        'message' => "Maaf, unit {$space->code} sudah dipesan pada rentang jam tersebut. Silakan pilih unit atau jam lain.",
                    ], 422);
                }
            } else {
                // Otomatis cari unit pertama yang available & tidak bentrok jadwal pada kategori yang dipilih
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
                    return response()->json([
                        'success' => false,
                        'message' => "Maaf, seluruh unit {$categoryName} sudah penuh pada tanggal dan jam tersebut.",
                    ], 422);
                }
            }

            // 2. Hitung harga, penukaran poin (1 Poin = Rp50), dan estimasi cashback poin (10%)
            $subtotal   = (int) $space->price * $duration;
            $pointsUsed = (int) ($validated['points_used'] ?? 0);
            $user       = Auth::user();

            if ($pointsUsed > 0) {
                if (!$user) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Silakan login terlebih dahulu untuk menukarkan poin.',
                    ], 422);
                }

                $user->refresh();
                $maxPointsByBill = intdiv($subtotal, self::POINT_VALUE);
                $allowedPoints   = min((int) $user->points, $maxPointsByBill);

                if ($pointsUsed > $allowedPoints) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Jumlah poin yang ditukarkan melebihi saldo poin atau batas tagihan.',
                    ], 422);
                }

                $user->decrement('points', $pointsUsed);
            }

            $discount     = $pointsUsed * self::POINT_VALUE;
            $totalPrice   = max(0, $subtotal - $discount);
            $pointsEarned = (int) floor(($subtotal * self::CASHBACK_RATE) / self::POINT_VALUE);

            $paymentProvider = $validated['payment_method'] === 'cash'
                ? 'Cash (bayar di lokasi)'
                : ($validated['payment_provider'] ?: 'QRIS');

            // 3. Buat kode booking unik NGS-XXXXXXXX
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
                'total_price'      => $totalPrice,
                'points_earned'    => $pointsEarned,
                'payment_method'   => $validated['payment_method'],
                'payment_provider' => $paymentProvider,
                'status'           => 'pending_payment',
            ]);

            // 4. Jika pembayaran Non-cash & tagihan > Rp0, minta Snap Token ke API Midtrans
            if ($booking->payment_method === 'noncash' && $totalPrice > 0) {
                $snapUrl = config('services.midtrans.is_production')
                    ? 'https://app.midtrans.com/snap/v1/transactions'
                    : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

                $snapResponse = Http::withBasicAuth(config('services.midtrans.server_key'), '')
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
                    ]);

                if ($snapResponse->failed() || !$snapResponse->json('token')) {
                    $midtransError = $snapResponse->json('error_messages.0') ?? 'Gagal membuat sesi pembayaran Midtrans.';
                    throw new \RuntimeException($midtransError);
                }

                $booking->update([
                    'snap_token' => $snapResponse->json('token'),
                ]);
            }

            if ($user) {
                BookingNotification::create([
                    'user_id'     => $user->id,
                    'booking_id'  => $booking->id,
                    'type'        => 'warning',
                    'title'       => 'Reservasi Berhasil Dibuat',
                    'description' => "Reservasi {$booking->booking_code} untuk {$space->name} ({$date} pukul " . substr($startFormatted, 0, 5) . " WIB) menunggu pembayaran.",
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
                    'subtotal'         => $subtotal,
                    'points_used'      => $pointsUsed,
                    'discount'         => $discount,
                    'total_price'      => $totalPrice,
                    'points_earned'    => $pointsEarned,
                    'payment_method'   => $booking->payment_method,
                    'payment_provider' => $booking->payment_provider,
                    'snap_token'       => $booking->snap_token,
                    'status'           => $booking->status,
                    'remaining_points' => $user ? (int) $user->fresh()->points : 0,
                ],
            ], 201);
        });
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
                'success' => false,
                'message' => 'Transaksi ini sudah dibatalkan.',
            ], 422);
        }

        $paymentType = null;

        // Cek status pembayaran asli ke server Midtrans jika tagihan > Rp0
        if ((int) $booking->total_price > 0) {
            $statusUrl = config('services.midtrans.is_production')
                ? "https://api.midtrans.com/v2/{$booking->booking_code}/status"
                : "https://api.sandbox.midtrans.com/v2/{$booking->booking_code}/status";

            $midtransResponse = Http::withBasicAuth(config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->get($statusUrl);

            $transactionStatus = $midtransResponse->json('transaction_status');
            $fraudStatus       = $midtransResponse->json('fraud_status');
            $paymentType       = $midtransResponse->json('payment_type');

            $isPaid = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus !== 'challenge');

            if (in_array($transactionStatus, ['deny', 'cancel', 'expire'], true)) {
                $booking->update(['status' => 'cancelled']);

                return response()->json([
                    'success'        => false,
                    'payment_status' => 'cancelled',
                    'message'        => 'Pembayaran dibatalkan atau telah kadaluarsa di Midtrans.',
                ], 422);
            }

            if (!$isPaid) {
                return response()->json([
                    'success'        => false,
                    'payment_status' => 'pending',
                    'message'        => 'Pembayaran belum selesai di Midtrans. Silakan selesaikan pembayaran terlebih dahulu.',
                ], 202);
            }
        }

        // Jika sudah LUNAS di Midtrans (atau Rp0 karena 100% pakai poin), verifikasi otomatis!
        return DB::transaction(function () use ($booking, $paymentType) {
            $lockedBooking = Booking::with(['user', 'space'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($lockedBooking->status !== 'verified') {
                $providerLabel = $paymentType
                    ? 'Midtrans (' . strtoupper(str_replace('_', ' ', $paymentType)) . ')'
                    : $lockedBooking->payment_provider;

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
                        'description' => "Pembayaran Midtrans untuk reservasi {$lockedBooking->booking_code} ({$spaceLabel}) berhasil diverifikasi otomatis.",
                    ]);
                }
            }

            return response()->json([
                'success'          => true,
                'payment_status'   => 'verified',
                'message'          => 'Pembayaran berhasil diverifikasi otomatis oleh Midtrans!',
                'remaining_points' => $lockedBooking->user ? (int) $lockedBooking->user->fresh()->points : 0,
                'data'             => $lockedBooking->fresh('space'),
            ]);
        });
    }
}
