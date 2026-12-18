@extends('layouts.app')

@section('title', 'Katalog & Denah Ruangan (Admin) - Urban Space')
@section('body_class', "bg-slate-50 font-['Poppins'] text-slate-800 antialiased")

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/Fasilitas.css') }}">
@endpush

@php
    $adminUser = auth()->user();
    $adminEmail = $adminUser?->email ?? 'staff@urbanspace.test';
    $adminName = trim($adminUser?->name ?? 'Admin');
    $nameParts = preg_split('/\s+/', $adminName) ?: [];
    $adminInitials = count($nameParts) >= 2
        ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1], 0, 1))
        : strtoupper(substr($adminName, 0, 2));
@endphp

@section('content')
    <div class="flex min-h-screen">

        <!-- Sidebar Kiri Admin -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col justify-between border-r border-slate-200 bg-white px-5 py-6 transition-transform duration-200 lg:static lg:translate-x-0">
            <div>
                <!-- Brand Logo -->
                <div class="mb-8 flex items-center justify-between px-2">
                    <a href="{{ route('admin.dashboard') }}" class="flex flex-col items-start leading-none">
                        <img
                            src="{{ asset('assets/images/logo-urbanspace.png') }}"
                            alt="Urban Space"
                            class="h-6 w-auto object-contain"
                        >
                        <span class="mt-1.5 text-[10px] font-bold tracking-[3px] text-red-600">ADMIN PANEL</span>
                    </a>
                    <button type="button" id="closeSidebarBtn" class="text-slate-400 hover:text-slate-700 lg:hidden">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <!-- Menu Grup: MANAGE -->
                <div class="mb-6">
                    <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                        Manage
                    </p>
                    <ul class="space-y-1 text-xs font-medium">
                        <li>
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                <i class="fa-solid fa-table-cells-large w-4 text-center text-slate-400"></i>
                                <span>Dashboard Admin</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.dashboard') }}#inventorySection" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                <i class="fa-solid fa-chair w-4 text-center text-slate-400"></i>
                                <span>Meja &amp; Ruangan</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.denah') }}" class="flex items-center gap-3 rounded-lg bg-red-50 px-3 py-2.5 font-semibold text-red-600">
                                <i class="fa-regular fa-map w-4 text-center"></i>
                                <span>Lihat Katalog / Denah</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.transaksi') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                <i class="fa-solid fa-receipt w-4 text-center text-slate-400"></i>
                                <span>Manajemen Transaksi</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Tombol Logout -->
            <div class="border-t border-slate-100 pt-4">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button
                    type="submit"
                    
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                >
                    <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i>
                    <span>Logout Staff</span>
                </button>
                </form>
            </div>
        </aside>

        <!-- Konten Denah Admin -->
        <div class="flex flex-1 flex-col overflow-x-hidden">
            <header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-4">
                    <button type="button" id="openSidebarBtn" class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div>
                        <h1 class="text-lg font-extrabold text-slate-900 md:text-xl">
                            Katalog &amp; Denah Ruangan <span class="text-red-600">(Admin)</span>
                        </h1>
                        <p class="text-[11px] text-slate-400">
                            Pantau ketersediaan seluruh meja dan Meeting Room secara real-time (jam operasional 08.00 - 17.00 WIB).
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="hidden items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-red-300 hover:text-red-600 sm:inline-flex"
                    >
                        <i class="fa-solid fa-arrow-left"></i>
                        <span>Kembali ke Dashboard</span>
                    </a>

                    <div class="flex items-center gap-3 border-l border-slate-200 pl-4">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">
                            {{ $adminInitials }}
                        </div>
                        <div class="hidden text-left sm:block">
                            <p id="adminEmailDisplay" class="text-xs font-bold text-slate-800">{{ $adminEmail }}</p>
                            <p class="text-[10px] font-semibold text-red-600">Administrator</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 p-6">
                @include('partials.floorplan', ['mode' => 'admin'])
            </main>
        </div>
    </div>

    <!-- Modal Detail Status Unit Khusus Admin -->
    <div id="adminUnitDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4 backdrop-blur-[1px]">
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4 text-white">
                <div>
                    <span id="adminModalZone" class="text-[10px] font-bold uppercase tracking-widest text-red-400">LANTAI 1</span>
                    <h3 id="adminModalHeading" class="text-lg font-bold">Detail Unit</h3>
                </div>
                <button type="button" id="closeAdminUnitModal" class="text-slate-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="p-6">
                <div class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Kategori:</span>
                        <span id="adminModalCategory" class="font-bold text-slate-800">-</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Tarif Sewa:</span>
                        <span id="adminModalRate" class="font-bold text-red-600">-</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-slate-500">Jadwal Dicek:</span>
                        <span id="adminModalSchedule" class="font-semibold text-slate-800">-</span>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <span class="shrink-0 text-slate-500">Fasilitas:</span>
                        <span id="adminModalFacilities" class="text-right font-medium text-slate-700">-</span>
                    </div>
                    <div class="flex items-center justify-between border-t border-slate-200 pt-2.5">
                        <span class="text-slate-500">Status:</span>
                        <span id="adminModalStatus" class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold">Tersedia</span>
                    </div>
                </div>

                <div class="mt-4 rounded-lg border border-slate-200 bg-white p-3.5 text-xs text-slate-600">
                    <p class="mb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Informasi Pemesanan</p>
                    <p id="adminModalBookingDetail" class="font-medium text-slate-700">-</p>
                </div>

                <div class="mt-6 flex gap-3">
                    <button
                        type="button"
                        id="btnCloseAdminUnitModal"
                        class="flex-1 rounded-lg border border-slate-300 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Tutup
                    </button>
                    <a
                        href="{{ route('admin.transaksi') }}"
                        class="flex flex-1 items-center justify-center rounded-lg bg-red-600 py-2.5 text-xs font-semibold text-white shadow-md hover:bg-red-700"
                    >
                        Lihat Transaksi
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Notifikasi -->
    <div
        id="toast"
        class="fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2 rounded-lg bg-slate-900 px-5 py-3 text-center text-xs font-medium text-white shadow-xl"
    >
        Notifikasi
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/fasilitas.js') }}"></script>
    <script>
        (function () {
            const sidebar = document.getElementById("sidebar");
            const openBtn = document.getElementById("openSidebarBtn");
            const closeBtn = document.getElementById("closeSidebarBtn");
            if (openBtn && sidebar) {
                openBtn.addEventListener("click", function () {
                    sidebar.classList.remove("-translate-x-full");
                });
            }
            if (closeBtn && sidebar) {
                closeBtn.addEventListener("click", function () {
                    sidebar.classList.add("-translate-x-full");
                });
            }
        })();
    </script>
@endpush
