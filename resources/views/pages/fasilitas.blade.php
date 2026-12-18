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
        <section class="mb-6">
            <div>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-900 md:text-3xl">
                    Pilih Meja dari <span class="text-red-600">Denah Ruangan</span>
                </h1>
                <p class="mt-1 text-xs text-slate-500">
                    Atur tanggal dan waktu kedatanganmu (08.00 - 17.00 WIB), lalu klik langsung nomor meja atau Meeting Room pada denah di bawah ini.
                </p>
            </div>
        </section>

        @include('partials.floorplan', ['mode' => 'customer'])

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

    <!-- Modal Form Pemesanan Meja / Meeting Room -->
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
                        <span class="text-slate-500">Unit &amp; Area:</span>
                        <span id="summaryDeskInfo" class="font-bold text-slate-800">-</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Tanggal &amp; Jam:</span>
                        <span id="summaryDateTime" class="font-semibold text-slate-800">-</span>
                    </div>
                    <div class="mt-1.5 flex justify-between border-t border-slate-200 pt-1.5">
                        <span id="summaryRateLabel" class="text-slate-500">Total Biaya (IDR 15.000/jam):</span>
                        <span id="summaryCost" class="text-sm font-extrabold text-red-600">IDR 30.000</span>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="customerName" class="mb-1.5 block text-xs font-semibold text-slate-600">Nama Mahasiswa / Pemesan</label>
                    <input
                        type="text"
                        id="customerName"
                        value="{{ auth()->user()->name ?? '' }}"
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
