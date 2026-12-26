@extends('layouts.app')

@section('title', 'Manajemen Transaksi - Urban Space')
@section('body_class', "bg-slate-50 font-['Poppins'] text-slate-800 antialiased")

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
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebarBackdrop" class="fixed inset-0 z-30 hidden bg-slate-900/40 lg:hidden"></div>

        <!-- Sidebar Kiri Admin (Seragam Light Theme) -->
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
                    <button type="button" id="closeSidebarBtn" class="text-slate-400 hover:text-slate-700 lg:hidden" aria-label="Tutup menu sidebar">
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
                            <a href="{{ route('admin.denah') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                <i class="fa-regular fa-map w-4 text-center text-slate-400"></i>
                                <span>Lihat Katalog / Denah</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.transaksi') }}" class="flex items-center gap-3 rounded-lg bg-red-50 px-3 py-2.5 font-semibold text-red-600">
                                <i class="fa-solid fa-receipt w-4 text-center"></i>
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

        <!-- Konten Utama -->
        <div class="flex flex-1 flex-col overflow-x-hidden">
            <header class="sticky top-0 z-30 flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-4">
                <div class="flex items-center gap-4">
                    <button type="button" id="openSidebarBtn" class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden" aria-label="Buka menu sidebar">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div>
                        <h1 class="text-lg font-extrabold text-slate-900 md:text-xl">
                            Manajemen Transaksi
                        </h1>
                        <p class="text-[11px] text-slate-400">
                            Pantau reservasi, verifikasi pembayaran, dan rekap operasional Urban Space.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a id="exportCsv" href="{{ route('admin.transaksi.export') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs transition hover:border-red-300 hover:text-red-600">
                        <i class="fa-solid fa-file-csv mr-2"></i>Export CSV
                    </a>
                    <button id="refreshButton" type="button" class="inline-flex items-center rounded-lg bg-red-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-red-700">
                        <i class="fa-solid fa-rotate mr-2"></i>Refresh
                    </button>

                    <div class="hidden items-center gap-3 border-l border-slate-200 pl-4 sm:flex">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">
                            {{ $adminInitials }}
                        </div>
                        <div class="text-left">
                            <p id="adminEmailDisplay" class="text-xs font-bold text-slate-800">{{ $adminEmail }}</p>
                            <p class="text-[10px] font-semibold text-red-600">Administrator</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 p-5 sm:p-6 lg:p-8">
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Total Transaksi</span><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600"><i class="fa-solid fa-receipt"></i></span></div>
                        <p id="totalTransactions" class="mt-4 text-2xl font-extrabold">{{ $summary['total_transactions'] ?? 0 }}</p><p class="mt-1 text-[11px] text-slate-400">Seluruh data reservasi</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Menunggu Verifikasi</span><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><i class="fa-regular fa-clock"></i></span></div>
                        <p id="pendingTransactions" class="mt-4 text-2xl font-extrabold">{{ $summary['pending_transactions'] ?? 0 }}</p><p class="mt-1 text-[11px] text-slate-400">Perlu tindakan admin</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Terverifikasi</span><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i class="fa-solid fa-circle-check"></i></span></div>
                        <p id="verifiedTransactions" class="mt-4 text-2xl font-extrabold">{{ $summary['verified_transactions'] ?? 0 }}</p><p class="mt-1 text-[11px] text-slate-400">Pembayaran disetujui</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Pendapatan Terverifikasi</span><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600"><i class="fa-solid fa-wallet"></i></span></div>
                        <p id="verifiedRevenue" class="mt-4 text-xl font-extrabold">IDR {{ number_format($summary['verified_revenue'] ?? 0, 0, ',', '.') }}</p><p class="mt-1 text-[11px] text-slate-400">Dari transaksi terverifikasi</p>
                    </div>
                </div>

                <section class="mt-7 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                        <div>
                            <h2 class="font-bold">Monitoring Meja &amp; Ruangan</h2>
                            <p class="mt-1 text-xs text-slate-400">Cek unit yang sudah dipesan berdasarkan tanggal dan jam pilihan.</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <div>
                                <label for="monitorDate" class="mb-1 block text-[10px] font-semibold text-slate-500">Tanggal</label>
                                <input id="monitorDate" type="date" value="{{ $monitorDate ?? now()->toDateString() }}" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs outline-none focus:border-red-400">
                            </div>
                            <div>
                                <label for="monitorTime" class="mb-1 block text-[10px] font-semibold text-slate-500">Jam mulai (08.00 - 17.00)</label>
                                <input id="monitorTime" type="time" min="08:00" max="16:00" value="09:00" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs outline-none focus:border-red-400">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="monitorDuration" class="mb-1 block text-[10px] font-semibold text-slate-500">Durasi cek</label>
                                <select id="monitorDuration" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs outline-none focus:border-red-400">
                                    @for ($dur = 1; $dur <= 9; $dur++)
                                        <option value="{{ $dur }}">{{ $dur }} jam</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="flex items-center gap-3 rounded-xl bg-emerald-50 p-3">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-emerald-500"></span>
                            <div><p class="text-xs font-bold text-emerald-800">Tersedia</p><p id="availableUnits" class="text-[11px] text-emerald-700">0 unit</p></div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl bg-amber-50 p-3">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-500"></span>
                            <div><p class="text-xs font-bold text-amber-800">Menunggu pembayaran/verifikasi</p><p id="pendingUnits" class="text-[11px] text-amber-700">0 unit</p></div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl bg-red-50 p-3">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-red-500"></span>
                            <div><p class="text-xs font-bold text-red-800">Terverifikasi / terpesan</p><p id="bookedUnits" class="text-[11px] text-red-700">0 unit</p></div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl bg-slate-100 p-3">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-slate-500"></span>
                            <div><p class="text-xs font-bold text-slate-700">Maintenance</p><p id="maintenanceUnits" class="text-[11px] text-slate-600">0 unit</p></div>
                        </div>
                    </div>

                    <div class="mt-5 max-h-80 overflow-auto">
                        <table class="w-full min-w-[650px] text-left text-xs">
                            <thead class="sticky top-0 bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500">
                                <tr><th class="px-4 py-3 font-bold">Kode Unit</th><th class="px-4 py-3 font-bold">Tipe</th><th class="px-4 py-3 font-bold">Status pada jadwal dipilih</th><th class="px-4 py-3 font-bold">Detail booking</th></tr>
                            </thead>
                            <tbody id="unitMonitoringTable" class="divide-y divide-slate-100">
                                <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Memuat status unit...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="mt-7 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                        <div><h2 class="font-bold">Laporan Operasional</h2><p class="mt-1 text-xs text-slate-400">Ringkasan metode pembayaran dan status transaksi</p></div>
                        <span id="reportPeriod" class="text-xs text-slate-500"></span>
                    </div>
                    <div class="mt-5 grid gap-4 md:grid-cols-2">
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold text-slate-500">Transaksi Cash</p>
                            <div class="mt-3 flex items-end justify-between"><p id="cashCount" class="text-2xl font-extrabold">{{ $summary['cash_count'] ?? 0 }}</p><p id="cashRevenue" class="text-sm font-bold text-slate-700">IDR {{ number_format($summary['cash_revenue'] ?? 0, 0, ',', '.') }}</p></div>
                            <p class="mt-1 text-[11px] text-slate-400">Jumlah transaksi / nilai terverifikasi</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold text-slate-500">Transaksi Non-cash</p>
                            <div class="mt-3 flex items-end justify-between"><p id="noncashCount" class="text-2xl font-extrabold">{{ $summary['noncash_count'] ?? 0 }}</p><p id="noncashRevenue" class="text-sm font-bold text-slate-700">IDR {{ number_format($summary['noncash_revenue'] ?? 0, 0, ',', '.') }}</p></div>
                            <p class="mt-1 text-[11px] text-slate-400">Jumlah transaksi / nilai terverifikasi</p>
                        </div>
                    </div>
                </section>

                <section class="mt-7 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 p-5 sm:p-6">
                        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                            <div><h2 class="font-bold">Daftar Transaksi Reservasi</h2><p class="mt-1 text-xs text-slate-400">Verifikasi pembayaran dan pantau status setiap pemesanan.</p></div>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <div class="relative"><i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i><input id="searchInput" type="search" value="{{ request('search', '') }}" placeholder="Cari nama / email / kode..." class="w-full rounded-lg border border-slate-200 py-2.5 pl-9 pr-3 text-xs outline-none focus:border-red-400 sm:w-56"></div>
                                <select id="statusFilter" class="rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-xs outline-none focus:border-red-400">
                                    <option value="all" @selected(request('status', 'all') === 'all')>Semua status</option>
                                    <option value="pending_payment" @selected(request('status') === 'pending_payment')>Menunggu pembayaran</option>
                                    <option value="waiting_verification" @selected(request('status') === 'waiting_verification')>Menunggu verifikasi</option>
                                    <option value="verified" @selected(request('status') === 'verified')>Terverifikasi</option>
                                    <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-xs">
                            <thead class="bg-slate-50 text-[10px] uppercase tracking-wider text-slate-500">
                                <tr><th class="px-5 py-4 font-bold">ID / Pemesan</th><th class="px-5 py-4 font-bold">Ruang &amp; Jadwal</th><th class="px-5 py-4 font-bold">Pembayaran</th><th class="px-5 py-4 font-bold">Total</th><th class="px-5 py-4 font-bold">Status</th><th class="px-5 py-4 text-right font-bold">Aksi</th></tr>
                            </thead>
                            <tbody id="transactionTable" class="divide-y divide-slate-100">
                                <tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">Belum ada transaksi. Buat reservasi dari halaman Reservasi untuk melihat data di sini.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-xs sm:flex-row">
                        <span id="tableCount" class="text-slate-500">Menampilkan 0 transaksi</span>
                        <nav id="paginationControls" aria-label="Navigasi Halaman Transaksi" class="flex flex-wrap items-center justify-center gap-1.5"></nav>
                    </div>
                </section>
            </main>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.ADMIN_TRANSAKSI_DATA = {
            summary: @json($summary ?? []),
            paginated: @json($paginatedTransactions ?? null),
            monitorDate: @json($monitorDate ?? now()->toDateString()),
            monitoringBookings: @json($monitoringBookings ?? []),
            spaces: @json($spaces ?? []),
            listUrl: @json(route('admin.transaksi')),
            verifyUrlTemplate: @json(url('/admin/transaksi/__ID__/verify')),
            cancelUrlTemplate: @json(url('/admin/transaksi/__ID__/cancel'))
        };
    </script>
    <script src="{{ asset('assets/js/admin-transaksi.js') }}" defer></script>
@endpush
