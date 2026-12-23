<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingConfirmationController extends Controller
{
    public function index(Request $request): View
    {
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
        $bookings = Booking::with('space')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('pages.riwayat-booking', compact('bookings'));
    }

    public function readAllNotifications(Request $request)
    {
        $request->user()
            ->bookingNotifications()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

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
}
