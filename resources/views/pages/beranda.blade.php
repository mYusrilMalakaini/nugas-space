@extends('layouts.app')

@section('title', 'Urban Space - Ideal Untuk Mahasiswa')

@section('content')
    @include('partials.navbar')

    <main>
        <!-- HERO SECTION -->
        <section id="home" class="relative mx-auto w-[90%] max-w-6xl pb-16 pt-6">
            <div class="grid items-center gap-10 md:grid-cols-2">
                <div>
                    <h1 class="text-4xl font-extrabold leading-tight tracking-tight md:text-5xl">
                        Ideal Untuk
                        <br>
                        <span class="text-red-600">Mahasiswa.</span>
                    </h1>

                    <p class="mt-5 max-w-md text-sm leading-relaxed text-slate-500">
                        Temukan ketenangan dan kenyamanan belajar dengan fasilitas lengkap untuk dukung tugas kuliahmu.
                    </p>
                </div>

                <div class="h-64 overflow-hidden rounded-xl shadow-xl md:h-80">
                    <img
                        src="https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?auto=format&fit=crop&w=700&q=80"
                        alt="Suasana Urban Space"
                        class="h-full w-full object-cover"
                    >
                </div>
            </div>

            <!-- SEARCH BAR -->
            <div class="mt-7 w-full">
                <div class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-3 shadow-xl sm:flex-row sm:items-center">
                    <div class="flex flex-1 items-center gap-3 px-2">
                        <i class="fa-solid fa-magnifying-glass text-red-600"></i>
                        <input
                            type="text"
                            id="searchInput"
                            placeholder="Cari cabang atau jenis ruangan Urban terdekat..."
                            class="w-full border-none text-sm outline-none"
                        >
                    </div>

                    <a href="{{ route('fasilitas') }}"
                       class="rounded-md bg-red-600 px-6 py-3 text-center text-sm font-semibold text-white transition hover:bg-red-700">
                        Cari Ruang
                    </a>
                </div>

                <p class="mt-3 text-xs text-slate-400">
                    <i class="fa-solid fa-location-dot mr-0 px-2 text-red-600"></i>
                    Tersedia di Surabaya
                </p>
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
                        <p class="mt-2 text-xs leading-relaxed text-slate-500">{{ $feature['desc'] }}</p>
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
                                <span class="text-sm font-bold text-red-600">{{ $space['price'] }}</span>
                                <a href="{{ route('fasilitas') }}" class="flex h-8 w-8 items-center justify-center rounded bg-red-600 text-white hover:bg-red-700">
                                    <i class="fa-solid fa-arrow-right text-xs"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- TUKAR POIN -->
        <section id="poin" class="mx-auto mb-16 grid w-[90%] max-w-6xl items-center gap-10 md:grid-cols-2">
            <div>
                <h2 class="text-3xl font-extrabold leading-tight">
                    Urban Makin Hemat dengan <span class="text-red-600">Poin!</span>
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-slate-500">
                    Kumpulkan reward poin dari setiap kunjungan dan tukarkan dengan diskon sewa meja berikutnya.
                </p>
            </div>

            <div class="space-y-4">
                <div class="rounded-xl border border-slate-200 border-l-4 border-l-red-600 bg-white p-6 shadow-sm">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">
                        <i class="fa-solid fa-coins mr-2 text-red-600"></i>
                        Level 1 - Cashback
                    </p>
                    <h3 class="font-bold">Kumpulkan Poin</h3>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">
                        Dapatkan 10% cashback poin secara instan pada setiap pemesanan meja dan ruang kerja.
                    </p>
                </div>

                <div class="rounded-xl border border-slate-200 border-l-4 border-l-amber-500 bg-white p-6 shadow-sm">
                    <p class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-400">
                        <i class="fa-solid fa-gift mr-2 text-amber-500"></i>
                        Rewards - Redeem
                    </p>
                    <h3 class="font-bold">Tukar Poin</h3>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">
                        Gunakan poin terkumpul untuk memotong tagihan booking jam berikutnya atau snack gratis.
                    </p>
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
