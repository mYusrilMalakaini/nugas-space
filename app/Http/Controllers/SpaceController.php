<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Space;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpaceController extends Controller
{
    /**
     * Menampilkan halaman denah interaktif pelanggan (/fasilitas)
     */
    public function index(): View
    {
        $spaces = Space::orderBy('id')->get();

        return view('pages.fasilitas', [
            'spaces'      => $spaces,
            'defaultDate' => now()->toDateString(),
        ]);
    }

    /**
     * Endpoint JSON cek ketersediaan real-time 88 unit (/fasilitas/availability)
     * Query params: ?date=YYYY-MM-DD&start_time=HH:MM&duration=1
     */
    public function availability(Request $request): JsonResponse
    {
        Booking::expireStalePendingBookings();

        $validated = $request->validate([
            'date'       => ['nullable', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'duration'   => ['nullable', 'integer', 'min:1', 'max:9'],
        ]);

        $date      = $validated['date'] ?? now()->toDateString();
        $startTime = $validated['start_time'] ?? '08:00';
        $duration  = (int) ($validated['duration'] ?? 1);

        $startCarbon = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$startTime}");
        $endCarbon   = $startCarbon->copy()->addHours($duration);

        $startFormatted = $startCarbon->format('H:i:s');
        $endFormatted   = $endCarbon->format('H:i:s');

        $spaces = Space::orderBy('id')->get();

        // Ambil semua booking aktif yang jadwalnya beririsan dengan slot yang diminta
        // Syarat irisan interval: existing.start_time < req.end_time AND existing.end_time > req.start_time
        $overlappingBookings = Booking::query()
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['verified', 'waiting_verification', 'pending_payment'])
            ->where('start_time', '<', $endFormatted)
            ->where('end_time', '>', $startFormatted)
            ->get()
            ->groupBy('space_id');

        $summary = [
            'total'       => $spaces->count(),
            'available'   => 0,
            'pending'     => 0,
            'occupied'    => 0,
            'maintenance' => 0,
        ];

        $isStaff = $request->user()?->role === 'staff';

        $units = $spaces->map(function (Space $space) use ($overlappingBookings, &$summary, $isStaff) {
            $unitBookings = $overlappingBookings->get($space->id, collect());

            $verifiedBooking = $unitBookings->firstWhere('status', 'verified');
            $pendingBooking  = $unitBookings->first(
                fn ($b) => in_array($b->status, ['waiting_verification', 'pending_payment'], true)
            );

            // Urutan prioritas status efektif pada denah:
            // 1. maintenance (fisik rusak/perawatan)
            // 2. occupied (fisik dipakai langsung oleh admin atau sudah verified booking)
            // 3. pending (sedang dipesan / menunggu bayar / menunggu verifikasi)
            // 4. available (bebas dipesan)
            if ($space->status === 'maintenance') {
                $effectiveStatus = 'maintenance';
                $bookingStatus   = null;
                $activeBooking   = null;
            } elseif ($space->status === 'occupied' || $verifiedBooking) {
                $effectiveStatus = 'occupied';
                $bookingStatus   = $verifiedBooking ? 'verified' : 'manual_occupied';
                $activeBooking   = $verifiedBooking;
            } elseif ($pendingBooking) {
                $effectiveStatus = 'pending';
                $bookingStatus   = $pendingBooking->status;
                $activeBooking   = $pendingBooking;
            } else {
                $effectiveStatus = 'available';
                $bookingStatus   = null;
                $activeBooking   = null;
            }

            $summary[$effectiveStatus]++;

            return [
                'id'               => $space->id,
                'unit_id'          => $space->unit_id,
                'code'             => $space->code,
                'name'             => $space->name,
                'category'         => $space->category,
                'floor'            => $space->floor,
                'price'            => (int) $space->price,
                'facilities'       => $space->facilities,
                'physical_status'  => $space->status,
                'booking_status'   => $bookingStatus,
                'effective_status' => $effectiveStatus,
                'is_available'     => $effectiveStatus === 'available',
                // Lindungi privasi: nama pemesan & kode booking hanya dikirim ke Staff/Admin
                'active_booking'   => $activeBooking ? ($isStaff ? [
                    'booking_code'  => $activeBooking->booking_code,
                    'customer_name' => $activeBooking->customer_name,
                    'start_time'    => substr($activeBooking->start_time, 0, 5),
                    'end_time'      => substr($activeBooking->end_time, 0, 5),
                    'status'        => $activeBooking->status,
                ] : [
                    'start_time'    => substr($activeBooking->start_time, 0, 5),
                    'end_time'      => substr($activeBooking->end_time, 0, 5),
                    'status'        => $activeBooking->status,
                ]) : null,
            ];
        });

        return response()->json([
            'meta' => [
                'date'       => $date,
                'start_time' => $startCarbon->format('H:i'),
                'end_time'   => $endCarbon->format('H:i'),
                'duration'   => $duration,
            ],
            'summary' => $summary,
            'spaces'  => $units->values(),
        ]);
    }
}