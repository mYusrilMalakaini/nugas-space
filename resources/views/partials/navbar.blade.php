@php
    $sticky = $sticky ?? false;
@endphp

<header class="{{ $sticky ? 'no-print sticky top-0 z-30 border-b border-slate-100 bg-white' : 'no-print mx-auto w-[90%] max-w-6xl' }}">
    <div class="{{ $sticky ? 'mx-auto w-[90%] max-w-6xl' : '' }}">
        <nav class="flex items-center justify-between {{ $sticky ? 'py-5' : 'py-6' }}">

            <a href="{{ route('beranda') }}" class="flex flex-col leading-none">
                <span class="text-2xl font-extrabold text-slate-900">Urban</span>
                <span class="mt-1 text-[10px] font-bold tracking-[3px] text-red-600">SPACE</span>
            </a>

            <ul class="hidden items-center gap-8 text-sm font-medium text-slate-500 md:flex">
                <li>
                    <a href="{{ route('beranda') }}"
                       class="{{ request()->routeIs('beranda') ? 'font-semibold text-red-600' : 'transition hover:text-red-600' }}">
                        Home
                    </a>
                </li>
                <li>
                    <a href="{{ route('fasilitas') }}"
                       class="{{ request()->routeIs('fasilitas') ? 'font-semibold text-red-600' : 'transition hover:text-red-600' }}">
                        Our Space
                    </a>
                </li>
                <li>
                    <a href="{{ route('reservasi') }}"
                       class="{{ request()->routeIs('reservasi') ? 'font-semibold text-red-600' : 'transition hover:text-red-600' }}">
                        Reservasi
                    </a>
                </li>
                <li>
                    <a href="{{ route('konfirmasi') }}"
                       class="{{ request()->routeIs('konfirmasi') ? 'font-semibold text-red-600' : 'transition hover:text-red-600' }}">
                        Konfirmasi &amp; Invoice
                    </a>
                </li>
                <li>
                    <a href="{{ route('beranda') }}#poin" class="transition hover:text-red-600">Tukar Poin</a>
                </li>
                <li>
                    <a href="{{ route('beranda') }}#faq" class="transition hover:text-red-600">FAQ</a>
                </li>
            </ul>

            <a href="{{ route('login') }}"
               class="rounded-md bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-red-200 transition hover:bg-red-700">
                <i class="fa-solid fa-arrow-right-to-bracket mr-2"></i>
                Join Us
            </a>

        </nav>
    </div>
</header>
