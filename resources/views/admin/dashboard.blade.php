@extends('layouts.app')

@section('title', 'Admin Dashboard (CRUD Meja & Ruangan) - Urban Space')
@section('body_class', "bg-slate-50 font-['Poppins'] text-slate-800 antialiased")

@section('content')
    <div class="flex min-h-screen">

        <!-- Sidebar Kiri -->
        <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col justify-between border-r border-slate-200 bg-white px-5 py-6 transition-transform duration-200 lg:static lg:translate-x-0">
            <div>
                <!-- Brand Logo -->
                <div class="mb-8 flex items-center justify-between px-2">
                    <a href="{{ route('beranda') }}" class="flex flex-col leading-none">
                        <span class="text-2xl font-extrabold text-slate-900">Urban</span>
                        <span class="mt-1 text-[10px] font-bold tracking-[3px] text-red-600">ADMIN PANEL</span>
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
                                <span>Dashboard &amp; CRUD</span>
                            </a>
                        </li>
                        <li>
                            <a href="#crudSection" class="flex items-center justify-between rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                <div class="flex items-center gap-3">
                                    <i class="fa-solid fa-chair w-4 text-center text-slate-400"></i>
                                    <span>Meja &amp; Ruangan</span>
                                </div>
                                <span id="sidebarTotalBadge" class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700">0</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('fasilitas') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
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
                        <li>
                            <button type="button" onclick="openAddModal()" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
                                <i class="fa-solid fa-circle-plus w-4 text-center text-red-600"></i>
                                <span>Tambah Ruangan Baru</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Filter Cepat Kategori dari Sidebar -->
                <div class="mb-6">
                    <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                        Kategori Ruang
                    </p>
                    <ul class="ml-4 space-y-1 border-l-2 border-slate-100 pl-3 text-xs text-slate-500">
                        <li><button type="button" onclick="setCategoryFilter('all')" class="py-1 font-medium hover:text-red-600">Semua Unit</button></li>
                        <li><button type="button" onclick="setCategoryFilter('Individual Desk')" class="py-1 hover:text-red-600">Individual Desk</button></li>
                        <li><button type="button" onclick="setCategoryFilter('Group Desk')" class="py-1 hover:text-red-600">Group Desk</button></li>
                        <li><button type="button" onclick="setCategoryFilter('Silent Room')" class="py-1 hover:text-red-600">Silent Room</button></li>
                        <li><button type="button" onclick="setCategoryFilter('Conference Room')" class="py-1 hover:text-red-600">Conference Room</button></li>
                    </ul>
                </div>

                <!-- Menu Grup: PREFERENCES -->
                <div>
                    <p class="mb-3 px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                        Preferences
                    </p>
                    <ul class="space-y-1 text-xs font-medium text-slate-600">
                        <li>
                            <button type="button" onclick="resetDefaultData()" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left transition hover:bg-slate-100 hover:text-slate-900">
                                <i class="fa-solid fa-rotate-left w-4 text-center text-slate-400"></i>
                                <span>Reset Data Default</span>
                            </button>
                        </li>
                        <li>
                            <a href="{{ route('beranda') }}" class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition hover:bg-slate-100 hover:text-slate-900">
                                <i class="fa-solid fa-globe w-4 text-center text-slate-400"></i>
                                <span>Ke Halaman Utama</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Tombol Logout -->
            <div class="border-t border-slate-100 pt-4">
                <button
                    type="button"
                    id="logoutBtn"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                >
                    <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i>
                    <span>Logout Staff</span>
                </button>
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
                            Kelola data inventaris meja, kapasitas kursi, tarif per jam, serta status ketersediaan secara langsung.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <button
                        type="button"
                        onclick="openAddModal()"
                        class="hidden items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700 sm:inline-flex"
                    >
                        <i class="fa-solid fa-plus"></i>
                        <span>Tambah Meja / Ruang</span>
                    </button>

                    <div class="flex items-center gap-3 border-l border-slate-200 pl-4">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">
                            AD
                        </div>
                        <div class="hidden text-left sm:block">
                            <p id="adminEmailDisplay" class="text-xs font-bold text-slate-800">staff@Urban.space</p>
                            <p class="text-[10px] font-semibold text-red-600">Administrator</p>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 p-6">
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
                                    <p id="metricTotalUnits" class="text-lg font-extrabold text-slate-900">0 Unit</p>
                                </div>
                            </div>
                            <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">Aktif</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-3">
                            <div>
                                <span class="text-[11px] text-slate-400">Total Kapasitas Kursi</span>
                                <p id="metricTotalCapacity" class="text-sm font-extrabold text-slate-800">0 Kursi</p>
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
                                    <p id="metricAvailableUnits" class="text-lg font-extrabold text-slate-900">0 Unit</p>
                                </div>
                            </div>
                            <span id="metricAvailablePct" class="text-sm font-extrabold text-emerald-600">0%</span>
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
                                    <p id="metricOccupiedUnits" class="text-lg font-extrabold text-slate-900">0 Unit</p>
                                </div>
                            </div>
                            <span id="metricOccupiedPct" class="text-sm font-extrabold text-red-600">0%</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-3">
                            <span class="text-[11px] text-slate-400">Terkunci dari double booking</span>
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
                                    <p id="metricMaintenanceUnits" class="text-lg font-extrabold text-slate-900">0 Unit</p>
                                </div>
                            </div>
                            <span id="metricMaintenancePct" class="text-sm font-extrabold text-amber-600">0%</span>
                        </div>
                        <div class="mt-4 flex items-end justify-between border-t border-slate-100 pt-3">
                            <span class="text-[11px] text-slate-400">Sementara ditutup</span>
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
                                    Distribusi Kapasitas &amp; Ketersediaan per Kategori
                                </h2>
                                <p class="text-xs text-slate-400">
                                    Pantau jumlah unit dan total kursi berdasarkan tipe area belajar Urban Space
                                </p>
                            </div>
                            <span class="rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                Real-Time Sync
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
                            <p id="metricMaxRevenuePerHour" class="mt-2 text-2xl font-extrabold text-red-600">IDR 0 / jam</p>

                            <div class="my-5 flex items-center justify-center gap-3 py-2">
                                <div class="flex h-24 w-24 flex-col items-center justify-center rounded-full bg-slate-900 text-white shadow-md">
                                    <span id="bubbleAvailPct" class="text-lg font-extrabold">0%</span>
                                    <span class="text-[9px] uppercase tracking-wider text-slate-300">Tersedia</span>
                                </div>
                                <div class="flex flex-col gap-2">
                                    <div class="flex h-14 w-14 flex-col items-center justify-center rounded-full bg-red-600 text-white shadow">
                                        <span id="bubbleOccPct" class="text-xs font-extrabold">0%</span>
                                        <span class="text-[8px]">Terisi</span>
                                    </div>
                                    <div class="flex h-12 w-12 flex-col items-center justify-center rounded-full bg-amber-500 text-white shadow">
                                        <span id="bubbleMaintPct" class="text-[11px] font-extrabold">0%</span>
                                        <span class="text-[7px]">Maint</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-4">
                            <button
                                type="button"
                                onclick="setAllAvailable()"
                                class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 text-xs font-semibold text-slate-700 transition hover:border-red-600 hover:bg-red-50 hover:text-red-600"
                            >
                                <i class="fa-solid fa-check-double mr-1.5"></i> Set Semua Unit "Tersedia"
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Tabel Manajemen CRUD Meja & Ruangan -->
                <section id="crudSection" class="rounded-xl border border-slate-200 bg-white shadow-xs">
                    <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-6 lg:flex-row lg:items-center">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">
                                Daftar Inventaris Meja &amp; Ruangan (CRUD)
                            </h2>
                            <p class="text-xs text-slate-400">
                                Tambah unit baru, ubah kapasitas kursi, ganti status ketersediaan langsung, atau hapus ruangan.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <div class="flex items-center rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 focus-within:border-red-500 focus-within:bg-white">
                                <i class="fa-solid fa-magnifying-glass mr-2 text-xs text-slate-400"></i>
                                <input
                                    type="text"
                                    id="searchInput"
                                    placeholder="Cari kode / nama ruang..."
                                    class="w-40 bg-transparent text-xs text-slate-800 outline-none sm:w-48"
                                >
                            </div>

                            <select
                                id="filterCategory"
                                class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 outline-none focus:border-red-500 focus:bg-white"
                            >
                                <option value="all">Semua Kategori</option>
                                <option value="Individual Desk">Individual Desk</option>
                                <option value="Group Desk">Group Desk</option>
                                <option value="Silent Room">Silent Room</option>
                                <option value="Conference Room">Conference Room</option>
                            </select>

                            <select
                                id="filterStatus"
                                class="rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-700 outline-none focus:border-red-500 focus:bg-white"
                            >
                                <option value="all">Semua Status</option>
                                <option value="available">Tersedia (Live)</option>
                                <option value="occupied">Terisi (Occupied)</option>
                                <option value="maintenance">Maintenance (Disable)</option>
                            </select>

                            <button
                                type="button"
                                onclick="openAddModal()"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700"
                            >
                                <i class="fa-solid fa-plus"></i>
                                <span>Tambah Data</span>
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    <th class="py-3.5 pl-6 pr-3">ID / Kode</th>
                                    <th class="px-3 py-3.5">Nama Meja &amp; Ruangan</th>
                                    <th class="px-3 py-3.5">Lokasi &amp; Zona</th>
                                    <th class="px-3 py-3.5">Kelola Kapasitas</th>
                                    <th class="px-3 py-3.5">Status Ketersediaan</th>
                                    <th class="px-3 py-3.5">Harga / Jam</th>
                                    <th class="py-3.5 pl-3 pr-6 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="crudTableBody" class="divide-y divide-slate-100 text-xs"></tbody>
                        </table>
                    </div>

                    <div id="emptyTableState" class="hidden py-12 text-center">
                        <i class="fa-regular fa-folder-open mb-2 text-3xl text-slate-300"></i>
                        <p class="text-sm font-bold text-slate-700">Data Meja / Ruangan Tidak Ditemukan</p>
                        <p class="text-xs text-slate-400">Coba ubah filter pencarian atau tambahkan data ruangan baru.</p>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- Modal Tambah & Edit -->
    <div id="crudModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4 backdrop-blur-[1px]">
        <div class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4 text-white">
                <div>
                    <span id="modalSubtitle" class="text-[10px] font-bold uppercase tracking-widest text-red-400">FORM INVENTARIS</span>
                    <h3 id="modalTitle" class="text-base font-bold">Tambah Meja / Ruangan Baru</h3>
                </div>
                <button type="button" id="closeModalBtn" class="text-slate-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="spaceForm" class="space-y-4 p-6">
                @csrf
                <input type="hidden" id="editIndex" value="">

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="inputCode" class="mb-1 block text-xs font-semibold text-slate-600">Kode Meja / Ruangan *</label>
                        <input type="text" id="inputCode" required placeholder="Cth: M-01 atau CNF-02"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase outline-none focus:border-red-500">
                    </div>

                    <div>
                        <label for="inputCategory" class="mb-1 block text-xs font-semibold text-slate-600">Kategori Ruang *</label>
                        <select id="inputCategory" required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-red-500">
                            <option value="Individual Desk">Individual Desk</option>
                            <option value="Group Desk">Group Desk</option>
                            <option value="Silent Room">Silent Room</option>
                            <option value="Conference Room">Conference Room</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="inputName" class="mb-1 block text-xs font-semibold text-slate-600">Nama Meja / Ruangan *</label>
                    <input type="text" id="inputName" required placeholder="Cth: Meja Belajar Nomor 12 (Dekat Jendela)"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-red-500">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="inputFloor" class="mb-1 block text-xs font-semibold text-slate-600">Lokasi Lantai *</label>
                        <select id="inputFloor"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium outline-none focus:border-red-500">
                            <option value="Lantai 1 - Non-Smoking">Lantai 1 - Non-Smoking</option>
                            <option value="Lantai 2 - Non-Smoking">Lantai 2 - Non-Smoking</option>
                            <option value="Lantai 2 - Smoking Indoor">Lantai 2 - Smoking Indoor</option>
                        </select>
                    </div>

                    <div>
                        <label for="inputCapacity" class="mb-1 block text-xs font-semibold text-slate-600">Kapasitas (Orang) *</label>
                        <input type="number" id="inputCapacity" min="1" max="50" required value="1"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-red-500">
                    </div>

                    <div>
                        <label for="inputPrice" class="mb-1 block text-xs font-semibold text-slate-600">Tarif / Jam (IDR) *</label>
                        <input type="number" id="inputPrice" min="0" step="1000" required value="15000"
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
                    <button type="submit"
                        class="rounded-lg bg-red-600 px-5 py-2.5 text-xs font-semibold text-white shadow-md shadow-red-600/20 hover:bg-red-700">
                        <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus -->
    <div id="deleteModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4 backdrop-blur-[1px]">
        <div class="w-full max-w-sm overflow-hidden rounded-2xl bg-white p-6 text-center shadow-2xl">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-red-100 text-red-600">
                <i class="fa-solid fa-trash-can text-lg"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900">Hapus Data Ruangan?</h3>
            <p class="mt-1 text-xs text-slate-500">
                Apakah kamu yakin ingin menghapus <strong id="deleteTargetName" class="text-slate-800"></strong> dari daftar inventaris?
            </p>
            <div class="mt-6 flex gap-3">
                <button type="button" id="cancelDeleteBtn"
                    class="flex-1 rounded-lg border border-slate-300 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </button>
                <button type="button" id="confirmDeleteBtn"
                    class="flex-1 rounded-lg bg-red-600 py-2.5 text-xs font-semibold text-white shadow-md hover:bg-red-700">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notifikasi -->
    <div id="toast"
        class="fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2 rounded-lg bg-slate-900 px-5 py-3 text-center text-xs font-medium text-white shadow-xl">
        Notifikasi
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/admin-dashboard.js') }}"></script>
@endpush
