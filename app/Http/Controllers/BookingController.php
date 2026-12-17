<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class BookingController extends Controller
{
    public function reservasi(): View
    {
        $spaceTypes = [
            ['value' => 'individual', 'price' => 15000, 'label' => 'Individual Desk — Rp15.000 / jam'],
            ['value' => 'meeting', 'price' => 40000, 'label' => 'Meeting Room — Rp40.000 / jam'],
        ];

        return view('pages.reservasi', compact('spaceTypes'));
    }

    public function konfirmasi(): View
    {
        return view('pages.konfirmasi');
    }
}
