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

        $booking = $bookings->first();

        $notifications = $user->bookingNotifications()
            ->latest()
            ->get();

        return view('pages.konfirmasi', compact(
            'booking',
            'bookings',
            'notifications'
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

        return back()->with(
            'success',
            'Semua notifikasi berhasil ditandai sudah dibaca.'
        );
    }
}
