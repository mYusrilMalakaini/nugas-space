@extends('layouts.app')

@section('title', 'Konfirmasi Reservasi, Invoice & Riwayat Pemesanan - NUGAS Space')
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
                    Pantau bukti pemesanan, QR Check-In, riwayat booking, serta notifikasi pembayaranmu di sini.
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
                    <span id="notif-badge-count" class="ml-0.5 rounded-full bg-red-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">2</span>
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
                            Bukti pemesanan dan kode QR Check-In telah dikirim ke WhatsApp &amp; Email Anda. Harap check-out 5 menit sebelum sesi berakhir.
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <button id="btn-trigger-notif-demo" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        Simulasi Notifikasi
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
                            <div class="flex flex-col rounded-lg bg-white px-3 py-1.5 leading-none">
                                <span class="text-lg font-extrabold text-slate-900">NUGAS</span>
                                <span class="text-[9px] font-bold tracking-[2.5px] text-red-600">SPACE</span>
                            </div>
                            <span class="rounded-md bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-200">Official Receipt</span>
                        </div>
                        <p class="mt-2 text-xs text-slate-300">Jl. Marina Emas No. 73 (Bumi Marina Emas Utara Blok F-19), Keputih, Sukolilo, Surabaya</p>
                        <p class="text-xs text-slate-400">WhatsApp CS: +62 821-3966-2022 | nugas.space</p>
                    </div>
                    <div class="sm:text-right">
                        <div class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Nomor Invoice</div>
                        <div class="mt-1 flex items-center gap-2 sm:justify-end">
                            <span id="inv-code" class="font-mono text-base font-bold text-white sm:text-lg">INV/URB/20261112/0841</span>
                            <button id="btn-copy-inv" class="no-print rounded-md bg-white/10 px-2.5 py-1 text-[10px] font-semibold text-slate-200 transition hover:bg-white/20">Salin</button>
                        </div>
                        <div id="inv-date-issued" class="mt-1 text-xs text-slate-400">Diterbitkan: 12 Nov 2026, 08:05 WIB</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 border-b border-slate-200 bg-slate-50 p-6 text-xs sm:p-8 md:grid-cols-3">
                    <div>
                        <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-slate-400">Data Pemesan</span>
                        <div id="inv-cust-name" class="text-sm font-bold text-slate-900">Ahmad Pratama</div>
                        <div id="inv-cust-org" class="mt-0.5 text-slate-600">Institut Teknologi Sepuluh Nopember (ITS)</div>
                        <div id="inv-cust-contact" class="mt-0.5 text-slate-500">0812-3456-7890 &bull; ahmad.pratama@student.its.ac.id</div>
                    </div>

                    <div>
                        <span class="mb-1.5 block text-[10px] font-bold uppercase tracking-widest text-slate-400">Detail Tempat &amp; Sesi</span>
                        <div id="inv-space-name" class="text-sm font-bold text-red-600">Meja A-03 &mdash; Individual Desk</div>
                        <div id="inv-zone" class="mt-0.5 text-slate-600">Lantai 1, No-Smoking Indoor (Full AC)</div>
                        <div id="inv-schedule" class="mt-0.5 font-semibold text-slate-900">Kamis, 12 Nov 2026 &bull; 14:00 - 17:00 WIB (3 Jam)</div>
                    </div>

                    <div class="flex items-center gap-4 md:justify-end">
                        <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                            <svg class="h-16 w-16 shrink-0" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect width="64" height="64" rx="6" fill="#FFFFFF"/>
                                <rect x="4" y="4" width="18" height="18" rx="2" fill="#0F172A"/>
                                <rect x="8" y="8" width="10" height="10" fill="#FFFFFF"/>
                                <rect x="10" y="10" width="6" height="6" fill="#DC2626"/>
                                <rect x="42" y="4" width="18" height="18" rx="2" fill="#0F172A"/>
                                <rect x="46" y="8" width="10" height="10" fill="#FFFFFF"/>
                                <rect x="48" y="10" width="6" height="6" fill="#DC2626"/>
                                <rect x="4" y="42" width="18" height="18" rx="2" fill="#0F172A"/>
                                <rect x="8" y="46" width="10" height="10" fill="#FFFFFF"/>
                                <rect x="10" y="48" width="6" height="6" fill="#DC2626"/>
                                <rect x="28" y="6" width="8" height="8" fill="#0F172A"/>
                                <rect x="28" y="18" width="10" height="6" fill="#0F172A"/>
                                <rect x="26" y="28" width="12" height="12" rx="2" fill="#DC2626"/>
                                <rect x="42" y="28" width="8" height="12" fill="#0F172A"/>
                                <rect x="54" y="28" width="6" height="6" fill="#0F172A"/>
                                <rect x="28" y="44" width="8" height="16" fill="#0F172A"/>
                                <rect x="40" y="46" width="10" height="8" fill="#0F172A"/>
                                <rect x="52" y="42" width="8" height="18" fill="#0F172A"/>
                            </svg>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">QR Check-In</div>
                                <div id="inv-checkin-code" class="font-mono text-sm font-extrabold text-slate-900">URB-841A</div>
                                <div id="inv-payment-method" class="mt-0.5 text-[11px] font-semibold text-emerald-600">QRIS Terverifikasi</div>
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
                                        <div id="inv-item-title" class="text-sm font-bold text-slate-900">Sewa Meja Individual A-03 (Close Bill)</div>
                                        <div class="mt-0.5 text-[11px] text-slate-500">Fasilitas: WiFi up to 200 Mbps, Colokan Personal, Free Flow Air Minum, Free Printing Tugas</div>
                                    </td>
                                    <td id="inv-item-rate" class="p-4 text-center font-semibold text-slate-700">IDR 5.000</td>
                                    <td id="inv-item-duration" class="p-4 text-center font-semibold text-slate-700">3 Jam</td>
                                    <td id="inv-item-subtotal" class="p-4 text-right font-extrabold text-slate-900">IDR 15.000</td>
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
                                <span id="inv-sum-sub" class="font-bold text-slate-800">IDR 15.000</span>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <span>Potongan Voucher / Poin</span>
                                <span id="inv-sum-disc" class="font-bold text-slate-800">IDR 0</span>
                            </div>
                            <div class="flex justify-between font-semibold text-emerald-600">
                                <span>Cashback Poin (Sesi 14.00-21.00 WIB)</span>
                                <span id="inv-sum-points">+1.500 Poin</span>
                            </div>
                            <div class="flex items-baseline justify-between border-t border-slate-200 pt-3">
                                <span class="text-sm font-extrabold text-slate-900">TOTAL PEMBAYARAN</span>
                                <span id="inv-sum-total" class="text-2xl font-extrabold text-red-600">IDR 15.000</span>
                            </div>
                            <div class="no-print flex flex-wrap gap-2 pt-3">
                                <button id="btn-toggle-status" class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-semibold text-slate-700 transition hover:bg-slate-100">
                                    Ubah Status Bayar
                                </button>
                                <button id="btn-wa-share" class="flex-1 rounded-lg bg-emerald-600 px-3 py-2.5 font-semibold text-white transition hover:bg-emerald-700">
                                    <i class="fa-brands fa-whatsapp mr-1"></i> Kirim ke WhatsApp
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
                    <div id="stat-total-bookings" class="mt-1 text-xl font-extrabold text-slate-900">5 Sesi</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-xs font-medium text-slate-400">Total Jam Nugas</div>
                    <div id="stat-total-hours" class="mt-1 text-xl font-extrabold text-slate-900">16 Jam</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-xs font-medium text-slate-400">Saldo Poin Aktif</div>
                    <div id="stat-total-points" class="mt-1 text-xl font-extrabold text-emerald-600">4.500 Poin</div>
                    <div class="mt-1 text-[11px] text-slate-400">Berlaku 7 hari &bull; Tukar 10.00-14.00 WIB</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="text-xs font-medium text-slate-400">Cabang Favorit</div>
                    <div class="mt-1 text-base font-extrabold text-red-600">Surabaya Keputih</div>
                    <div class="mt-1 text-[11px] text-slate-400">Jl. Marina Emas 73</div>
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
                        <p class="mt-0.5 text-xs text-slate-500">Riwayat pemberitahuan sistem, pengingat check-out Close Bill, dan pratinjau pesan WhatsApp/Email.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="btn-add-sample-notif" class="rounded-lg bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-100">
                            + Simulasi Notif Baru
                        </button>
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
                                <span class="flex items-center gap-1.5 text-[11px] font-bold text-emerald-600">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    WhatsApp Bot NUGAS Space
                                </span>
                                <span class="text-[10px] text-slate-400">Otomatis</span>
                            </div>
                            <div class="space-y-1.5 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-[11px] leading-relaxed text-slate-700">
                                <p><strong>Halo Ahmad Pratama!</strong> Reservasi kamu di <strong>NUGAS Space Surabaya Keputih</strong> sudah terkonfirmasi.</p>
                                <p>
                                    📌 Kode: <span class="font-mono font-bold">INV/URB/20261112/0841</span><br>
                                    🪑 Meja: <strong>A-03 (Individual Desk)</strong><br>
                                    🕒 Jadwal: <strong>12 Nov 2026, 14:00 - 17:00 WIB</strong><br>
                                    💳 Status: <strong>LUNAS (IDR 15.000)</strong>
                                </p>
                                <p class="text-[10px] text-slate-500">Tunjukkan QR Check-In ke staf saat tiba. Ingat check-out 5 menit sebelum selesai ya!</p>
                            </div>
                        </div>

                        <div class="space-y-2 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold text-red-600">Konfirmasi Email (E-Ticket)</span>
                                <span class="text-[10px] text-slate-400">no-reply@nugas.space</span>
                            </div>
                            <div class="space-y-1 text-[11px] text-slate-600">
                                <div class="font-bold text-slate-900">Subjek: [NUGAS Space] Bukti Reservasi Meja A-03 Berhasil</div>
                                <p>Kamu mendapatkan <strong>+1.500 Cashback Poin</strong> yang dapat ditukarkan pada sesi pagi (10.00 - 14.00 WIB) dalam 7 hari ke depan.</p>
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
    <script src="{{ asset('assets/js/konfirmasi.js') }}"></script>
@endpush
