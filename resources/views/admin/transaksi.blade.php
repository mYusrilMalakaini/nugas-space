@extends('layouts.app')

@section('title', 'Manajemen Transaksi - Urban Space')
@section('body_class', "min-h-screen bg-slate-50 font-['Poppins'] text-slate-800")

@section('content')
    <div class="min-h-screen lg:flex">
        <aside class="bg-slate-950 px-6 py-6 text-white lg:fixed lg:inset-y-0 lg:flex lg:w-64 lg:flex-col">
            <a href="{{ route('admin.dashboard') }}" class="inline-flex w-fit items-center rounded-lg bg-white px-3 py-2">
                <img
                    src="{{ asset('assets/images/logo-urbanspace.png') }}"
                    alt="Urban Space"
                    class="h-6 w-auto object-contain"
                >
            </a>

            <div class="mt-10">
                <p class="mb-3 text-[10px] font-bold uppercase tracking-[2px] text-slate-500">Menu Admin</p>
                <a href="{{ route('admin.transaksi') }}" class="flex items-center gap-3 rounded-lg bg-red-600 px-4 py-3 text-sm font-semibold text-white">
                    <i class="fa-solid fa-receipt w-5"></i>Transaksi &amp; Laporan
                </a>
                <a href="{{ route('admin.dashboard') }}" class="mt-2 flex items-center gap-3 rounded-lg border border-white/10 px-4 py-3 text-sm font-semibold text-slate-300 transition hover:border-red-500 hover:bg-white/5 hover:text-white">
                    <i class="fa-solid fa-gauge-high w-5"></i>Dashboard Admin
                </a>
                <a href="{{ route('admin.denah') }}" class="mt-2 flex items-center gap-3 rounded-lg border border-white/10 px-4 py-3 text-sm font-semibold text-slate-300 transition hover:border-red-500 hover:bg-white/5 hover:text-white">
                    <i class="fa-regular fa-map w-5"></i>Lihat Katalog / Denah
                </a>
            </div>

            <div class="mt-6 border-t border-white/10 pt-5 lg:mt-auto">
                <div class="mb-4 hidden text-xs text-slate-500 lg:block">
                    <p class="font-semibold text-slate-300">Urban Space Admin</p>
                    <p class="mt-1">Urban Space</p>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button
                    type="submit"
                    
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold text-red-400 transition hover:bg-red-500/10 hover:text-red-300"
                >
                    <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i>
                    <span>Logout Staff</span>
                </button>
                </form>
            </div>
        </aside>

        <main class="w-full px-5 py-8 sm:px-8 lg:ml-64 lg:px-10">
            <div class="mx-auto max-w-7xl">
                <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[2px] text-red-600">Admin Panel</p>
                        <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Manajemen Transaksi</h1>
                        <p class="mt-2 text-sm text-slate-500">Pantau reservasi, verifikasi pembayaran, dan rekap operasional Urban Space.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-red-300 hover:text-red-600">
                            <i class="fa-solid fa-gauge-high mr-2"></i>Dashboard Admin
                        </a>
                        <a id="exportCsv" href="{{ route('admin.transaksi.export') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-red-300 hover:text-red-600">
                            <i class="fa-solid fa-file-csv mr-2"></i>Export CSV
                        </a>
                        <button id="refreshButton" class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700">
                            <i class="fa-solid fa-rotate mr-2"></i>Refresh
                        </button>
                    </div>
                </div>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Total Transaksi</span><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600"><i class="fa-solid fa-receipt"></i></span></div>
                        <p id="totalTransactions" class="mt-4 text-2xl font-extrabold">0</p><p class="mt-1 text-[11px] text-slate-400">Seluruh data reservasi</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Menunggu Verifikasi</span><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><i class="fa-regular fa-clock"></i></span></div>
                        <p id="pendingTransactions" class="mt-4 text-2xl font-extrabold">0</p><p class="mt-1 text-[11px] text-slate-400">Perlu tindakan admin</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Terverifikasi</span><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i class="fa-solid fa-circle-check"></i></span></div>
                        <p id="verifiedTransactions" class="mt-4 text-2xl font-extrabold">0</p><p class="mt-1 text-[11px] text-slate-400">Pembayaran disetujui</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between"><span class="text-xs font-semibold text-slate-500">Pendapatan Terverifikasi</span><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50 text-red-600"><i class="fa-solid fa-wallet"></i></span></div>
                        <p id="verifiedRevenue" class="mt-4 text-xl font-extrabold">IDR 0</p><p class="mt-1 text-[11px] text-slate-400">Dari transaksi terverifikasi</p>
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
                                <input id="monitorDate" type="date" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs outline-none focus:border-red-400">
                            </div>
                            <div>
                                <label for="monitorTime" class="mb-1 block text-[10px] font-semibold text-slate-500">Jam mulai (08.00 - 17.00)</label>
                                <input id="monitorTime" type="time" min="08:00" max="16:00" value="09:00" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs outline-none focus:border-red-400">
                            </div>
                            <div class="col-span-2 sm:col-span-1">
                                <label for="monitorDuration" class="mb-1 block text-[10px] font-semibold text-slate-500">Durasi cek</label>
                                <select id="monitorDuration" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs outline-none focus:border-red-400">
                                    <option value="1">1 jam</option><option value="2">2 jam</option><option value="3">3 jam</option><option value="4">4 jam</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        <div class="flex items-center gap-3 rounded-xl bg-emerald-50 p-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                            <div><p class="text-xs font-bold text-emerald-800">Tersedia</p><p id="availableUnits" class="text-[11px] text-emerald-700">0 unit</p></div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl bg-amber-50 p-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                            <div><p class="text-xs font-bold text-amber-800">Menunggu pembayaran/verifikasi</p><p id="pendingUnits" class="text-[11px] text-amber-700">0 unit</p></div>
                        </div>
                        <div class="flex items-center gap-3 rounded-xl bg-red-50 p-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-red-500"></span>
                            <div><p class="text-xs font-bold text-red-800">Terverifikasi / terpesan</p><p id="bookedUnits" class="text-[11px] text-red-700">0 unit</p></div>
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
                            <div class="mt-3 flex items-end justify-between"><p id="cashCount" class="text-2xl font-extrabold">0</p><p id="cashRevenue" class="text-sm font-bold text-slate-700">IDR 0</p></div>
                            <p class="mt-1 text-[11px] text-slate-400">Jumlah transaksi / nilai terverifikasi</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold text-slate-500">Transaksi Non-cash</p>
                            <div class="mt-3 flex items-end justify-between"><p id="noncashCount" class="text-2xl font-extrabold">0</p><p id="noncashRevenue" class="text-sm font-bold text-slate-700">IDR 0</p></div>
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
            </div>
        </main>
    </div>
@endsection

@push('scripts')
    <script>
        window.ADMIN_TRANSAKSI_DATA = {
            transactions: @json($transactions ?? []),
            paginated: @json($paginatedTransactions ?? null),
            spaces: @json($spaces ?? []),
            listUrl: @json(route('admin.transaksi')),
            verifyUrlTemplate: @json(url('/admin/transaksi/__ID__/verify')),
            cancelUrlTemplate: @json(url('/admin/transaksi/__ID__/cancel'))
        };
    </script>
    <script src="{{ asset('assets/js/admin-transaksi.js') }}" defer></script>
@endpush
