@php
    $sticky = $sticky ?? false;
@endphp

<header class="{{ $sticky ? 'no-print sticky top-0 z-30 border-b border-slate-100 bg-white' : 'no-print mx-auto w-[90%] max-w-6xl' }}">
    <div class="{{ $sticky ? 'mx-auto w-[90%] max-w-6xl' : '' }}">
        <nav class="flex items-center justify-between {{ $sticky ? 'py-5' : 'py-6' }}">

            {{-- LOGO --}}
            <a href="{{ route('beranda') }}" class="flex items-center">
                <img
                    src="{{ asset('assets/images/logo-urbanspace.png') }}"
                    alt="Urban Space"
                    class="h-8 w-auto object-contain"
                >
            </a>

            {{-- MENU UTAMA --}}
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
                    <a href="{{ route('beranda') }}#poin"
                       class="transition hover:text-red-600">
                        Tukar Poin
                    </a>
                </li>

                <li>
                    <a href="{{ route('beranda') }}#faq"
                       class="transition hover:text-red-600">
                        FAQ
                    </a>
                </li>

            </ul>

            {{-- LOGIN / PROFIL PENGGUNA --}}
            <div class="relative flex items-center">
                @guest
                    <a
                        href="{{ route('login') }}"
                        class="rounded-md bg-red-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-red-200 transition hover:bg-red-700"
                    >
                        <i class="fa-solid fa-arrow-right-to-bracket mr-2"></i>
                        Join Us
                    </a>
                @else
                    @php
                        $navUser = auth()->user();
                        $navWords = preg_split('/\\s+/', trim($navUser->name));
                        $navInitials = count($navWords) > 1
                            ? strtoupper(substr($navWords[0], 0, 1) . substr($navWords[1], 0, 1))
                            : strtoupper(substr($navUser->name, 0, 2));
                    @endphp

                    <div class="relative" id="navUserProfile">
                        <button
                            type="button"
                            id="navProfileToggle"
                            class="flex items-center gap-3 border-l border-slate-200 pl-4 text-left transition hover:opacity-85"
                        >
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-900 text-xs font-bold uppercase text-white">
                                {{ $navInitials }}
                            </div>
                            <div class="hidden text-left sm:block">
                                <p class="max-w-[200px] truncate text-xs font-bold text-slate-800">{{ $navUser->email }}</p>
                                <p class="text-[10px] font-semibold text-red-600">
                                    {{ $navUser->role === 'staff' ? 'Administrator' : 'Customer' }}
                                </p>
                            </div>
                        </button>

                        <div
                            id="navProfileDropdown"
                            class="absolute right-0 top-full z-50 mt-3 hidden w-56 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl"
                        >
                            <div class="border-b border-slate-100 bg-slate-50 px-4 py-3">
                                <p class="truncate text-xs font-bold text-slate-900">{{ $navUser->name }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $navUser->email }}</p>
                            </div>

                            <div class="p-1.5 text-xs font-medium text-slate-600">
                                @if ($navUser->role === 'staff')
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-red-600 transition hover:bg-red-50">
                                        <i class="fa-solid fa-gauge-high w-4 text-center"></i>
                                        <span>Dashboard Admin</span>
                                    </a>
                                @else
                                    <a href="{{ route('konfirmasi') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 transition hover:bg-slate-100 hover:text-slate-900">
                                        <i class="fa-solid fa-file-invoice w-4 text-center text-slate-400"></i>
                                        <span>Invoice &amp; Riwayat</span>
                                    </a>
                                    <a href="{{ route('reservasi') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2 transition hover:bg-slate-100 hover:text-slate-900">
                                        <i class="fa-regular fa-calendar-check w-4 text-center text-slate-400"></i>
                                        <span>Reservasi Meja</span>
                                    </a>
                                @endif
                            </div>

                            <div class="border-t border-slate-100 p-1.5">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex w-full items-center gap-2.5 rounded-lg px-3 py-2 text-left text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                    >
                                        <i class="fa-solid fa-arrow-right-from-bracket w-4 text-center"></i>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endguest
            </div>

        </nav>
    </div>
</header>

@once
    @push('scripts')
        <script src="{{ asset('assets/js/navbar-auth.js') }}"></script>
    @endpush
@endonce
