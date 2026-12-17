@php
    $mode = $mode ?? 'customer';
@endphp

<!-- Panel Filter Tanggal & Waktu -->
<section class="mb-8 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">

        <div>
            <label for="filterDate" class="mb-1.5 block text-xs font-semibold text-slate-600">Tanggal Reservasi</label>
            <input
                type="date"
                id="filterDate"
                value="{{ $defaultDate ?? now()->toDateString() }}"
                min="{{ $defaultDate ?? now()->toDateString() }}"
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-red-500 focus:bg-white"
            >
        </div>

        <div>
            <label for="filterTime" class="mb-1.5 block text-xs font-semibold text-slate-600">Jam Mulai (08.00 - 17.00)</label>
            <select
                id="filterTime"
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-red-500 focus:bg-white"
            >
                @for ($hour = 8; $hour <= 16; $hour++)
                    <option value="{{ $hour }}" @selected($hour === 9)>
                        {{ str_pad($hour, 2, '0', STR_PAD_LEFT) }}:00 WIB
                    </option>
                @endfor
            </select>
        </div>

        <div>
            <label for="filterDuration" class="mb-1.5 block text-xs font-semibold text-slate-600">Durasi Sewa</label>
            <select
                id="filterDuration"
                class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-800 outline-none focus:border-red-500 focus:bg-white"
            >
                @for ($dur = 1; $dur <= 5; $dur++)
                    <option value="{{ $dur }}" @selected($dur === 2)>{{ $dur }} Jam</option>
                @endfor
            </select>
        </div>

        <div>
            <label for="searchDeskNumber" class="mb-1.5 block text-xs font-semibold text-slate-600">Cari Meja / Ruang</label>
            <div class="flex items-center rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 focus-within:border-red-500 focus-within:bg-white">
                <i class="fa-solid fa-hashtag mr-2 text-xs text-slate-400"></i>
                <input
                    type="text"
                    id="searchDeskNumber"
                    placeholder="Cth: 12 atau MR-1"
                    class="w-full bg-transparent text-sm text-slate-800 outline-none"
                >
            </div>
        </div>

        <div class="flex items-end">
            <button
                type="button"
                id="btnFindDesk"
                class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-md shadow-red-600/20 transition hover:bg-red-700"
            >
                <i class="fa-solid fa-magnifying-glass mr-1.5"></i> Cek Meja
            </button>
        </div>
    </div>

    <!-- Ringkasan Statistik Ketersediaan Lantai Aktif -->
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3.5 text-xs">
        <div class="flex flex-wrap items-center gap-5">
            <span class="font-semibold text-slate-700" id="activeFloorLabel">Menampilkan: Denah Lantai 1</span>
            <span class="flex items-center gap-1.5 text-slate-600">
                <span class="inline-block h-3 w-3 rounded-sm" style="background-color:#058761;"></span>
                Tersedia: <strong id="statAvailable">0</strong>
            </span>
            <span class="flex items-center gap-1.5 text-slate-600">
                <span class="inline-block h-3 w-3 rounded-sm bg-amber-600"></span>
                Menunggu Konfirmasi: <strong id="statUnconfirmed">0</strong>
            </span>
            <span class="flex items-center gap-1.5 text-slate-600">
                <span class="inline-block h-3 w-3 rounded-sm" style="background-color:#8b0000;"></span>
                Terkonfirmasi (Terkunci): <strong id="statConfirmed">0</strong>
            </span>
            <span class="flex items-center gap-1.5 text-slate-600">
                <span class="inline-block h-3 w-3 rounded-sm" style="background-color:#64748b;"></span>
                Maintenance: <strong id="statMaintenance">0</strong>
            </span>
        </div>

        <div class="rounded bg-red-50 px-2.5 py-1 font-semibold text-red-600" id="scheduleSummaryBadge">
            Jadwal Aktif
        </div>
    </div>
</section>

<!-- Area Kanvas Denah Meja -->
<section class="floorplan-scroll">
    <div class="map-wrapper">
        <div
            id="mapContainer"
            data-mode="{{ $mode }}"
            data-availability-url="{{ route('fasilitas.availability') }}"
            class="relative w-[820px]"
        >

            <div id="upperRoomBox" class="relative h-[690px] w-full border border-slate-300 bg-white">
                <div
                    id="floor2SmokingBg"
                    class="pointer-events-none absolute inset-y-0 left-0 hidden w-1/2 border-r-2 border-dashed border-orange-700/70"
                    style="background-color: #fff2f0;"
                ></div>

                <div id="floor2ZoneBadges" class="pointer-events-none absolute left-0 right-0 top-5 z-10 hidden justify-around px-16">
                    <span class="rounded-md px-4 py-1.5 text-xs font-semibold tracking-wide" style="background-color: #fadbd5; color: #b7412c;">
                        SMOKING INDOOR
                    </span>
                    <span class="rounded-md px-4 py-1.5 text-xs font-semibold tracking-wide" style="background-color: #eef1ff; color: #3949ab;">
                        NON-SMOKING INDOOR
                    </span>
                </div>

                <div class="relative z-10 flex h-full justify-between px-6 pb-6 pt-6">
                    <div id="leftWallCol" class="flex flex-col justify-between py-1"></div>
                    <div id="midLeftCol" class="flex flex-col justify-around py-6"></div>
                    <div id="midRightCol" class="flex flex-col justify-around py-6"></div>
                    <div id="rightWallCol" class="flex flex-col justify-between py-1"></div>
                </div>

                <div class="absolute -bottom-3 left-1/2 z-20 -translate-x-1/2 border border-slate-200 bg-white px-14 py-0.5 text-xs font-bold text-slate-800 shadow-xs">
                    Pintu
                </div>
            </div>

            <div class="flex">
                <div
                    id="lowerLeftWing"
                    class="relative flex h-[280px] w-[245px] items-center justify-center border-b border-l border-r border-slate-300 bg-white"
                >
                    <div id="lowerWingDesks"></div>
                </div>

                <div class="flex flex-1 items-end justify-end pb-2 pl-8 pt-6">
                    <div class="w-56 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p id="switchFloorTitle" class="text-center text-xs font-medium text-slate-500">
                            Lihat Denah Lantai 2
                        </p>

                        <button
                            type="button"
                            id="btnSwitchFloorCard"
                            onclick="toggleFloor()"
                            class="mt-2.5 flex w-full items-center justify-center gap-2 rounded-lg border border-slate-300 bg-slate-50 py-2.5 text-xs font-bold text-slate-800 transition hover:border-red-600 hover:bg-red-50 hover:text-red-600"
                        >
                            <i class="fa-regular fa-map"></i>
                            <span id="switchFloorBtnText">Denah Lantai 2</span>
                        </button>

                        <hr class="my-4 border-slate-100">

                        <p class="mb-3 text-center text-xs font-medium text-slate-500">Petunjuk</p>

                        <div class="space-y-2.5 text-xs font-semibold text-slate-800">
                            <div class="flex items-center gap-3">
                                <span class="h-6 w-7 rounded" style="background-color: #058761;"></span>
                                <span>Tersedia</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="h-6 w-7 rounded bg-amber-600"></span>
                                <span>Belum Konfirmasi</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="h-6 w-7 rounded" style="background-color: #8b0000;"></span>
                                <span>Tidak Tersedia</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="h-6 w-7 rounded" style="background-color: #64748b;"></span>
                                <span>Maintenance</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>
