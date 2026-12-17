<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingConfirmationController extends Controller
{
    public function index(Request $request): View
    {
        $booking = Booking::with(['space', 'user'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->first();

        return view('pages.konfirmasi', compact('booking'));
    }

    public function history(Request $request): View
    {
        $bookings = Booking::with('space')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('pages.riwayat-booking', compact('bookings'));
    }
}
