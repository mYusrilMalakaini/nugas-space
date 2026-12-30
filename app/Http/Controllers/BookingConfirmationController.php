<?php

namespace App\Http\Controllers;

use App\Mail\BookingInvoiceMail;
use App\Models\Booking;
use App\Models\BookingNotification;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BookingConfirmationController extends Controller
{
    public function index(Request $request): View
    {
        Booking::expireStalePendingBookings();

        $user = $request->user();

        $bookings = Booking::with('space')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $requestedCode = trim((string) $request->query('code', ''));
        $booking = $requestedCode !== ''
            ? ($bookings->firstWhere('booking_code', $requestedCode) ?? $bookings->first())
            : $bookings->first();

        $notifications = $user->bookingNotifications()
            ->with('booking:id,booking_code')
            ->latest()
            ->get();

        $userPoints = (int) $user->points;

        return view('pages.konfirmasi', compact(
            'booking',
            'bookings',
            'notifications',
            'userPoints'
        ));
    }

    public function history(Request $request): View
    {
        Booking::expireStalePendingBookings();

        $user   = $request->user();
        $status = trim((string) $request->query('status', 'all'));
        $search = trim((string) $request->query('search', ''));

        $query = Booking::with('space')
            ->where('user_id', $user->id)
            ->latest();

        $nowDate = now()->toDateString();
        $nowTime = now()->format('H:i:s');

        if ($status === 'active') {
            $query->where('status', 'verified')
                ->where(function ($q) use ($nowDate, $nowTime) {
                    $q->whereDate('booking_date', '>', $nowDate)
                        ->orWhere(function ($todayQ) use ($nowDate, $nowTime) {
                            $todayQ->whereDate('booking_date', $nowDate)
                                ->where('end_time', '>=', $nowTime);
                        });
                });
        } elseif ($status === 'completed') {
            $query->where('status', 'verified')
                ->where(function ($q) use ($nowDate, $nowTime) {
                    $q->whereDate('booking_date', '<', $nowDate)
                        ->orWhere(function ($todayQ) use ($nowDate, $nowTime) {
                            $todayQ->whereDate('booking_date', $nowDate)
                                ->where('end_time', '<', $nowTime);
                        });
                });
        } elseif ($status === 'pending') {
            $query->whereIn('status', ['pending_payment', 'waiting_verification']);
        } elseif ($status === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhereHas('space', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%")
                            ->orWhere('category', 'like', "%{$search}%");
                    });
            });
        }

        $bookings = $query->paginate(10)->withQueryString();

        $totalBookings = Booking::where('user_id', $user->id)->count();

        $verifiedHours = (int) Booking::where('user_id', $user->id)
            ->where('status', 'verified')
            ->sum('duration');

        $userPoints = (int) $user->points;

        return view('pages.riwayat-booking', compact(
            'bookings',
            'totalBookings',
            'verifiedHours',
            'userPoints',
            'status',
            'search'
        ));
    }

    public function readNotification(
        Request $request,
        BookingNotification $notification
    ): JsonResponse|RedirectResponse {
        if ((int) $notification->user_id !== (int) $request->user()->id) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke notifikasi ini.',
                ], 403);
            }

            abort(403);
        }

        $updateData = ['is_read' => true];

        if (Schema::hasColumn('booking_notifications', 'read_at')) {
            $updateData['read_at'] = now();
        }

        $notification->update($updateData);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Notifikasi ditandai sudah dibaca.',
            ]);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAllNotifications(Request $request): JsonResponse|RedirectResponse
    {
        $updateData = ['is_read' => true];

        if (Schema::hasColumn('booking_notifications', 'read_at')) {
            $updateData['read_at'] = now();
        }

        $request->user()
            ->bookingNotifications()
            ->where('is_read', false)
            ->update($updateData);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Semua notifikasi berhasil ditandai sudah dibaca.',
            ]);
        }

        return back()->with(
            'success',
            'Semua notifikasi berhasil ditandai sudah dibaca.'
        );
    }

    /**
     * Mengirim E-Ticket & Invoice resmi reservasi ke email pengguna.
     */
    public function sendInvoiceEmail(Request $request, Booking $booking): JsonResponse
    {
        if ((int) $booking->user_id !== (int) $request->user()->id && $request->user()->role !== 'staff') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke invoice ini.',
            ], 403);
        }

        $recipient = trim((string) ($booking->customer_email ?: $request->user()->email));
        if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'message' => 'Alamat email pemesan tidak valid atau belum tersedia.',
            ], 422);
        }

        try {
            $booking->loadMissing('space');
            Mail::to($recipient)->send(new BookingInvoiceMail($booking));

            return response()->json([
                'success' => true,
                'message' => "E-Ticket & Invoice {$booking->booking_code} berhasil dikirim ke {$recipient}!",
            ]);
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim ulang email invoice', [
                'booking_code' => $booking->booking_code,
                'email'        => $recipient,
                'error'        => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email dari server. Pastikan konfigurasi SMTP email aktif.',
            ], 502);
        }
    }
}
