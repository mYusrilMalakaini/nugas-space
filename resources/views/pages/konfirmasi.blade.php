@extends('layouts.app')

@section('title', 'Konfirmasi Reservasi, Invoice & Riwayat Pemesanan - Urban Space')
@section('body_class', "bg-slate-50 font-['Poppins'] text-slate-800")

@section('content')
    @include('partials.navbar', ['sticky' => true])

    <!-- FLOATING TOAST NOTIFICATION -->
    <div id="toast-popup" class="no-print fixed bottom-5 right-5 z-50 flex w-full max-w-sm translate-y-24 transform items-start gap-3 rounded-xl border border-slate-700 bg-slate-900 p-4 text-white opacity-0 shadow-xl transition-all duration-300 pointer-events-none">
        <div id="toast-icon" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 font-bold text-emerald-400">✓</div>
        <div class="flex-1 text-xs">
            <div class="text-sm font-bold text-white" id="toast-title">Konfirmasi Berhasil</div>
            <p class="mt-0.5 leading-relaxed text-slate-300" id="toast-message">Reservasi meja Anda telah terkonfirmasi.</p>
        </div>
        <button id="btn-close-toast" type="button" aria-label="Tutup notifikasi" title="Tutup notifikasi" class="px-1 text-xs font-bold text-slate-400 hover:text-white">✕</button>
    </div>

    <main class="mx-auto w-[90%] max-w-6xl space-y-6 py-8">

        <!-- JUDUL & SWITCH TAB HALAMAN -->
        <section class="no-print mb-6 flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <h1 class="mt-2 text-2xl font-extrabold text-slate-900 md:text-3xl">
                    Konfirmasi &amp; <span class="text-red-600">Invoice Reservasi</span>
                </h1>
                <p class="mt-1 text-xs text-slate-500">
                    Bukti reservasi, invoice, riwayat booking, dan notifikasi email akan tampil setelah kamu melakukan pemesanan.
                </p>
            </div>

            <div class="inline-flex flex-wrap rounded-xl border border-slate-200 bg-white p-1 shadow-sm">
                <button id="nav-tab-invoice" class="flex items-center gap-1.5 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Konfirmasi &amp; Invoice</span>
                </button>
                <button id="nav-tab-history" class="flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Riwayat Booking</span>
                </button>
                <button id="nav-tab-notif" class="relative flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900">
                    <i class="fa-regular fa-bell"></i>
                    <span>Notifikasi</span>
                    <span id="notif-badge-count" class="ml-0.5 hidden rounded-full bg-red-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">0</span>
                </button>
            </div>
        </section>

        <!-- SECTION INVOICE -->
        <section id="section-invoice" class="space-y-6">
            <div id="confirmation-banner" class="no-print flex flex-col justify-between gap-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm sm:flex-row sm:items-center sm:p-5">
                <div class="flex items-start gap-3.5">
                    <div id="banner-icon-box" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-lg font-bold text-white shadow-sm">
                        ✓
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="banner-heading" class="text-base font-extrabold text-slate-900 sm:text-lg">Reservasi Terkonfirmasi!</h2>
                            <span id="banner-pill" class="rounded-full bg-emerald-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">LUNAS / PAID</span>
                        </div>
                        <p id="banner-subtext" class="mt-1 text-xs text-slate-600">
                            Detail reservasi dan bukti pembayaran akan ditampilkan di sini setelah transaksi berhasil.
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button id="btn-pay-pending" type="button" class="hidden items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-emerald-600/20 transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60">
                        <i class="fa-solid fa-credit-card"></i>
                        <span>Bayar / Cek Status Pembayaran</span>
                    </button>
                    <button id="btn-print-page" class="flex items-center gap-1.5 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700">
                        <i class="fa-solid fa-print"></i>
                        <span>Cetak / PDF</span>
                    </button>
                </div>
            </div>

            <div class="print-area overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-4 bg-slate-900 p-6 text-white sm:flex-row sm:items-center sm:p-8">
                    <div>
                        <div class="flex items-center gap-3">
                            <div class="inline-flex items-center rounded-lg bg-white px-3 py-2">
                                <img
                                    src="{{ asset('assets/images/logo-urbanspace.png') }}"
                                    alt="Urban Space"
                                    class="h-6 w-auto object-contain"
                                >
                            </div>
                            <span class="rounded-md bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200">Official Receipt</span>
                        </div>
                        <p class="mt-2 text-xs text-slate-300">Jl. Marina Emas No. 73 (Bumi Marina Emas Utara Blok F-19), Keputih, Sukolilo, Surabaya</p>
                        <p class="text-xs text-slate-400">Urban Space</p>
                    </div>
                    <div class="sm:text-right">
                        <div class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Nomor Invoice</div>
                        <div class="mt-1 flex items-center gap-2 sm:justify-end">
                            <span id="inv-code" class="font-mono text-base font-bold text-white sm:text-lg">Akan dibuat setelah reservasi tersimpan</span>
                            <button id="btn-copy-inv" class="no-print rounded-md bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-slate-200 transition hover:bg-white/20">Salin</button>
                        </div>
                        <div id="inv-date-issued" class="mt-1 text-xs text-slate-400">Diterbitkan: —</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 border-b border-slate-200 bg-slate-50 p-6 text-xs sm:p-8 md:grid-cols-3">
                    <div>
                        <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-slate-400">Data Pemesan</span>
                        <div id="inv-cust-name" class="text-sm font-bold text-slate-900">—</div>
                        <div id="inv-cust-org" class="mt-0.5 text-slate-600">—</div>
                        <div id="inv-cust-contact" class="mt-0.5 text-slate-500">Nomor telepon dan email akan ditampilkan setelah reservasi</div>
                    </div>

                    <div>
                        <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-slate-400">Detail Tempat &amp; Sesi</span>
                        <div id="inv-space-name" class="text-sm font-bold text-red-600">—</div>
                        <div id="inv-zone" class="mt-0.5 text-slate-600">—</div>
                        <div id="inv-schedule" class="mt-0.5 font-semibold text-slate-900">—</div>
                    </div>

                    <div class="flex items-center gap-4 md:justify-end">
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <div id="inv-qr-placeholder" class="flex h-16 w-16 shrink-0 items-center justify-center rounded-md border border-dashed border-slate-300 bg-slate-50 text-center text-[9px] font-semibold text-slate-400">QR<br>Belum tersedia</div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">QR Check-In</div>
                                <div id="inv-checkin-code" class="font-mono text-sm font-extrabold text-slate-900">—</div>
                                <div id="inv-payment-method" class="mt-0.5 text-[11px] font-semibold text-emerald-600">—</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-6 p-6 sm:p-8">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                    <th class="py-3.5 pl-4 pr-3">Deskripsi Layanan</th>
                                    <th class="px-3 py-3.5 text-center">Tarif / Jam</th>
                                    <th class="px-3 py-3.5 text-center">Durasi</th>
                                    <th class="py-3.5 pl-3 pr-4 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr class="transition hover:bg-slate-50">
                                    <td class="p-4">
                                        <div id="inv-item-title" class="text-sm font-bold text-slate-900">Detail layanan akan tampil setelah reservasi</div>
                                        <div id="inv-item-facilities" class="mt-0.5 text-[11px] text-slate-500">Fasilitas: WiFi up to 200 Mbps, Colokan Personal, AC Dingin</div>
                                    </td>
                                    <td id="inv-item-rate" class="p-4 text-center font-semibold text-slate-700">—</td>
                                    <td id="inv-item-duration" class="p-4 text-center font-semibold text-slate-700">—</td>
                                    <td id="inv-item-subtotal" class="p-4 text-right font-extrabold text-slate-900">—</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-6 border-t border-slate-100 pt-4 md:grid-cols-2">
                        <div class="space-y-1.5 rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-slate-700">
                            <div class="font-bold text-red-600">Ketentuan Check-In &amp; Close Bill:</div>
                            <ul class="list-inside list-disc space-y-1 text-[11px] text-slate-600">
                                <li>Tunjukkan QR Check-In atau Nomor Invoice ke staf resepsionis saat tiba.</li>
                                <li>Lakukan check-out 5 menit sebelum sesi berakhir agar tidak terkena charge jam berikutnya.</li>
                                <li>Diperbolehkan membawa makanan/minuman dari luar (tidak beraroma menyengat).</li>
                                <li>Pembatalan pesanan tidak memiliki kebijakan pengembalian dana (non-refundable).</li>
                            </ul>
                        </div>

                        <div class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-5 text-xs">
                            <div class="flex justify-between text-slate-500">
                                <span>Subtotal Layanan</span>
                                <span id="inv-sum-sub" class="font-bold text-slate-800">—</span>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <span>Potongan Voucher / Poin</span>
                                <span id="inv-sum-disc" class="font-bold text-slate-800">IDR 0</span>
                            </div>
                            <div class="flex justify-between font-semibold text-emerald-600">
                                <span>Cashback Poin (10%)</span>
                                <span id="inv-sum-points">—</span>
                            </div>
                            <div class="flex items-baseline justify-between border-t border-slate-200 pt-3">
                                <span class="text-sm font-extrabold text-slate-900">TOTAL PEMBAYARAN</span>
                                <span id="inv-sum-total" class="text-2xl font-extrabold text-red-600">—</span>
                            </div>
                            <div class="no-print flex flex-wrap gap-2 pt-3">
                                <button id="btn-email-share" type="button" class="flex-1 rounded-lg bg-red-600 px-3 py-2.5 font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50" disabled>
                                    <i class="fa-regular fa-envelope mr-1"></i> Kirim E-Ticket ke Email
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- SECTION RIWAYAT BOOKING -->
        <section id="section-history" class="hidden space-y-6">
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-xs font-medium text-slate-400">Total Booking</div>
                    <div id="stat-total-bookings" class="mt-1 text-xl font-extrabold text-slate-900">0 Sesi</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-xs font-medium text-slate-400">Total Jam Nugas</div>
                    <div id="stat-total-hours" class="mt-1 text-xl font-extrabold text-slate-900">0 Jam</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-xs font-medium text-slate-400">Saldo Poin Aktif</div>
                    <div id="stat-total-points" class="mt-1 text-xl font-extrabold text-emerald-600">0 Poin</div>
                    <div class="mt-1 text-[11px] text-slate-400">1 Poin = Rp50 &bull; Cashback 10%</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-xs font-medium text-slate-400">Lokasi Cabang</div>
                    <div class="mt-1 text-base font-extrabold text-red-600">Urban Space</div>
                    <div class="mt-1 text-[11px] text-slate-400">Keputih, Surabaya</div>
                </div>
            </div>

            <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
                <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold" id="history-filter-group">
                    <button class="filter-btn rounded-lg bg-slate-900 px-3.5 py-2 text-white transition" data-filter="all">Semua</button>
                    <button class="filter-btn rounded-lg bg-slate-100 px-3.5 py-2 text-slate-600 transition hover:bg-slate-200" data-filter="active">Aktif</button>
                    <button class="filter-btn rounded-lg bg-slate-100 px-3.5 py-2 text-slate-600 transition hover:bg-slate-200" data-filter="pending">Menunggu Bayar</button>
                    <button class="filter-btn rounded-lg bg-slate-100 px-3.5 py-2 text-slate-600 transition hover:bg-slate-200" data-filter="completed">Selesai</button>
                    <button class="filter-btn rounded-lg bg-slate-100 px-3.5 py-2 text-slate-600 transition hover:bg-slate-200" data-filter="cancelled">Dibatalkan</button>
                </div>

                <div class="flex w-full items-center rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 focus-within:border-red-500 focus-within:bg-white sm:w-64">
                    <i class="fa-solid fa-magnifying-glass mr-2 text-xs text-slate-400"></i>
                    <input type="text" id="history-search" placeholder="Cari no. invoice atau meja..." class="w-full bg-transparent text-sm text-slate-800 outline-none">
                </div>
            </div>

            <div id="history-list-container" class="space-y-3"></div>
        </section>

        <!-- SECTION NOTIFIKASI -->
        <section id="section-notif" class="hidden space-y-6">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-100 p-6 sm:flex-row sm:items-center">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Notifikasi <span class="text-red-600">Konfirmasi Pemesanan</span></h2>
                        <p class="mt-0.5 text-xs text-slate-500">Riwayat pemberitahuan reservasi dan pembayaran yang dikirim melalui email.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="btn-mark-all-read" class="rounded-lg border border-slate-300 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                            Tandai Semua Dibaca
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 divide-y divide-slate-100 lg:grid-cols-3 lg:divide-x lg:divide-y-0">
                    <div class="divide-y divide-slate-100 lg:col-span-2" id="notif-feed-list"></div>

                    <div class="space-y-4 bg-slate-50 p-6">
                        <div class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Pratinjau Pesan Otomatis</div>

                        <div class="space-y-2 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-red-600">Konfirmasi Email (E-Ticket)</span>
                                <span class="text-[10px] text-slate-400">Email notifikasi Urban Space</span>
                            </div>
                            <div class="space-y-1 text-[11px] text-slate-600">
                                <div class="font-bold text-slate-900">Subjek: Konfirmasi Reservasi Urban Space</div>
                                <p>Email akan berisi nomor invoice, detail tempat, jadwal, dan status pembayaran berdasarkan data reservasi yang tersimpan.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>

    @include('partials.footer', ['marginTop' => 'mt-16'])
@endsection

@push('scripts')
    <script>
        window.bookingPageData = {
            booking: @json($booking),
            bookings: @json($bookings),
            notifications: @json($notifications),
            userPoints: @json($userPoints ?? (int) (auth()->user()?->points ?? 0)),
            selectedCode: @json(request('code')),
            payUrlTemplate: @json(url('/reservasi/__CODE__/pay')),
            sendEmailUrlTemplate: @json(url('/konfirmasi/__CODE__/send-email')),
            emailUrlTemplate: @json(url('/konfirmasi/__CODE__/send-invoice')),
            readOneUrlTemplate: @json(url('/konfirmasi/notifications/__ID__/read')),
            readAllUrl: @json(route('notifications.readAll')),
            csrfToken: @json(csrf_token())
        };
    </script>

    <script
        src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('services.midtrans.client_key') }}">
    </script>

    <script src="{{ asset('assets/js/konfirmasi.js') }}"></script>
@endpush
