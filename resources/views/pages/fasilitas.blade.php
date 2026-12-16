@extends('layouts.app')

@section('title', 'Denah & Ketersediaan Meja - Urban Space')
@section('body_class', "bg-slate-50 font-['Poppins'] text-slate-800")

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/Fasilitas.css') }}">
@endpush

@section('content')
    @include('partials.navbar', ['sticky' => true])

    <main class="mx-auto w-[90%] max-w-6xl py-8">

        <!-- Judul & Deskripsi Halaman -->
        <section class="mb-6 flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-900 md:text-3xl">
                    Pilih Meja dari <span class="text-red-600">Denah Ruangan</span>
                </h1>
                <p class="mt-1 text-xs text-slate-500">
                    Atur tanggal dan waktu kedatanganmu, lalu klik langsung nomor meja pada denah di bawah ini.
                </p>
            </div>

            <!-- Tombol Switch Lantai Cepat di Atas -->
            <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
                <button
                    type="button"
                    id="topBtnFloor1"
                    onclick="switchFloor(1)"
                    class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition"
                >
                    <i class="fa-solid fa-layer-group mr-1.5"></i> Lantai 1 (Meja 1 - 52)
                </button>
                <button
                    type="button"
                    id="topBtnFloor2"
                    onclick="switchFloor(2)"
                    class="rounded-lg px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900"
                >
                    <i class="fa-solid fa-smoking mr-1.5"></i> Lantai 2 (Meja 53 - 98)
                </button>
            </div>
        </section>

        <!-- Panel Filter Tanggal & Waktu -->
        <section class="mb-8 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">

                <div>
                    <label for="filterDate" class="mb-1.5 block text-xs font-semibold text-slate-600">Tanggal Reservasi</label>
                    <input
                        type="date"
                        id="filterDate"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-red-500 focus:bg-white"
                    >
                </div>

                <div>
                    <label for="filterTime" class="mb-1.5 block text-xs font-semibold text-slate-600">Jam Mulai</label>
                    <select
                        id="filterTime"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-red-500 focus:bg-white"
                    >
                        @for ($hour = 8; $hour <= 22; $hour++)
                            <option value="{{ $hour }}" @selected($hour === 13)>
                                {{ str_pad($hour, 2, '0', STR_PAD_LEFT) }}:00 WIB
                            </option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label for="filterDuration" class="mb-1.5 block text-xs font-semibold text-slate-600">Durasi Sewa</label>
                    <select
                        id="filterDuration"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-red-500 focus:bg-white"
                    >
                        @for ($dur = 1; $dur <= 5; $dur++)
                            <option value="{{ $dur }}" @selected($dur === 2)>{{ $dur }} Jam</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label for="searchDeskNumber" class="mb-1.5 block text-xs font-semibold text-slate-600">Cari Nomor Meja (1 - 98)</label>
                    <div class="flex items-center rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 focus-within:border-red-500 focus-within:bg-white">
                        <i class="fa-solid fa-hashtag mr-2 text-xs text-slate-400"></i>
                        <input
                            type="number"
                            id="searchDeskNumber"
                            min="1"
                            max="98"
                            placeholder="Ketik nomor meja..."
                            class="w-full bg-transparent text-sm text-slate-800 outline-none"
                        >
                    </div>
                </div>

                <div class="flex items-end">
                    <button
                        type="button"
                        id="btnFindDesk"
                        class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700"
                    >
                        <i class="fa-solid fa-magnifying-glass mr-1.5"></i> Cek Meja
                    </button>
                </div>
            </div>

            <!-- Ringkasan Statistik Ketersediaan Lantai Aktif -->
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3.5 text-xs">
                <div class="flex flex-wrap items-center gap-5">
                    <span class="font-semibold text-slate-700" id="activeFloorLabel">Menampilkan: Denah Lantai 1</span>
                    <span class="flex items-center gap-1.5 text-slate-600">
                        <span class="inline-block h-3 w-3 rounded-sm" style="background-color:#058761;"></span>
                        Tersedia: <strong id="statAvailable">0</strong>
                    </span>
                    <span class="flex items-center gap-1.5 text-slate-600">
                        <span class="inline-block h-3 w-3 rounded-sm bg-amber-600"></span>
                        Menunggu Konfirmasi: <strong id="statUnconfirmed">0</strong>
                    </span>
                    <span class="flex items-center gap-1.5 text-slate-600">
                        <span class="inline-block h-3 w-3 rounded-sm" style="background-color:#8b0000;"></span>
                        Terkonfirmasi (Terkunci): <strong id="statConfirmed">0</strong>
                    </span>
                </div>

                <div class="rounded bg-red-50 px-2.5 py-1 font-semibold text-red-600" id="scheduleSummaryBadge">
                    Jadwal Aktif
                </div>
            </div>
        </section>

        <!-- Area Kanvas Denah Meja -->
        <section class="floorplan-scroll">
            <div class="map-wrapper">
                <div id="mapContainer" class="relative w-[820px]">

                    <div id="upperRoomBox" class="relative h-[690px] w-full border border-slate-300 bg-white">
                        <div
                            id="floor2SmokingBg"
                            class="pointer-events-none absolute inset-y-0 left-0 hidden w-1/2 border-r-2 border-dashed border-orange-700/70"
                            style="background-color: #fff2f0;"
                        ></div>

                        <div id="floor2ZoneBadges" class="pointer-events-none absolute left-0 right-0 top-5 z-10 hidden justify-around px-16">
                            <span class="rounded-md px-4 py-1.5 text-xs font-semibold tracking-wide" style="background-color: #fadbd5; color: #b7412c;">
                                SMOKING INDOOR
                            </span>
                            <span class="rounded-md px-4 py-1.5 text-xs font-semibold tracking-wide" style="background-color: #eef1ff; color: #3949ab;">
                                NON-SMOKING INDOOR
                            </span>
                        </div>

                        <div class="relative z-10 flex h-full justify-between px-6 pb-6 pt-6">
                            <div id="leftWallCol" class="flex flex-col justify-between py-1"></div>
                            <div id="midLeftCol" class="flex flex-col justify-around py-6"></div>
                            <div id="midRightCol" class="flex flex-col justify-around py-6"></div>
                            <div id="rightWallCol" class="flex flex-col justify-between py-1"></div>
                        </div>

                        <div class="absolute -bottom-3 left-1/2 z-20 -translate-x-1/2 border border-slate-200 bg-white px-14 py-0.5 text-xs font-bold text-slate-800 shadow-xs">
                            Pintu
                        </div>
                    </div>

                    <div class="flex">
                        <div
                            id="lowerLeftWing"
                            class="relative flex h-[280px] w-[245px] items-center justify-center border-b border-l border-r border-slate-300 bg-white"
                        >
                            <div id="lowerWingDesks"></div>
                        </div>

                        <div class="flex flex-1 items-end justify-end gap-6 pb-2 pl-8 pt-6">
                            <div class="flex flex-col items-center justify-center rounded-xl border border-slate-100 bg-white p-4 shadow-sm">
                                <span class="text-xs font-extrabold text-teal-800">B</span>
                                <div class="my-1 flex items-center gap-2">
                                    <span class="text-xs font-extrabold text-teal-800">S</span>
                                    <div class="relative flex h-12 w-12 items-center justify-center rounded-full border-2 border-orange-600/80 text-orange-600">
                                        <i class="fa-regular fa-compass text-3xl"></i>
                                    </div>
                                    <span class="text-xs font-extrabold text-teal-800">U</span>
                                </div>
                                <span class="text-xs font-extrabold text-teal-800">T</span>
                            </div>

                            <div class="w-56 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                                <p id="switchFloorTitle" class="text-center text-xs font-medium text-slate-500">
                                    Lihat Denah Lantai 2
                                </p>

                                <button
                                    type="button"
                                    id="btnSwitchFloorCard"
                                    onclick="toggleFloor()"
                                    class="mt-2.5 flex w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-slate-50 py-2.5 text-xs font-bold text-slate-800 transition hover:border-red-600 hover:bg-red-50 hover:text-red-600"
                                >
                                    <i class="fa-regular fa-map"></i>
                                    <span id="switchFloorBtnText">Denah Lantai 2</span>
                                </button>

                                <hr class="my-4 border-slate-100">

                                <p class="mb-3 text-center text-xs font-medium text-slate-500">Petunjuk</p>

                                <div class="space-y-2.5 text-xs font-semibold text-slate-800">
                                    <div class="flex items-center gap-3">
                                        <span class="h-6 w-7 rounded" style="background-color: #058761;"></span>
                                        <span>Tersedia</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="h-6 w-7 rounded bg-amber-600"></span>
                                        <span>Belum Konfirmasi</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <span class="h-6 w-7 rounded" style="background-color: #8b0000;"></span>
                                        <span>Tidak Tersedia</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>

    </main>

    <!-- Modal Peringatan Pencegahan Double Booking -->
    <div id="doubleBookingModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4 backdrop-blur-[1px]">
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-amber-600 px-6 py-4 text-white">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <h3 class="text-sm font-bold uppercase tracking-wider">Pencegahan Double Booking</h3>
                </div>
                <button type="button" id="closeWarnModal" class="text-white/80 hover:text-white">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-6">
                <p class="text-xs leading-relaxed text-slate-600">
                    <strong id="warnDeskTitle" class="text-slate-900">Meja #</strong> sedang dipesan sementara pada jam ini, namun statusnya <strong>Belum Terkonfirmasi</strong>:
                </p>

                <div class="my-4 space-y-1 rounded-lg border border-amber-200 bg-amber-50 p-3.5 text-xs text-amber-900">
                    <div><strong>Pemesan Sementara:</strong> <span id="warnHolder">-</span></div>
                    <div><strong>Jam Bentrok:</strong> <span id="warnTime">-</span></div>
                    <div><strong>Status:</strong> Hold (Belum Konfirmasi Pembayaran)</div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        id="btnCancelWarn"
                        class="rounded-lg border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                    >
                        Pilih Meja Lain
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Form Pemesanan Meja -->
    <div id="bookingModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4 backdrop-blur-[1px]">
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between bg-slate-900 px-6 py-4 text-white">
                <div>
                    <span id="modalZoneBadge" class="text-[10px] font-bold uppercase tracking-widest text-red-400">LANTAI 1</span>
                    <h3 id="modalDeskHeading" class="text-lg font-bold">Reservasi Meja #1</h3>
                </div>
                <button type="button" id="closeBookModal" class="text-slate-400 hover:text-white">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="bookingForm" class="p-6">
                <div class="mb-4 space-y-1.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Nomor Meja &amp; Area:</span>
                        <span id="summaryDeskInfo" class="font-bold text-slate-800">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Tanggal &amp; Jam:</span>
                        <span id="summaryDateTime" class="font-semibold text-slate-800">-</span>
                    </div>
                    <div class="mt-1.5 flex justify-between border-t border-slate-200 pt-1.5">
                        <span class="text-slate-500">Total Biaya (IDR 15.000/jam):</span>
                        <span id="summaryCost" class="text-sm font-extrabold text-red-600">IDR 30.000</span>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="customerName" class="mb-1.5 block text-xs font-semibold text-slate-600">Nama Mahasiswa / Pemesan</label>
                    <input
                        type="text"
                        id="customerName"
                        required
                        placeholder="Masukkan nama lengkapmu..."
                        class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-red-500"
                    >
                </div>

                <div class="flex gap-3">
                    <button
                        type="button"
                        id="btnCancelBook"
                        class="flex-1 rounded-lg border border-slate-300 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="flex-1 rounded-lg bg-red-600 py-2.5 text-xs font-semibold text-white shadow-md hover:bg-red-700"
                    >
                        Lanjut ke Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notifikasi -->
    <div
        id="toast"
        class="fixed bottom-6 left-1/2 z-50 hidden -translate-x-1/2 rounded-lg bg-slate-900 px-5 py-3 text-center text-xs font-medium text-white shadow-xl"
    >
        Notifikasi
    </div>

    @include('partials.footer', ['marginTop' => 'mt-16'])
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/fasilitas.js') }}"></script>
@endpush
