<footer class="no-print {{ $marginTop ?? '' }} bg-slate-900 py-12 text-slate-400">
    <div class="mx-auto w-[90%] max-w-6xl">
        <div class="grid gap-9 sm:grid-cols-2 lg:grid-cols-4">

            <div>
                <div class="mb-4 inline-flex items-center rounded-lg bg-white px-3 py-2">
                    <img
                        src="{{ asset('assets/images/logo-urbanspace.png') }}"
                        alt="Urban Space"
                        class="h-6 w-auto object-contain"
                    >
                </div>

                <p class="text-xs leading-relaxed">
                    Platform study space dan collaborative hub bagi mahasiswa, pelajar, dan pegiat karya kreatif.
                </p>
            </div>

            <div>
                <h3 class="mb-4 text-sm font-bold text-white">Navigasi</h3>
                <ul class="space-y-3 text-xs">
                    <li><a href="{{ route('beranda') }}" class="hover:text-white">Home</a></li>
                    <li><a href="{{ route('fasilitas') }}" class="hover:text-white">Our Space</a></li>
                    <li><a href="{{ route('reservasi') }}" class="hover:text-white">Reservasi</a></li>
                    <li><a href="{{ route('konfirmasi') }}" class="hover:text-white">Konfirmasi &amp; Invoice</a></li>
                </ul>
            </div>

            <div>
                <h3 class="mb-4 text-sm font-bold text-white">Fasilitas</h3>
                <ul class="space-y-3 text-xs">
                    <li><a href="{{ route('fasilitas') }}" class="hover:text-white">High Speed Wi-Fi</a></li>
                    <li><a href="{{ route('fasilitas') }}" class="hover:text-white">Free Flow Drinks</a></li>
                    <li><a href="{{ route('fasilitas') }}" class="hover:text-white">Musholla &amp; AC</a></li>
                    <li><a href="{{ route('fasilitas') }}" class="hover:text-white">Meeting Room</a></li>
                </ul>
            </div>

            <div>
                <h3 class="mb-4 text-sm font-bold text-white">Kontak</h3>
                <ul class="space-y-3 text-xs">
                    <li><i class="fa-regular fa-envelope mr-2"></i>support@Urban.space</li>
                    <li><i class="fa-solid fa-phone mr-2"></i>+62 812-3456-7890</li>
                    <li><i class="fa-solid fa-location-dot mr-2"></i>Surabaya, Jawa Timur</li>
                </ul>
            </div>

        </div>

        <div class="mt-10 border-t border-white/10 pt-6 text-center text-xs text-slate-500">
            &copy; 2026 Urban Space. All rights reserved.
        </div>
    </div>
</footer>
