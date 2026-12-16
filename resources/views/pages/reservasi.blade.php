@extends('layouts.app')

@section('title', 'Reservasi & Pembayaran - Urban Space')
@section('body_class', "min-h-screen bg-slate-50 font-['Poppins'] text-slate-800")

@section('content')
    @include('partials.navbar', ['sticky' => true])

    <main class="mx-auto w-[90%] max-w-6xl py-10">
        <div class="mb-8">
            <p class="text-xs font-bold uppercase tracking-[2px] text-red-600">Booking Workspace</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight md:text-4xl">Reservasi &amp; Pembayaran</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-500">
                Lengkapi data pemesan dan pembayaran untuk meja yang sudah kamu pilih dari denah fasilitas.
            </p>
        </div>

        <div class="grid items-start gap-7 lg:grid-cols-[1.5fr_0.8fr]">

            <!-- FORM RESERVASI -->
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
                <div class="mb-6 flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-50 text-red-600">
                        <i class="fa-regular fa-calendar-check text-lg"></i>
                    </div>
                    <div>
                        <h2 class="font-bold">Detail Reservasi</h2>
                        <p class="text-xs text-slate-400">Lengkapi informasi pemesanan kamu</p>
                    </div>
                </div>

                <div id="selectedDeskNotice" class="mb-5 hidden rounded-xl border border-red-100 bg-red-50 p-4 text-sm text-red-800">
                    <div class="font-bold"><i class="fa-solid fa-chair mr-2"></i>Meja yang dipilih</div>
                    <p id="selectedDeskSummary" class="mt-1"></p>
                </div>

                <form id="bookingForm" class="space-y-5">
                    @csrf
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="customerName" class="mb-2 block text-xs font-semibold text-slate-600">Nama pemesan</label>
                            <input id="customerName" type="text" required placeholder="Masukkan nama lengkap"
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                        </div>
                        <div>
                            <label for="customerPhone" class="mb-2 block text-xs font-semibold text-slate-600">Nomor WhatsApp</label>
                            <input id="customerPhone" type="tel" required placeholder="Contoh: 081234567890"
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                        </div>
                    </div>

                    <div>
                        <label for="spaceType" class="mb-2 block text-xs font-semibold text-slate-600">Pilih tipe tempat</label>
                        <select id="spaceType" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                            @foreach ($spaceTypes as $type)
                                <option value="{{ $type['value'] }}" data-price="{{ $type['price'] }}">
                                    {{ $type['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-2 text-[11px] text-slate-400">Harga mengikuti informasi tipe tempat pada halaman Beranda.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-3">
                        <div>
                            <label for="bookingDate" class="mb-2 block text-xs font-semibold text-slate-600">Tanggal</label>
                            <input id="bookingDate" type="date" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                        </div>
                        <div>
                            <label for="startTime" class="mb-2 block text-xs font-semibold text-slate-600">Jam mulai</label>
                            <input id="startTime" type="time" min="08:00" max="22:00" value="09:00" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                        </div>
                        <div>
                            <label for="duration" class="mb-2 block text-xs font-semibold text-slate-600">Durasi</label>
                            <select id="duration" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                                @foreach ([1, 2, 3, 4, 5, 6, 8] as $dur)
                                    <option value="{{ $dur }}">{{ $dur }} jam</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-5">
                        <h3 class="mb-3 text-sm font-bold">Metode Pembayaran</h3>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label class="payment-option flex cursor-pointer items-center gap-3 rounded-xl border-2 border-red-500 bg-red-50 p-4 transition">
                                <input type="radio" name="paymentMethod" value="cash" checked class="accent-red-600">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white text-red-600">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                </span>
                                <span>
                                    <span class="block text-sm font-semibold">Cash</span>
                                    <span class="block text-[11px] text-slate-500">Bayar langsung di lokasi</span>
                                </span>
                            </label>

                            <label class="payment-option flex cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 p-4 transition hover:border-red-300">
                                <input type="radio" name="paymentMethod" value="noncash" class="accent-red-600">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 text-red-600">
                                    <i class="fa-solid fa-wallet"></i>
                                </span>
                                <span>
                                    <span class="block text-sm font-semibold">Non-cash</span>
                                    <span class="block text-[11px] text-slate-500">QRIS / transfer / e-wallet</span>
                                </span>
                            </label>
                        </div>

                        <div id="noncashOptions" class="mt-4 hidden">
                            <label for="paymentProvider" class="mb-2 block text-xs font-semibold text-slate-600">Pilih pembayaran non-cash</label>
                            <select id="paymentProvider"
                                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                                <option value="QRIS">QRIS</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="E-wallet">E-wallet (GoPay / OVO / ShopeePay)</option>
                            </select>
                            <p class="mt-2 text-[11px] text-slate-400">Ini simulasi pilihan metode pembayaran. Belum terhubung ke payment gateway.</p>
                        </div>
                    </div>

                    <div class="rounded-lg bg-amber-50 p-4 text-xs leading-relaxed text-amber-800">
                        <i class="fa-solid fa-circle-info mr-1"></i>
                        Reservasi dirender melalui Laravel Blade dan siap disambungkan ke tabel database Eloquent Laravel.
                    </div>

                    <button type="submit"
                        class="w-full rounded-lg bg-red-600 px-5 py-3.5 text-sm font-bold text-white shadow-lg shadow-red-600/20 transition hover:bg-red-700 active:scale-[0.99]">
                        Buat Reservasi <i class="fa-solid fa-arrow-right ml-2"></i>
                    </button>
                </form>
            </section>

            <!-- RINGKASAN BIAYA -->
            <aside class="space-y-5">
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="mb-5 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <div>
                            <h2 class="font-bold">Ringkasan Biaya</h2>
                            <p class="text-xs text-slate-400">Estimasi pembayaran</p>
                        </div>
                    </div>

                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Tipe tempat</span>
                            <span id="summarySpace" class="text-right font-semibold">Individual Desk</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Harga per jam</span>
                            <span id="summaryPrice" class="font-semibold">Rp15.000</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-slate-500">Durasi</span>
                            <span id="summaryDuration" class="font-semibold">1 jam</span>
                        </div>
                        <div class="border-t border-dashed border-slate-200 pt-4">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold">Total biaya</span>
                                <span id="totalPrice" class="text-xl font-extrabold text-red-600">Rp15.000</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl bg-slate-900 p-6 text-white">
                    <h3 class="font-bold">Informasi Reservasi</h3>
                    <ul class="mt-4 space-y-3 text-xs leading-relaxed text-slate-300">
                        <li class="flex gap-3"><i class="fa-regular fa-clock mt-0.5 text-red-400"></i><span>Jam operasional 08.00–23.00 WIB.</span></li>
                        <li class="flex gap-3"><i class="fa-solid fa-calendar-check mt-0.5 text-red-400"></i><span>Pastikan tanggal dan jam reservasi sudah sesuai.</span></li>
                        <li class="flex gap-3"><i class="fa-solid fa-wallet mt-0.5 text-red-400"></i><span>Pembayaran cash dilakukan langsung di lokasi.</span></li>
                    </ul>
                </section>
            </aside>
        </div>

        <!-- HASIL RESERVASI -->
        <section id="bookingResult" class="mt-8 hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8" aria-live="polite">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-red-600">Reservasi dibuat</p>
                    <h2 class="mt-1 text-2xl font-extrabold">Ringkasan Transaksi</h2>
                    <p class="mt-1 text-sm text-slate-500">Simpan nomor reservasi ini untuk referensi.</p>
                </div>
                <span id="transactionStatus" class="inline-flex w-fit items-center rounded-full bg-amber-100 px-4 py-2 text-xs font-bold text-amber-800">
                    Menunggu pembayaran
                </span>
            </div>

            <div class="mt-6 grid gap-4 border-y border-slate-100 py-5 sm:grid-cols-2">
                <div><p class="text-xs text-slate-400">Nomor reservasi</p><p id="resultBookingId" class="mt-1 font-bold"></p></div>
                <div><p class="text-xs text-slate-400">Nama pemesan</p><p id="resultName" class="mt-1 font-semibold"></p></div>
                <div><p class="text-xs text-slate-400">Tempat dan jadwal</p><p id="resultSchedule" class="mt-1 font-semibold"></p></div>
                <div><p class="text-xs text-slate-400">Metode pembayaran</p><p id="resultPayment" class="mt-1 font-semibold"></p></div>
            </div>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs text-slate-400">Total transaksi</p>
                    <p id="resultTotal" class="text-2xl font-extrabold text-red-600"></p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <button id="simulatePaymentButton" type="button" class="hidden rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700">
                        Simulasikan pembayaran berhasil
                    </button>
                    <a href="{{ route('konfirmasi') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">
                        Lihat Invoice &amp; Riwayat <i class="fa-solid fa-arrow-right ml-2 text-xs"></i>
                    </a>
                </div>
            </div>
            <p id="resultNote" class="mt-4 text-xs leading-relaxed text-slate-500"></p>
        </section>
    </main>

    @include('partials.footer', ['marginTop' => 'mt-12'])
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/reservasi.js') }}"></script>
@endpush
