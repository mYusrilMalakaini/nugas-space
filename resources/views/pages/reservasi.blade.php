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
                            <input id="customerName" name="customer_name" type="text" required
                                value="{{ request('name', auth()->user()?->name) }}"
                                placeholder="Masukkan nama lengkap"
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                        </div>

                        <div>
                            <label for="customerEmail" class="mb-2 block text-xs font-semibold text-slate-600">Alamat Email</label>
                            <input id="customerEmail" name="customer_email" type="email" required
                                value="{{ auth()->user()?->email }}"
                                placeholder="Contoh: mahasiswa@urbanspace.com"
                                class="w-full rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                        </div>
                    </div>

                    <div
                        id="directSpaceSelector"
                        class="{{ ($selectedSpace || request('unit_id')) ? 'hidden' : '' }} rounded-xl border border-slate-200 bg-slate-50/70 p-4"
                    >
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-slate-700">Pilih Tipe Ruang &amp; Unit</p>
                                <p class="text-[11px] text-slate-500">Pilih kategori tempat dan unit spesifik, atau biarkan otomatis.</p>
                            </div>
                            <a href="{{ route('fasilitas') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 transition hover:text-red-700 hover:underline">
                                <i class="fa-regular fa-map"></i>
                                <span>Pilih dari Denah</span>
                            </a>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="directSpaceType" class="mb-1.5 block text-xs font-semibold text-slate-600">Tipe tempat</label>
                                <select id="directSpaceType"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                                    @foreach ($spaceTypes as $spaceType)
                                        <option value="{{ $spaceType['value'] }}">{{ $spaceType['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="directUnitSelect" class="mb-1.5 block text-xs font-semibold text-slate-600">Pilih unit (opsional)</label>
                                <select id="directUnitSelect"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                                    <option value="">Otomatis pilih unit kosong</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-3">
                        <div>
                            <label for="bookingDate" class="mb-2 block text-xs font-semibold text-slate-600">Tanggal</label>
                            <input id="bookingDate" type="date" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                        </div>

                        <div>
                            <label for="startTime" class="mb-2 block text-xs font-semibold text-slate-600">Jam mulai (08.00 - 17.00)</label>
                            <input id="startTime" type="time" min="08:00" max="16:00" value="09:00" required
                                class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                        </div>

                        <div>
                            <label for="duration" class="mb-2 block text-xs font-semibold text-slate-600">Durasi</label>
                            <select id="duration" required
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-100">
                                @for ($dur = 1; $dur <= 9; $dur++)
                                    <option value="{{ $dur }}">{{ $dur }} jam</option>
                                @endfor
                            </select>
                        </div>
                    </div>

                    <!-- URBANSPACE REWARDS -->
                    <div class="overflow-hidden rounded-2xl border border-amber-200 bg-gradient-to-r from-amber-50 to-white">
                        <div class="flex items-center justify-between gap-3 border-b border-amber-100 p-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                                    <i class="fa-solid fa-coins text-xl"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold uppercase tracking-wider text-amber-600">UrbanSpace Rewards</p>
                                    <h3 class="font-extrabold text-slate-800">Tukar Poin Kamu</h3>
                                </div>
                            </div>
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-700">Rewards</span>
                        </div>

                        <div class="p-4">
                            <div class="mb-4 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs text-slate-500">Saldo poin tersedia</p>
                                    <p class="mt-1 text-2xl font-extrabold text-slate-900">
                                        <span id="availablePoints">0</span>
                                        <span class="text-sm font-semibold text-amber-600">PTS</span>
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-slate-500">Nilai penukaran</p>
                                    <p class="mt-1 font-bold text-amber-600">1 Poin = Rp50</p>
                                </div>
                            </div>

                            <div class="rounded-xl border border-amber-100 bg-white p-4">
                                <label class="flex cursor-pointer items-center gap-3">
                                    <input type="checkbox" id="usePoints"
                                        class="h-5 w-5 accent-amber-500">
                                    <span>
                                        <span class="block text-sm font-bold text-slate-800">Gunakan poin saya</span>
                                        <span class="block text-xs text-slate-400">Tukarkan poin untuk mendapatkan potongan harga.</span>
                                    </span>
                                </label>

                                <div id="redeemControls" class="mt-4 hidden">
                                    <label for="redeemPoints" class="mb-2 block text-xs font-semibold text-slate-600">
                                        Jumlah poin yang digunakan
                                    </label>

                                    <div class="flex gap-2">
                                        <input type="number" id="redeemPoints" min="0" value="0"
                                            class="min-w-0 flex-1 rounded-lg border border-slate-300 px-4 py-3 text-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-100">

                                        <button type="button" id="useAllPoints"
                                            class="rounded-lg bg-amber-500 px-4 py-3 text-xs font-bold text-white transition hover:bg-amber-600">
                                            Gunakan Semua
                                        </button>
                                    </div>

                                    <p class="mt-2 text-xs text-slate-400">
                                        Maksimal penggunaan mengikuti saldo poin dan total tagihan.
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 flex items-start gap-2 text-xs leading-relaxed text-amber-700">
                                <i class="fa-solid fa-gift mt-0.5"></i>
                                <p>Dapatkan cashback 10% dalam bentuk poin setelah pembayaran berhasil diverifikasi.</p>
                            </div>
                        </div>
                    </div>

                    <!-- METODE PEMBAYARAN -->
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
                    </div>

                    <button id="submitBookingButton" type="submit"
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
                            <div class="flex justify-between gap-3">
                                <span class="text-slate-500">Subtotal</span>
                                <span id="summarySubtotal" class="font-semibold">Rp15.000</span>
                            </div>

                            <div class="mt-3 flex justify-between gap-3">
                                <span class="text-slate-500">Poin digunakan</span>
                                <span id="summaryPoints" class="font-semibold">0 Poin</span>
                            </div>

                            <div class="mt-3 flex justify-between gap-3">
                                <span class="text-slate-500">Diskon poin</span>
                                <span id="summaryDiscount" class="font-semibold text-amber-600">- Rp0</span>
                            </div>
                        </div>

                        <div class="border-t border-dashed border-slate-200 pt-4">
                            <div class="flex items-center justify-between">
                                <span class="font-bold">Total biaya</span>
                                <span id="totalPrice" class="text-xl font-extrabold text-red-600">Rp15.000</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 rounded-xl bg-amber-50 p-4">
                        <div class="flex items-center gap-2 text-amber-600">
                            <i class="fa-solid fa-coins"></i>
                            <span class="text-xs font-bold">Estimasi Cashback</span>
                        </div>
                        <p class="mt-2 text-sm font-extrabold text-slate-800">
                            +<span id="estimatedEarnPoints">30</span> Poin
                        </p>
                        <p class="mt-1 text-[11px] text-slate-500">Cashback 10% dari total pembayaran setelah diskon poin (1 poin = Rp50).</p>
                    </div>
                </section>

                <section class="rounded-2xl bg-slate-900 p-6 text-white">
                    <h3 class="font-bold">Informasi Reservasi</h3>
                    <ul class="mt-4 space-y-3 text-xs leading-relaxed text-slate-300">
                        <li class="flex gap-3"><i class="fa-regular fa-clock mt-0.5 text-red-400"></i><span>Jam operasional 08.00–17.00 WIB.</span></li>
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
                <div><p class="text-xs text-slate-400">Poin digunakan</p><p id="resultPointsUsed" class="mt-1 font-semibold"></p></div>
                <div><p class="text-xs text-slate-400">Estimasi cashback</p><p id="resultPointsEarned" class="mt-1 font-semibold text-amber-600"></p></div>
            </div>

            <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs text-slate-400">Total transaksi</p>
                    <p id="resultTotal" class="text-2xl font-extrabold text-red-600"></p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button id="simulatePaymentButton" type="button" class="hidden rounded-lg bg-emerald-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-emerald-700">
                        Bayar Sekarang (Midtrans)
                    </button>

                    <a id="viewInvoiceLink" href="{{ route('konfirmasi') }}" class="inline-flex items-center rounded-lg bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">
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
    @php
        $spacesPayload = $spaces->map(function ($s) {
            return [
                'unit_id' => $s->unit_id,
                'code' => $s->code,
                'name' => $s->name,
                'category' => $s->category,
                'floor' => $s->floor,
                'price' => (int) $s->price,
                'status' => $s->status,
            ];
        })->values();
    @endphp
    <script>
        window.RESERVASI_DATA = {
            storeUrl: @json(route('reservasi.store')),
            payUrlTemplate: @json(url('/reservasi/__CODE__/pay')),
            konfirmasiUrl: @json(route('konfirmasi')),
            isAuthenticated: @json(auth()->check()),
            userPoints: @json($userPoints ?? 0),
            userEmail: @json(auth()->user()?->email),
            selectedSpace: @json($selectedSpace),
            spaces: @json($spacesPayload),
            defaultPrices: {
                individual: @json($spaceTypes[0]['price'] ?? 15000),
                meeting: @json($spaceTypes[1]['price'] ?? 40000),
            },
            queryParams: {
                unit_id: @json(request('unit_id')),
                date: @json(request('date')),
                start_time: @json(request('start_time')),
                duration: @json(request('duration')),
                name: @json(request('name')),
            }
        };
    </script>
    <script
        src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('services.midtrans.client_key') }}">
    </script>
    <script src="{{ asset('assets/js/reservasi.js') }}"></script>
@endpush
