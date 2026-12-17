
@extends('layouts.app')

@section('title', 'Urban Space - Ideal Untuk Mahasiswa')

@section('content')
    @include('partials.navbar')

    <main>
        <!-- HERO SECTION -->
        <section id="home" class="relative mx-auto w-[90%] max-w-6xl pb-16 pt-6">
            <div class="grid items-center gap-10 md:grid-cols-2">
                <div>
                    <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-red-100 bg-red-50 px-3.5 py-1.5 text-xs font-semibold text-red-600">
                        <i class="fa-solid fa-location-dot"></i>
                        <span>Tersedia di Surabaya &bull; 08.00 - 17.00 WIB</span>
                    </div>

                    <h1 class="text-4xl font-extrabold leading-tight tracking-tight text-slate-900 md:text-5xl">
                        Ideal Untuk
                        <br>
                        <span class="text-red-600">Mahasiswa.</span>
                    </h1>

                    <p class="mt-5 max-w-md text-sm leading-relaxed text-slate-500">
                        Temukan ketenangan dan kenyamanan belajar dengan fasilitas lengkap untuk dukung tugas kuliahmu.
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('fasilitas') }}"
                            class="inline-flex items-center justify-center gap-2.5 rounded-lg bg-red-600 px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-red-600/20 transition hover:-translate-y-0.5 hover:bg-red-700"
                        >
                            <span>Cari Ruangan</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>

                        <a
                            href="#space"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-5 py-3.5 text-sm font-semibold text-slate-700 shadow-xs transition hover:border-slate-300 hover:bg-slate-50"
                        >
                            <span>Lihat Tipe Ruang</span>
                        </a>
                    </div>
                </div>

                <div class="h-64 overflow-hidden rounded-2xl shadow-xl md:h-80">
                    <img
                        src="https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&w=700&q=80"
                        alt="Suasana Urban Space"
                        class="h-full w-full object-cover"
                    >
                </div>
            </div>
        </section>

        <!-- FEATURES -->
        <section class="mx-auto w-[90%] max-w-6xl">
            <div class="mb-9 text-center">
                <h2 class="text-2xl font-bold">
                    Just Brilliant <span class="text-red-600">Workspace</span>
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Dirancang khusus dengan standar kenyamanan dan fokus tertinggi untuk kebutuhan mahasiswa
                </p>
            </div>

            <div class="mb-16 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($features as $feature)
                    <div class="relative rounded-xl border border-slate-100 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        @if ($feature['badge'])
                            <span class="absolute right-4 top-4 rounded bg-slate-900 px-2 py-1 text-[9px] font-bold text-white">
                                {{ $feature['badge'] }}
                            </span>
                        @endif

                        <i class="{{ $feature['icon'] }} mb-4 text-2xl text-red-600"></i>
                        <h3 class="font-bold">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">
                            {{ $feature['desc'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- AMBIENCE BANNER -->
        <section class="mx-auto mb-16 w-[90%] max-w-6xl overflow-hidden rounded-xl bg-slate-900 text-white shadow-xl">
            <img
                src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1100&q=80"
                alt="Diskusi Belajar"
                class="h-64 w-full object-cover"
            >

            <div class="grid gap-6 p-7 md:grid-cols-3 md:items-center md:px-10">
                <div>
                    <h3 class="text-xl font-bold">
                        <i class="fa-solid fa-circle-check mr-2 text-red-500"></i>
                        Good Ambience
                    </h3>

                    <p class="mt-2 text-xs leading-relaxed text-slate-400">
                        Pencahayaan optimal dan suasana tenang untuk produktivitas maksimal.
                    </p>
                </div>

                <div class="border-t border-white/10 pt-5 md:border-l md:border-t-0 md:pl-8 md:pt-0">
                    <h3 class="text-3xl font-bold">100+</h3>
                    <p class="mt-1 text-xs text-slate-400">Kapasitas Kursi Belajar</p>
                </div>

                <div class="border-t border-white/10 pt-5 md:border-l md:border-t-0 md:pl-8 md:pt-0">
                    <h3 class="text-3xl font-bold">200+</h3>
                    <p class="mt-1 text-xs text-slate-400">Mahasiswa Setiap Hari</p>
                </div>
            </div>
        </section>

        <!-- BOOKING -->
        <section id="space" class="mx-auto w-[90%] max-w-6xl">
            <div class="mb-9 text-center">
                <h2 class="text-2xl font-bold">
                    <span class="text-red-600">Booking</span>
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Pilih tipe area sesuai gaya belajar dan kebutuhan kelompokmu
                </p>
            </div>

            <div class="mb-16 grid gap-6 md:grid-cols-2">
                @foreach ($spaces as $space)
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:shadow-lg sm:flex">
                        <img
                            src="{{ $space['image'] }}"
                            alt="{{ $space['title'] }}"
                            class="h-48 w-full object-cover sm:h-auto sm:w-2/5"
                        >

                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div>
                                <h3 class="font-bold">{{ $space['title'] }}</h3>

                                <p class="mt-2 text-xs leading-relaxed text-slate-500">
                                    {{ $space['desc'] }}
                                </p>
                            </div>

                            <div class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                                <span class="text-sm font-bold text-red-600">
                                    {{ $space['price'] }}
                                </span>

                                <a href="{{ route('fasilitas') }}"
                                   class="flex h-8 w-8 items-center justify-center rounded bg-red-600 text-white hover:bg-red-700">
                                    <i class="fa-solid fa-arrow-right text-xs"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- URBANSPACE REWARDS -->
        <section id="poin" class="mx-auto mb-20 w-[90%] max-w-6xl">

            <!-- HEADER -->
            <div class="mb-8">
                <span class="inline-flex items-center gap-2 rounded-full bg-red-50 px-4 py-2 text-xs font-bold uppercase tracking-wider text-red-600">
                    <i class="fa-solid fa-gift"></i>
                    UrbanSpace Rewards
                </span>

                <h2 class="mt-5 text-3xl font-extrabold leading-tight md:text-4xl">
                    Urban Makin Hemat dengan
                    <span class="text-red-600">Poin!</span>
                </h2>

                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-500">
                    Setiap reservasi memberikan keuntungan.
                    Kumpulkan poin dan nikmati berbagai reward
                    menarik dari UrbanSpace.
                </p>
            </div>

            <!-- REWARDS CONTENT -->
            <div class="grid grid-cols-1 items-stretch gap-6 lg:grid-cols-2">

                <!-- MEMBERSHIP CARD -->
                <div class="relative flex min-w-0 flex-col justify-between overflow-hidden rounded-2xl bg-slate-950 p-7 text-white shadow-xl md:p-9">

                    <div class="absolute -right-16 -top-20 h-64 w-64 rounded-full bg-red-600/20 blur-3xl"></div>
                    <div class="absolute -bottom-20 -left-10 h-52 w-52 rounded-full bg-amber-400/10 blur-3xl"></div>

                    <div class="relative">

                        <!-- CARD HEADER -->
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[3px] text-slate-400">
                                    Membership Program
                                </p>

                                <h3 class="mt-2 text-xl font-extrabold md:text-2xl">
                                    URBANSPACE
                                    <span class="text-red-500">REWARDS</span>
                                </h3>
                            </div>

                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-amber-400/30 bg-amber-400/10 text-amber-400">
                                <i class="fa-solid fa-crown text-2xl"></i>
                            </div>
                        </div>

                        <!-- CARD DESCRIPTION -->
                        <div class="mt-12">
                            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">
                                Your Reward Benefits
                            </p>

                            <h2 class="mt-4 text-3xl font-extrabold leading-tight md:text-4xl">
                                More Points,
                                <span class="text-amber-400">More Savings.</span>
                            </h2>

                            <p class="mt-4 max-w-md text-sm leading-relaxed text-slate-400">
                                Nikmati keuntungan eksklusif dari setiap
                                transaksi reservasi dan kumpulkan poin
                                untuk pengalaman booking berikutnya.
                            </p>
                        </div>
                    </div>

                    <!-- CARD BENEFITS -->
                    <div class="relative mt-10 grid grid-cols-2 gap-4 border-t border-white/10 pt-6">

                        <div class="min-w-0">
                            <div class="flex items-center gap-2 text-amber-400">
                                <i class="fa-solid fa-coins"></i>
                                <span class="text-xs font-bold">POINT REWARD</span>
                            </div>

                            <p class="mt-3 text-xl font-extrabold">
                                10% Cashback
                            </p>

                            <p class="mt-2 text-xs text-slate-400">
                                Setiap transaksi reservasi
                            </p>
                        </div>

                        <div class="min-w-0 border-l border-white/10 pl-5">
                            <div class="flex items-center gap-2 text-amber-400">
                                <i class="fa-solid fa-gift"></i>
                                <span class="text-xs font-bold">REDEMPTION</span>
                            </div>

                            <p class="mt-3 text-xl font-extrabold">
                                Point Exchange
                            </p>

                            <p class="mt-2 text-xs text-slate-400">
                                Tukarkan poinmu
                            </p>
                        </div>

                    </div>
                </div>

                <!-- REWARD INFORMATION -->
                <div class="flex min-w-0 flex-col gap-6">

                    <!-- COLLECT POINTS -->
                    <div class="flex-1 rounded-2xl border border-slate-200 border-l-4 border-l-red-600 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg">

                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400">
                                Level 1 - Cashback
                            </span>

                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-red-50 text-red-600">
                                <i class="fa-solid fa-coins text-xl"></i>
                            </div>
                        </div>

                        <h3 class="mt-5 text-xl font-extrabold text-slate-900">
                            Kumpulkan Poin
                        </h3>

                        <p class="mt-3 text-sm leading-relaxed text-slate-500">
                            Dapatkan cashback poin sebesar 10%
                            secara instan dari setiap transaksi
                            reservasi meja dan ruang kerja.
                        </p>

                        <div class="mt-5 rounded-lg bg-red-50 p-4">
                            <p class="text-sm font-semibold text-red-600">
                                <i class="fa-solid fa-circle-check mr-2"></i>
                                Setiap transaksi memberikan reward!
                            </p>
                        </div>
                    </div>

                    <!-- REDEEM POINTS -->
                    <div class="flex-1 rounded-2xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-7 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg">

                        <div class="flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-slate-400">
                                Rewards - Redeem
                            </span>

                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-500">
                                <i class="fa-solid fa-gift text-xl"></i>
                            </div>
                        </div>

                        <h3 class="mt-5 text-xl font-extrabold text-slate-900">
                            Tukar Poin
                        </h3>

                        <p class="mt-3 text-sm leading-relaxed text-slate-500">
                            Gunakan poin yang telah terkumpul
                            untuk mendapatkan potongan harga
                            reservasi berikutnya.
                        </p>

                        <a href="{{ route('fasilitas') }}"
                           class="mt-5 flex items-center justify-between rounded-lg bg-amber-50 p-4 text-sm font-bold text-amber-600 transition hover:bg-amber-100">

                            Mulai Kumpulkan Reward

                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>

                </div>
            </div>
        </section>

        <!-- HAPPY HOUR -->
        <section class="mx-auto mb-16 flex w-[90%] max-w-6xl flex-col justify-between gap-5 rounded-xl bg-slate-900 p-7 text-white shadow-xl sm:flex-row sm:items-center sm:px-10">
            <div>
                <h3 class="font-extrabold tracking-wider">
                    SPECIAL HAPPY HOUR
                    <span class="ml-2 rounded bg-red-600 px-2 py-1 text-[10px]">HEMAT 40%</span>
                </h3>

                <p class="mt-2 text-xs text-slate-400">
                    Senin - Kamis | 08.00 - 12.00 WIB
                </p>
            </div>

            <div class="sm:text-right">
                <p class="text-xs text-slate-400">Mulai dari</p>
                <h3 class="text-xl font-bold text-red-400">IDR 10.000 / 2 Jam</h3>
            </div>
        </section>

        <!-- FAQ -->
        <section id="faq" class="mx-auto w-[90%] max-w-6xl">
            <div class="mb-9 text-center">
                <h2 class="text-2xl font-bold">
                    Frequently <span class="text-red-600">Asked Question</span>
                </h2>
            </div>

            <div class="mb-16 grid gap-4 md:grid-cols-2">
                @foreach ($faqs as $faq)
                    <div class="faq-item overflow-hidden rounded-lg border border-slate-200 bg-white">
                        <button type="button" class="faq-question flex w-full items-center justify-between p-4 text-left text-sm font-medium">
                            {{ $faq['question'] }}
                            <span class="faq-icon text-lg font-bold text-red-600">+</span>
                        </button>

                        <div class="faq-answer hidden border-t border-slate-100 px-4 py-4 text-xs leading-relaxed text-slate-500">
                            {{ $faq['answer'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- LOCATION -->
        <section id="lokasi" class="mx-auto mb-16 grid w-[90%] max-w-6xl overflow-hidden rounded-xl border border-slate-200 bg-white md:grid-cols-2">
            <div class="flex flex-col justify-between p-7 md:p-10">
                <div>
                    <h2 class="text-2xl font-extrabold">
                        Come On!
                        <span class="text-red-600">Work In Here!</span>
                    </h2>

                    <p class="mt-3 text-xs leading-relaxed text-slate-500">
                        Kunjungi cabang terdekat dan rasakan suasana belajar yang tenang, nyaman, dan produktif.
                    </p>

                    <div class="mt-6 h-36 overflow-hidden rounded-lg border border-slate-200">
                        <iframe
                            src="https://www.google.com/maps?q=Surabaya,East%20Java&output=embed"
                            class="h-full w-full border-0"
                            loading="lazy"
                            title="Lokasi Urban Space Surabaya">
                        </iframe>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-5">
                    <div>
                        <h3 class="text-sm font-bold">Surabaya Center</h3>
                        <p class="mt-1 text-xs text-slate-500">Buka 08.00 - 17.00 WIB</p>
                    </div>

                    <a
                        href="https://www.google.com/maps/place/Urban+Space+Surabaya/@-7.3292113,112.6758089,13z/data=!4m10!1m2!2m1!1sUrban+space+surabaya!3m6!1s0x2dd7fbe58bc8e98b:0x3bcd805da5f086e8!8m2!3d-7.3292113!4d112.7520266!15sChRVcmJhbiBzcGFjZSBzdXJhYmF5YVoWIhR1cmJhbiBzcGFjZSBzdXJhYmF5YZIBD2Nvd29ya2luZ19zcGFjZZoBI0NoWkRTVWhOTUc5blMwVkpRMEZuU1VSWU0xbFhaRUpSRUFF4AEA-gEECAAQNA!16s%2Fg%2F11shcq2tbw?entry=ttu"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="rounded-md bg-red-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-red-700">
                        Buka Rute
                    </a>
                </div>
            </div>

            <div class="min-h-64">
                <img
                    src="https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&w=600&q=80"
                    alt="Interior Urban Space"
                    class="h-full w-full object-cover"
                >
            </div>
        </section>

    </main>

    @include('partials.footer')
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/beranda.js') }}"></script>
@endpush
