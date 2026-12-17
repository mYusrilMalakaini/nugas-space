<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard');
    }

    public function denah(): View
    {
        return view('admin.denah');
    }

    public function transaksi(): View
    {
        return view('admin.transaksi');
    }
}
