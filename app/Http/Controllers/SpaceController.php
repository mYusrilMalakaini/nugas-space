<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SpaceController extends Controller
{
    public function fasilitas(): View
    {
        return view('pages.fasilitas');
    }
}
