<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class BookingController extends Controller
{
    public function reservasi(): View
    {
        $spaceTypes = [
            ['value' => 'individual', 'price' => 15000, 'label' => 'Individual Desk — Rp15.000 / jam'],
            ['value' => 'group', 'price' => 40000, 'label' => 'Group Desk — Rp40.000 / jam'],
            ['value' => 'silent', 'price' => 20000, 'label' => 'Silent Room — Rp20.000 / jam'],
            ['value' => 'conference', 'price' => 75000, 'label' => 'Conference Room — Rp75.000 / jam'],
        ];

        return view('pages.reservasi', compact('spaceTypes'));
    }

    public function konfirmasi(): View
    {
        return view('pages.konfirmasi');
    }
}
