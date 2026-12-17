@extends('layouts.app')

@section('title', 'Admin Dashboard (Manajemen Meja & Ruangan) - Urban Space')
@section('body_class', "bg-slate-50 font-['Poppins'] text-slate-800 antialiased")

@php
    $totalUnits = $metrics['total'] ?? $allSpaces->count();
    $availUnits = $metrics['available'] ?? 0;
    $occUnits = $metrics['occupied'] ?? 0;
    $maintUnits = $metrics['maintenance'] ?? 0;
    $availPct = $totalUnits > 0 ? round(($availUnits / $totalUnits) * 100) : 0;
    $occPct = $totalUnits > 0 ? round(($occUnits / $totalUnits) * 100) : 0;
    $maintPct = $totalUnits > 0 ? round(($maintUnits / $totalUnits) * 100) : 0;
    $maxRevenue = $metrics['max_hourly_revenue'] ?? 0;
    $individualCount = $metrics['individual_count'] ?? 0;
    $meetingCount = $metrics['meeting_count'] ?? 0;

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

        <!-- Sidebar Kiri -->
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
                            <a href="#top" class="flex items-center gap-3 rounded-lg bg-red-50 px-3 py-2.5 font-semibold text-red-600">
                                <i class="fa-solid fa-table-cells-large w-4 text-center"></i>
                                <span>Dashboard Admin</span>
                            </a>
                        </li>
                        <li>
                            <a href="#inventorySection" class="flex items-center justify-between rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid fa-chair w-4 text-center text-slate-400"></i>
                                    <span>Meja &amp; Ruangan</span>
                                </div>
                                <span id="sidebarTotalBadge" class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">{{ $totalUnits }}</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.denah') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                <i class="fa-regular fa-map w-4 text-center text-slate-400"></i>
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

                <!-- Filter Cepat Kategori dari Sidebar -->
                <div class="mb-6">
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                        Kategori Ruang
                    </p>
                    <ul class="ml-4 space-y-1 border-l-2 border-slate-100 pl-3 text-xs text-slate-500">
                        <li><button type="button" onclick="setCategoryFilter('all')" class="py-1 font-medium hover:text-red-600">Semua Unit ({{ $totalUnits }})</button></li>
                        <li><button type="button" onclick="setCategoryFilter('Individual Desk')" class="py-1 hover:text-red-600">Individual Desk ({{ $individualCount }})</button></li>
                        <li><button type="button" onclick="setCategoryFilter('Meeting Room')" class="py-1 hover:text-red-600">Meeting Room ({{ $meetingCount }})</button></li>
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

        <!-- Konten Dashboard Utama -->
        <div id="top" class="flex flex-1 flex-col overflow-x-hidden">
            <header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-4">
                    <button type="button" id="openSidebarBtn" class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div>
                        <h1 class="text-lg font-extrabold text-slate-900 md:text-xl">
                            Manajemen Meja &amp; Ruangan
                        </h1>
                        <p class="text-[11px] text-slate-400">
                            Kelola status ketersediaan, tarif per jam, dan fasilitas 88 unit fisik yang tersinkron langsung ke database &amp; denah.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <a
                        href="{{ route('admin.denah') }}"
                        class="hidden items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700 sm:inline-flex"
                    >
                        <i class="fa-regular fa-map"></i>
                        <span>Buka Denah Ruangan</span>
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

            <main class="mx-auto w-full max-w-7xl flex-1 p-6">
                @if (session('success'))
                    <div class="mb-5 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-700">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                <!-- 4 Card Analitik -->
                <section class="mb-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-900 text-white">
                                    <i class="fa-solid fa-layer-group text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-slate-400">Total Meja &amp; Ruang</p>
                                    <p id="metricTotalUnits" class="text-lg font-extrabold text-slate-900">{{ $totalUnits }} Unit</p>
                                </div>
                            </div>
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">Denah Tetap</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-3">
                            <div>
                                <span class="text-[11px] text-slate-400">Kategori Ruang Aktif</span>
                                <p id="metricTotalCategories" class="text-sm font-extrabold text-slate-800">2 Kategori</p>
                            </div>
                            <div class="flex items-end gap-1">
                                <span class="h-3 w-1.5 rounded-full bg-slate-300"></span>
                                <span class="h-5 w-1.5 rounded-full bg-slate-400"></span>
                                <span class="h-4 w-1.5 rounded-full bg-slate-300"></span>
                                <span class="h-7 w-1.5 rounded-full bg-slate-900"></span>
                                <span class="h-6 w-1.5 rounded-full bg-red-600"></span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                    <i class="fa-solid fa-circle-check text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-slate-400">Tersedia (Available)</p>
                                    <p id="metricAvailableUnits" class="text-lg font-extrabold text-slate-900">{{ $availUnits }} Unit</p>
                                </div>
                            </div>
                            <span id="metricAvailablePct" class="text-sm font-extrabold text-emerald-600">{{ $availPct }}%</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-3">
                            <span class="text-[11px] text-slate-400">Siap dipesan mahasiswa</span>
                            <div class="flex items-end gap-1">
                                <span class="h-4 w-1.5 rounded-full bg-emerald-200"></span>
                                <span class="h-6 w-1.5 rounded-full bg-emerald-400"></span>
                                <span class="h-5 w-1.5 rounded-full bg-emerald-300"></span>
                                <span class="h-7 w-1.5 rounded-full bg-emerald-600"></span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-50 text-red-600">
                                    <i class="fa-solid fa-user-clock text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-slate-400">Terisi / Digunakan</p>
                                    <p id="metricOccupiedUnits" class="text-lg font-extrabold text-slate-900">{{ $occUnits }} Unit</p>
                                </div>
                            </div>
                            <span id="metricOccupiedPct" class="text-sm font-extrabold text-red-600">{{ $occPct }}%</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-3">
                            <span class="text-[11px] text-slate-400">Terkunci di denah</span>
                            <div class="flex items-end gap-1">
                                <span class="h-3 w-1.5 rounded-full bg-red-200"></span>
                                <span class="h-7 w-1.5 rounded-full bg-red-600"></span>
                                <span class="h-5 w-1.5 rounded-full bg-red-400"></span>
                                <span class="h-6 w-1.5 rounded-full bg-red-500"></span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                    <i class="fa-solid fa-screwdriver-wrench text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-slate-400">Maintenance / Perbaikan</p>
                                    <p id="metricMaintenanceUnits" class="text-lg font-extrabold text-slate-900">{{ $maintUnits }} Unit</p>
                                </div>
                            </div>
                            <span id="metricMaintenancePct" class="text-sm font-extrabold text-amber-600">{{ $maintPct }}%</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-3">
                            <span class="text-[11px] text-slate-400">Otomatis dinonaktifkan di denah</span>
                            <div class="flex items-end gap-1">
                                <span class="h-5 w-1.5 rounded-full bg-amber-300"></span>
                                <span class="h-3 w-1.5 rounded-full bg-amber-200"></span>
                                <span class="h-6 w-1.5 rounded-full bg-amber-500"></span>
                                <span class="h-4 w-1.5 rounded-full bg-amber-400"></span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Distribusi Kategori & Proporsi Status -->
                <section class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs lg:col-span-2">
                        <div class="mb-4 flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">
                                    Distribusi Ketersediaan per Kategori
                                </h2>
                                <p class="text-xs text-slate-400">
                                    Pantau jumlah unit tersedia berdasarkan tipe area belajar Urban Space
                                </p>
                            </div>
                            <span class="rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                Database MySQL
                            </span>
                        </div>

                        <div id="categoryBreakdownList" class="space-y-4 pt-2"></div>
                    </div>

                    <div class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                        <div>
                            <div class="flex items-center justify-between">
                                <h2 class="text-sm font-bold text-slate-900">Ringkasan Potensi Tarif</h2>
                                <i class="fa-solid fa-coins text-red-600"></i>
                            </div>
                            <p class="mt-1 text-xs text-slate-400">Total potensi pendapatan sewa maksimal per jam jika seluruh unit terisi:</p>
                            <p id="metricMaxRevenuePerHour" class="mt-2 text-2xl font-extrabold text-red-600">
                                IDR {{ number_format($maxRevenue, 0, ',', '.') }} / jam
                            </p>

                            <div class="my-5 flex items-center justify-center gap-3 py-2">
                                <div class="flex h-24 w-24 flex-col items-center justify-center rounded-full bg-slate-900 text-white shadow-md">
                                    <span id="bubbleAvailPct" class="text-lg font-extrabold">{{ $availPct }}%</span>
                                    <span class="text-[9px] uppercase tracking-wider text-slate-300">Tersedia</span>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <div class="flex h-14 w-14 flex-col items-center justify-center rounded-full bg-red-600 text-white shadow">
                                        <span id="bubbleOccPct" class="text-xs font-extrabold">{{ $occPct }}%</span>
                                        <span class="text-[8px]">Terisi</span>
                                    </div>
                                    <div class="flex h-12 w-12 flex-col items-center justify-center rounded-full bg-amber-500 text-white shadow">
                                        <span id="bubbleMaintPct" class="text-[11px] font-extrabold">{{ $maintPct }}%</span>
                                        <span class="text-[7px]">Maint</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <button
                                type="button"
                                id="btnSetAllAvailable"
                                onclick="setAllAvailable()"
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-red-600 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <i class="fa-solid fa-check-double mr-1.5"></i> Set Semua Unit "Tersedia"
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Tabel Manajemen Meja & Ruangan (88 Unit Denah Tetap) -->
                <section id="inventorySection" class="rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-6 lg:flex-row lg:items-center">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                Daftar Inventaris Meja &amp; Ruangan ({{ $totalUnits }} Unit)
                            </h2>
                            <p class="text-xs text-slate-400">
                                Ubah status ketersediaan langsung, tarif sewa per jam, atau detail fasilitas unit pada database.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <div class="flex items-center rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 focus-within:border-red-500 focus-within:bg-white">
                                <i class="fa-solid fa-magnifying-glass mr-2 text-xs text-slate-400"></i>
                                <input
                                    type="text"
                                    id="searchInput"
                                    value="{{ request('search', '') }}"
                                    placeholder="Cari kode / nama (cth: M-12, MR-1)..."
                                    class="w-44 bg-transparent text-xs text-slate-800 outline-none sm:w-52"
                                >
                            </div>

                            <select
                                id="filterFloor"
                                class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 outline-none focus:border-red-500 focus:bg-white"
                            >
                                <option value="all" @selected(request('floor', 'all') === 'all')>Semua Lantai</option>
                                <option value="Lantai 1 - Non-Smoking" @selected(request('floor') === 'Lantai 1 - Non-Smoking')>Lantai 1 - Non-Smoking</option>
                                <option value="Lantai 2 - Non-Smoking" @selected(request('floor') === 'Lantai 2 - Non-Smoking')>Lantai 2 - Non-Smoking</option>
                                <option value="Lantai 2 - Smoking Indoor" @selected(request('floor') === 'Lantai 2 - Smoking Indoor')>Lantai 2 - Smoking Indoor</option>
                            </select>

                            <select
                                id="filterCategory"
                                class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 outline-none focus:border-red-500 focus:bg-white"
                            >
                                <option value="all" @selected(request('category', 'all') === 'all')>Semua Kategori</option>
                                <option value="Individual Desk" @selected(request('category') === 'Individual Desk')>Individual Desk</option>
                                <option value="Meeting Room" @selected(request('category') === 'Meeting Room')>Meeting Room</option>
                            </select>

                            <select
                                id="filterStatus"
                                class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 outline-none focus:border-red-500 focus:bg-white"
                            >
                                <option value="all" @selected(request('status', 'all') === 'all')>Semua Status</option>
                                <option value="available" @selected(request('status') === 'available')>Tersedia (Live)</option>
                                <option value="occupied" @selected(request('status') === 'occupied')>Terisi (Occupied)</option>
                                <option value="maintenance" @selected(request('status') === 'maintenance')>Maintenance (Disable)</option>
                            </select>
                        </div>
                    </div>

                    <div class="max-h-[540px] overflow-auto">
                        <table class="w-full border-collapse text-left">
                            <thead class="sticky top-0 z-10 bg-slate-50">
                                <tr class="border-b border-slate-100 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    <th class="py-3.5 pl-6 pr-3">ID / Kode</th>
                                    <th class="px-3 py-3.5">Nama Meja &amp; Ruangan</th>
                                    <th class="px-3 py-3.5">Lokasi &amp; Zona</th>
                                    <th class="px-3 py-3.5">Status Ketersediaan</th>
                                    <th class="px-3 py-3.5">Harga / Jam</th>
                                    <th class="py-3.5 pl-3 pr-6 text-right">Edit</th>
                                </tr>
                            </thead>
                            <tbody id="crudTableBody" class="divide-y divide-slate-100 text-xs"></tbody>
                        </table>
                    </div>

                    <div id="emptyTableState" class="hidden py-12 text-center">
                        <i class="fa-regular fa-folder-open mb-2 text-3xl text-slate-300"></i>
                        <p class="text-sm font-bold text-slate-700">Data Meja / Ruangan Tidak Ditemukan</p>
                        <p class="text-xs text-slate-400">Coba ubah filter pencarian atau kategori ruang.</p>
                    </div>

                    <div class="flex flex-col justify-between gap-2 border-t border-slate-100 px-6 py-3.5 text-xs text-slate-400 sm:flex-row">
                        <span id="inventoryCountLabel">Menampilkan {{ $totalUnits }} dari {{ $totalUnits }} unit</span>
                        <span>Perubahan status dan tarif langsung tersimpan ke MySQL &amp; tersinkron ke Denah.</span>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- Modal Edit Data Meja / Ruangan -->
    <div id="crudModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4 backdrop-blur-[1px]">
        <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4 text-white">
                <div>
                    <span id="modalSubtitle" class="text-[10px] font-bold uppercase tracking-widest text-red-400">EDIT INVENTARIS</span>
                    <h3 id="modalTitle" class="text-base font-bold">Edit Data Meja &amp; Ruangan</h3>
                </div>
                <button type="button" id="closeModalBtn" class="text-slate-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="spaceForm" class="space-y-4 p-6">
                @csrf
                <input type="hidden" id="editSpaceId" value="">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="inputCode" class="mb-1 block text-xs font-semibold text-slate-600">Kode Unit (Tetap)</label>
                        <input type="text" id="inputCode" readonly
                            class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-bold uppercase text-slate-500 outline-none">
                    </div>

                    <div>
                        <label for="inputCategory" class="mb-1 block text-xs font-semibold text-slate-600">Kategori Ruang (Tetap)</label>
                        <input type="text" id="inputCategory" readonly
                            class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-medium text-slate-500 outline-none">
                    </div>
                </div>

                <div>
                    <label for="inputName" class="mb-1 block text-xs font-semibold text-slate-600">Nama Meja / Ruangan *</label>
                    <input type="text" id="inputName" required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-red-500">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="inputFloor" class="mb-1 block text-xs font-semibold text-slate-600">Lokasi Lantai (Tetap)</label>
                        <input type="text" id="inputFloor" readonly
                            class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-medium text-slate-500 outline-none">
                    </div>

                    <div>
                        <label for="inputPrice" class="mb-1 block text-xs font-semibold text-slate-600">Tarif / Jam (IDR) *</label>
                        <input type="number" id="inputPrice" min="0" step="1000" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-red-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="inputStatus" class="mb-1 block text-xs font-semibold text-slate-600">Status Ketersediaan *</label>
                        <select id="inputStatus"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold outline-none focus:border-red-500">
                            <option value="available">Tersedia (Available / Live)</option>
                            <option value="occupied">Terisi / Digunakan (Occupied)</option>
                            <option value="maintenance">Maintenance / Perbaikan (Disable)</option>
                        </select>
                    </div>

                    <div>
                        <label for="inputFacilities" class="mb-1 block text-xs font-semibold text-slate-600">Fasilitas (Pisahkan koma)</label>
                        <input type="text" id="inputFacilities" placeholder="Stop Kontak, Wi-Fi, AC"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs outline-none focus:border-red-500">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <button type="button" id="cancelModalBtn"
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" id="saveEditBtn"
                        class="rounded-lg bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-red-600/20 hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notifikasi -->
    <div id="toast"
        class="fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2 rounded-lg bg-slate-900 px-5 py-3 text-center text-xs font-medium text-white shadow-xl">
        Notifikasi
    </div>
@endsection

@push('scripts')
    <script>
        window.ADMIN_DASHBOARD_CONFIG = {
            spaces: @json($allSpaces->values()),
            routes: {
                spacesBase: @json(url('/admin/spaces')),
                setAllAvailable: @json(route('admin.spaces.allAvailable')),
            }
        };
    </script>
    <script src="{{ asset('assets/js/admin-dashboard.js') }}"></script>
@endpush
