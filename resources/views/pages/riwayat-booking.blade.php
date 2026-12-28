@extends('layouts.app')

@section('title', 'Riwayat Booking - Urban Space')
@section('body_class', "min-h-screen bg-slate-50 font-['Poppins'] text-slate-800")

@section('content')
    @include('partials.navbar', ['sticky' => true])

    <main class="mx-auto w-[90%] max-w-6xl space-y-6 py-8">
        <!-- Header -->
        <section class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="text-xs font-bold uppercase tracking-[2px] text-red-600">Urban Space Member</p>
                <h1 class="mt-1 text-2xl font-extrabold text-slate-900 md:text-3xl">
                    Riwayat <span class="text-red-600">Booking Saya</span>
                </h1>
                <p class="mt-1 text-xs text-slate-500">
                    Pantau seluruh sesi reservasi yang aktif, menunggu pembayaran, selesai, maupun dibatalkan.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('konfirmasi') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-xs transition hover:border-red-300 hover:text-red-600">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Konfirmasi &amp; Invoice</span>
                </a>
                <a href="{{ route('fasilitas') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700">
                    <i class="fa-solid fa-plus"></i>
                    <span>Pesan Ruang Baru</span>
                </a>
            </div>
        </section>

        <!-- Statistik Ringkas -->
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-medium text-slate-400">Total Booking</div>
                <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ $totalBookings }} Sesi</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-medium text-slate-400">Total Jam Nugas (Terverifikasi)</div>
                <div class="mt-1 text-2xl font-extrabold text-slate-900">{{ $verifiedHours }} Jam</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="text-xs font-medium text-slate-400">Saldo Poin Aktif</div>
                <div class="mt-1 text-2xl font-extrabold text-emerald-600">{{ number_format($userPoints, 0, ',', '.') }} Poin</div>
            </div>
        </section>

        <!-- Filter & Pencarian -->
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <form method="GET" action="{{ route('booking.history') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap gap-1.5 text-xs font-semibold">
                    @php
                        $tabs = [
                            'all'       => 'Semua',
                            'active'    => 'Aktif',
                            'pending'   => 'Menunggu Bayar',
                            'completed' => 'Selesai',
                            'cancelled' => 'Dibatalkan',
                        ];
                    @endphp
                    @foreach ($tabs as $key => $label)
                        <a
                            href="{{ route('booking.history', array_filter(['status' => $key === 'all' ? null : $key, 'search' => $search ?: null])) }}"
                            class="rounded-lg px-3.5 py-2 transition {{ $status === $key ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
                    @if ($status !== 'all')
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <div class="flex flex-1 items-center rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 focus-within:border-red-500 focus-within:bg-white sm:w-60">
                        <i class="fa-solid fa-magnifying-glass mr-2 text-xs text-slate-400"></i>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            placeholder="Cari kode booking / meja..."
                            class="w-full bg-transparent text-xs text-slate-800 outline-none"
                        >
                    </div>
                    <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
                        Cari
                    </button>
                </div>
            </form>
        </section>

        <!-- Daftar Booking -->
        <section class="space-y-3">
            @forelse ($bookings as $item)
                @php
                    $bookingDateStr = $item->booking_date?->format('Y-m-d') ?? now()->toDateString();
                    $endStr = substr((string) $item->end_time, 0, 5);
                    $startStr = substr((string) $item->start_time, 0, 5);
                    $sessionEnded = $item->status === 'verified'
                        && \Carbon\Carbon::parse("{$bookingDateStr} {$endStr}")->isPast();

                    if ($item->status === 'cancelled') {
                        $badgeLabel = 'DIBATALKAN';
                        $badgeClass = 'border-red-200 bg-red-50 text-red-700';
                    } elseif ($sessionEnded) {
                        $badgeLabel = 'SELESAI';
                        $badgeClass = 'border-slate-200 bg-slate-100 text-slate-700';
                    } elseif ($item->status === 'verified') {
                        $badgeLabel = 'LUNAS / AKTIF';
                        $badgeClass = 'border-emerald-200 bg-emerald-50 text-emerald-700';
                    } elseif ($item->status === 'waiting_verification') {
                        $badgeLabel = 'MENUNGGU VERIFIKASI';
                        $badgeClass = 'border-blue-200 bg-blue-50 text-blue-700';
                    } else {
                        $badgeLabel = 'MENUNGGU PEMBAYARAN';
                        $badgeClass = 'border-amber-200 bg-amber-50 text-amber-700';
                    }
                @endphp

                <div class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-red-400 md:flex-row md:items-center">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-slate-500">{{ $item->booking_code }}</span>
                            <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $badgeClass }}">
                                {{ $badgeLabel }}
                            </span>
                        </div>
                        <div class="text-base font-extrabold text-slate-900">
                            {{ $item->space?->name ?? 'Ruangan' }}
                            @if ($item->space?->code)
                                ({{ $item->space->code }})
                            @endif
                            <span class="text-xs font-semibold text-slate-400">&bull; {{ $item->space?->category ?? '-' }}</span>
                        </div>
                        <div class="text-xs text-slate-600">
                            {{ $bookingDateStr }} &bull; {{ $startStr }} - {{ $endStr }} WIB ({{ $item->duration }} Jam)
                        </div>
                        <div class="text-[11px] text-slate-400">
                            {{ $item->space?->floor ?? '-' }} &bull; {{ $item->payment_provider ?? ucfirst($item->payment_method) }}
                        </div>
                    </div>

                    <div class="flex flex-row items-center justify-between gap-3 border-t border-slate-100 pt-3 md:flex-col md:items-end md:border-t-0 md:pt-0">
                        <div class="text-left md:text-right">
                            <div class="text-[11px] font-medium text-slate-400">Total Biaya</div>
                            <div class="text-lg font-extrabold text-red-600">
                                IDR {{ number_format((int) $item->total_price, 0, ',', '.') }}
                            </div>
                            @if ((int) $item->points_earned > 0 && $item->status === 'verified')
                                <div class="text-[10px] font-bold text-emerald-600">+{{ number_format((int) $item->points_earned, 0, ',', '.') }} Poin</div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <a
                                href="{{ route('konfirmasi', ['code' => $item->booking_code]) }}"
                                class="rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
                            >
                                Lihat Invoice
                            </a>
                            <a
                                href="{{ route('fasilitas') }}"
                                class="rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-100"
                            >
                                Pesan Lagi
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-10 text-center">
                    <i class="fa-regular fa-calendar-xmark mb-2 text-3xl text-slate-300"></i>
                    <p class="text-sm font-bold text-slate-700">Belum Ada Riwayat Booking</p>
                    <p class="mt-1 text-xs text-slate-400">Mulai pilih meja atau Meeting Room di halaman denah fasilitas.</p>
                    <a href="{{ route('fasilitas') }}" class="mt-4 inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white hover:bg-red-700">
                        <i class="fa-regular fa-map"></i>
                        <span>Lihat Denah Ruang</span>
                    </a>
                </div>
            @endforelse
        </section>

        <!-- Pagination -->
        @if ($bookings->hasPages())
            <div class="pt-2">
                {{ $bookings->links() }}
            </div>
        @endif
    </main>

    @include('partials.footer', ['marginTop' => 'mt-16'])
@endsection
