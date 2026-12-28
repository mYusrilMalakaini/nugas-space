const nowForDate = new Date();
const todayStr = new Date(nowForDate.getTime() - nowForDate.getTimezoneOffset() * 60000).toISOString().split("T")[0];
const filterDate = document.getElementById("filterDate");
const filterTime = document.getElementById("filterTime");
const filterDuration = document.getElementById("filterDuration");
const searchDeskInput = document.getElementById("searchDeskNumber");
const mapContainer = document.getElementById("mapContainer");
const isAdminMode = mapContainer && mapContainer.dataset.mode === "admin";

const OPEN_HOUR = 8;
const CLOSE_HOUR = 17;
const AVAILABILITY_ENDPOINT =
    (mapContainer && mapContainer.dataset.availabilityUrl) || "/fasilitas/availability";

if (!filterDate.value) {
    filterDate.value = todayStr;
}
if (!filterDate.min) {
    filterDate.min = todayStr;
}

let currentFloor = 1;
let selectedUnitId = null;
let toastTimer;
let latestRequestId = 0;

// Cache data 88 unit terbaru dari endpoint /fasilitas/availability (key: unit_id uppercase)
let spacesMap = {};

// Struktur Tata Letak Nomor Meja & Meeting Room
// Lantai 1: Meja 1 - 39 (Individual Desk) + Meeting Room MR-1, MR-2, MR-3
// Lantai 2: Meja 40 - 85 (Non-Smoking 40 - 62, Smoking 63 - 85)
const floorLayouts = {
    1: {
        leftWall: [33, 34, 35, 36, 37, 38, 39],
        midLeftClusters: [
            [[32, 31], [29, 30]],
            [[28, 27], [25, 26]],
            [[24, 23], [21, 22]],
            [[19, 20], [18, 17]]
        ],
        midRightClusters: [
            [[1, 2], [3, 4]],
            [[5, 6], [7, 8]],
            [[9, 10], [11, 12]],
            [[13, 14], [15, 16]]
        ],
        rightWall: [],
        rightMeetingRooms: [
            { id: "MR-1", shortLabel: "MR 1", name: "Meeting Room 1" },
            { id: "MR-2", shortLabel: "MR 2", name: "Meeting Room 2" }
        ],
        lowerMeetingRoom: { id: "MR-3", shortLabel: "MR 3", name: "Meeting Room 3" }
    },
    2: {
        leftWall: [79, 80, 81, 82, 83, 84, 85],
        midLeftClusters: [
            [[78, 77], [75, 76]],
            [[74, 73], [71, 72]],
            [[70, 69], [67, 68]],
            [[65, 66], [64, 63]]
        ],
        midRightClusters: [
            [[47, 48], [49, 50]],
            [[51, 52], [53, 54]],
            [[55, 56], [57, 58]],
            [[59, 60], [61, 62]]
        ],
        rightWall: [46, 45, 44, 43, 42, 41, 40],
        rightMeetingRooms: [],
        lowerMeetingRoom: null
    }
};

function normalizeUnitId(unitId) {
    return String(unitId).toUpperCase();
}

function escapeHtml(value) {
    return String(value ?? "").replace(/[&<>"']/g, function (ch) {
        return {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        }[ch];
    });
}

function getSpaceData(unitId) {
    return spacesMap[normalizeUnitId(unitId)] || null;
}

function isMeetingRoom(unitId) {
    const space = getSpaceData(unitId);
    if (space && space.category) {
        return space.category === "Meeting Room";
    }
    return normalizeUnitId(unitId).startsWith("MR-");
}

function getUnitDisplayName(unitId) {
    const normalized = normalizeUnitId(unitId);
    const space = getSpaceData(normalized);

    if (space && space.name) {
        return isMeetingRoom(normalized) ? `${space.name} (${space.code})` : space.name;
    }

    if (normalized === "MR-1") return "Meeting Room 1 (MR-1)";
    if (normalized === "MR-2") return "Meeting Room 2 (MR-2)";
    if (normalized === "MR-3") return "Meeting Room 3 (MR-3)";
    return "Meja #" + unitId;
}

function getUnitRate(unitId) {
    const space = getSpaceData(unitId);
    if (space && Number(space.price) > 0) {
        return Number(space.price);
    }
    return isMeetingRoom(unitId) ? 40000 : 15000;
}

function formatHour(h) {
    return String(h).padStart(2, "0") + ":00";
}

function getDeskZoneInfo(unitId) {
    const space = getSpaceData(unitId);
    if (space && space.floor) {
        return isMeetingRoom(unitId)
            ? `${space.floor} • Meeting Room`
            : space.floor;
    }

    if (isMeetingRoom(unitId)) {
        return "Lantai 1 • Meeting Room";
    }
    const num = Number(unitId);
    if (num >= 1 && num <= 39) {
        return "Lantai 1 • Non-Smoking Indoor";
    }
    if (num >= 63 && num <= 85) {
        return "Lantai 2 • Smoking Indoor";
    }
    return "Lantai 2 • Non-Smoking Indoor";
}

// Mengambil status efektif unit dari respons backend (/fasilitas/availability)
function getDeskStatus(unitId) {
    const space = getSpaceData(unitId);

    if (!space) {
        return { state: "available", record: null, space: null };
    }

    if (space.effective_status === "maintenance") {
        return { state: "maintenance", record: null, space: space };
    }

    if (space.effective_status === "occupied") {
        if (space.active_booking) {
            return {
                state: "confirmed",
                record: {
                    bookingCode: space.active_booking.booking_code || null,
                    holder: space.active_booking.customer_name || (isAdminMode ? "Pemesan" : "Pengguna lain"),
                    startTime: space.active_booking.start_time,
                    endTime: space.active_booking.end_time
                },
                space: space
            };
        }

        return {
            state: "confirmed",
            record: {
                bookingCode: null,
                holder: isAdminMode ? "Ditutup / Terisi (Admin)" : "Tidak tersedia",
                startTime: formatHour(OPEN_HOUR),
                endTime: formatHour(CLOSE_HOUR)
            },
            space: space
        };
    }

    if (space.effective_status === "pending") {
        return {
            state: "unconfirmed",
            record: space.active_booking
                ? {
                      bookingCode: space.active_booking.booking_code || null,
                      holder: space.active_booking.customer_name || (isAdminMode ? "Pemesan" : "Pengguna lain (dirahasiakan)"),
                      startTime: space.active_booking.start_time,
                      endTime: space.active_booking.end_time
                  }
                : {
                      bookingCode: null,
                      holder: "Pengguna lain (dirahasiakan)",
                      startTime: formatHour(parseInt(filterTime.value, 10)),
                      endTime: formatHour(parseInt(filterTime.value, 10) + parseInt(filterDuration.value, 10))
                  },
            space: space
        };
    }

    return { state: "available", record: null, space: space };
}

// Membuat class warna dan atribut tombol unit berdasarkan statusnya
function getDeskButtonMeta(unitId) {
    const statusObj = getDeskStatus(unitId);
    const label = getUnitDisplayName(unitId);

    let colorClass = "desk-available";
    let titleText = label + " - Tersedia" + (isAdminMode ? " (Klik untuk detail)" : " (Klik untuk pesan)");

    if (statusObj.state === "maintenance") {
        colorClass = "desk-maintenance";
        titleText = label + " - Sedang Maintenance / Perbaikan";
    } else if (statusObj.state === "unconfirmed") {
        colorClass = "desk-unconfirmed";
        titleText = isAdminMode
            ? label + " - Sedang menunggu konfirmasi oleh " + statusObj.record.holder
            : label + " - Sedang dipesan sementara (menunggu konfirmasi)";
    } else if (statusObj.state === "confirmed") {
        colorClass = "desk-confirmed";
        titleText = isAdminMode
            ? label + " - Tidak Tersedia / Terkonfirmasi oleh " + statusObj.record.holder
            : label + " - Tidak Tersedia pada jadwal ini";
    }

    return {
        colorClass: colorClass,
        titleText: titleText,
        state: statusObj.state
    };
}

// Komponen HTML Meja Vertikal (Dinding Kiri / Dinding Kanan)
function createSideWallDeskHTML(deskNum, side) {
    const meta = getDeskButtonMeta(deskNum);
    const rotClass = side === "left" ? "rot-left" : "rot-right";

    const buttonHTML = `
        <button
            type="button"
            id="desk-btn-${deskNum}"
            onclick="handleDeskClick('${deskNum}')"
            title="${escapeHtml(meta.titleText)}"
            class="desk-btn ${meta.colorClass} h-[74px] w-[42px]"
        >
            <span class="${rotClass}">${deskNum}</span>
        </button>
    `;

    if (side === "left") {
        return `
            <div class="flex items-center gap-1.5">
                ${buttonHTML}
                <div class="chair-pill-v"></div>
            </div>
        `;
    }
    return `
        <div class="flex items-center gap-1.5">
            <div class="chair-pill-v"></div>
            ${buttonHTML}
        </div>
    `;
}

// Komponen HTML Kelompok 4 Meja Horizontal (Area Tengah)
function createQuadClusterHTML(quadArray) {
    const topRow = quadArray[0];
    const bottomRow = quadArray[1];

    function renderHorizontalDesk(num, chairPosition) {
        const meta = getDeskButtonMeta(num);
        const chairDiv = `<div class="chair-pill-h"></div>`;
        const btnDiv = `
            <button
                type="button"
                id="desk-btn-${num}"
                onclick="handleDeskClick('${num}')"
                title="${escapeHtml(meta.titleText)}"
                class="desk-btn ${meta.colorClass} h-[42px] w-[84px]"
            >
                ${num}
            </button>
        `;

        return `
            <div class="flex flex-col items-center gap-1.5">
                ${chairPosition === "top" ? chairDiv + btnDiv : btnDiv + chairDiv}
            </div>
        `;
    }

    return `
        <div class="flex flex-col gap-1.5">
            <div class="flex gap-1.5">
                ${renderHorizontalDesk(topRow[0], "top")}
                ${renderHorizontalDesk(topRow[1], "top")}
            </div>
            <div class="flex gap-1.5">
                ${renderHorizontalDesk(bottomRow[0], "bottom")}
                ${renderHorizontalDesk(bottomRow[1], "bottom")}
            </div>
        </div>
    `;
}

// Komponen HTML Tombol Meeting Room Vertikal (Lantai 1 Kanan & Kiri Bawah)
function createMeetingRoomButtonHTML(room) {
    const meta = getDeskButtonMeta(room.id);
    const space = getSpaceData(room.id);
    const displayName = space && space.name ? space.name : room.name;

    return `
        <button
            type="button"
            id="desk-btn-${room.id}"
            onclick="handleDeskClick('${room.id}')"
            title="${escapeHtml(meta.titleText)}"
            class="desk-btn ${meta.colorClass} h-[86px] w-[46px]"
        >
            <span class="rot-right whitespace-nowrap text-xs">${escapeHtml(room.shortLabel)}</span>
        </button>
        <span class="meeting-room-label">${escapeHtml(displayName)}</span>
    `;
}

function createRightMeetingRoomsHTML(rooms) {
    return rooms.map(function(room) {
        return `
            <div class="meeting-room-box">
                ${createMeetingRoomButtonHTML(room)}
            </div>
        `;
    }).join("");
}

function createLowerMeetingRoomHTML(room) {
    if (!room) return "";
    return `
        <div class="flex flex-col items-center justify-center gap-2">
            ${createMeetingRoomButtonHTML(room)}
        </div>
    `;
}

// Ambil ketersediaan terbaru 88 unit dari backend lalu render denah
async function fetchAvailabilityAndRender(showSuccessToast = false) {
    const requestId = ++latestRequestId;
    const dateVal = filterDate.value || todayStr;
    const startHour = parseInt(filterTime.value, 10) || OPEN_HOUR;
    const duration = parseInt(filterDuration.value, 10) || 1;
    const startTimeStr = formatHour(startHour);

    const params = new URLSearchParams({
        date: dateVal,
        start_time: startTimeStr,
        duration: String(duration)
    });

    try {
        const response = await fetch(`${AVAILABILITY_ENDPOINT}?${params.toString()}`, {
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest"
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const payload = await response.json();

        // Abaikan respons lama jika ada request yang lebih baru
        if (requestId !== latestRequestId) return;

        const nextMap = {};
        if (Array.isArray(payload.spaces)) {
            payload.spaces.forEach(function(space) {
                nextMap[normalizeUnitId(space.unit_id)] = space;
            });
        }
        spacesMap = nextMap;

        renderFloorPlan();

        if (showSuccessToast) {
            showToast("Ketersediaan denah berhasil diperbarui dari server!");
        }
    } catch (error) {
        console.error("Gagal mengambil ketersediaan denah:", error);
        if (requestId === latestRequestId) {
            renderFloorPlan();
            showToast("Gagal memuat ketersediaan terbaru dari server.");
        }
    }
}

// Render seluruh denah sesuai lantai yang aktif
function renderFloorPlan() {
    const layout = floorLayouts[currentFloor];
    const dateVal = filterDate.value;
    const startHour = parseInt(filterTime.value, 10);
    const endHour = startHour + parseInt(filterDuration.value, 10);

    // Update Jadwal Badge (jam operasional 08.00 - 17.00 WIB)
    const scheduleBadge = document.getElementById("scheduleSummaryBadge");
    if (scheduleBadge) {
        if (endHour > CLOSE_HOUR) {
            scheduleBadge.textContent =
                dateVal + " • " + formatHour(startHour) + " - " + formatHour(endHour) + " WIB (Melewati 17:00)";
            scheduleBadge.className = "rounded bg-amber-100 px-2.5 py-1 font-semibold text-amber-800";
        } else {
            scheduleBadge.textContent =
                dateVal + " • " + formatHour(startHour) + " - " + formatHour(endHour) + " WIB";
            scheduleBadge.className = "rounded bg-red-50 px-2.5 py-1 font-semibold text-red-600";
        }
    }

    // Atur tampilan khusus Lantai 1 vs Lantai 2
    const floor2SmokingBg = document.getElementById("floor2SmokingBg");
    const floor2ZoneBadges = document.getElementById("floor2ZoneBadges");
    const lowerLeftWing = document.getElementById("lowerLeftWing");
    const rightWallCol = document.getElementById("rightWallCol");

    if (currentFloor === 2) {
        floor2SmokingBg.classList.remove("hidden");
        floor2ZoneBadges.classList.remove("hidden");
        floor2ZoneBadges.classList.add("flex");
        lowerLeftWing.classList.add("hidden");
        lowerLeftWing.classList.remove("flex");
        rightWallCol.className = "flex flex-col justify-between py-1";
    } else {
        floor2SmokingBg.classList.add("hidden");
        floor2ZoneBadges.classList.add("hidden");
        floor2ZoneBadges.classList.remove("flex");
        lowerLeftWing.classList.remove("hidden");
        lowerLeftWing.classList.add("flex");
        rightWallCol.className = "meeting-room-col";
    }

    // Render ke-4 kolom utama + ruang bawah
    document.getElementById("leftWallCol").innerHTML = layout.leftWall
        .map(function(n) { return createSideWallDeskHTML(n, "left"); })
        .join("");

    document.getElementById("midLeftCol").innerHTML = layout.midLeftClusters
        .map(function(cluster) { return createQuadClusterHTML(cluster); })
        .join("");

    document.getElementById("midRightCol").innerHTML = layout.midRightClusters
        .map(function(cluster) { return createQuadClusterHTML(cluster); })
        .join("");

    if (currentFloor === 1) {
        rightWallCol.innerHTML = createRightMeetingRoomsHTML(layout.rightMeetingRooms);
    } else {
        rightWallCol.innerHTML = layout.rightWall
            .map(function(n) { return createSideWallDeskHTML(n, "right"); })
            .join("");
    }

    document.getElementById("lowerWingDesks").innerHTML =
        createLowerMeetingRoomHTML(layout.lowerMeetingRoom);

    // Hitung Statistik Ketersediaan di Lantai Ini
    const floorUnits = [];
    if (currentFloor === 1) {
        for (let d = 1; d <= 39; d++) floorUnits.push(String(d));
        floorUnits.push("MR-1", "MR-2", "MR-3");
    } else {
        for (let d = 40; d <= 85; d++) floorUnits.push(String(d));
    }

    let availCount = 0;
    let unconfCount = 0;
    let confCount = 0;
    let maintCount = 0;

    floorUnits.forEach(function(unitId) {
        const st = getDeskStatus(unitId).state;
        if (st === "available") availCount++;
        else if (st === "unconfirmed") unconfCount++;
        else if (st === "maintenance") maintCount++;
        else confCount++;
    });

    document.getElementById("activeFloorLabel").textContent =
        currentFloor === 1
            ? "Menampilkan: Denah Lantai 1 (Meja 1 - 39 & Meeting Room 1 - 3)"
            : "Menampilkan: Denah Lantai 2 (Meja 40 - 85)";
    document.getElementById("statAvailable").textContent = availCount;
    document.getElementById("statUnconfirmed").textContent = unconfCount;
    document.getElementById("statConfirmed").textContent = confCount;
    const maintEl = document.getElementById("statMaintenance");
    if (maintEl) maintEl.textContent = maintCount;

    // Update teks tombol switch lantai di pojok kanan bawah
    const targetFloor = currentFloor === 1 ? 2 : 1;
    document.getElementById("switchFloorTitle").textContent = "Lihat Denah Lantai " + targetFloor;
    document.getElementById("switchFloorBtnText").textContent = "Denah Lantai " + targetFloor;
}

// Fungsi Ganti Lantai
window.switchFloor = function(floorNum) {
    currentFloor = floorNum;
    renderFloorPlan();
};

window.toggleFloor = function() {
    currentFloor = currentFloor === 1 ? 2 : 1;
    renderFloorPlan();
    showToast("Beralih ke tampilan Denah Lantai " + currentFloor);
};

// Ketika salah satu meja atau meeting room pada denah diklik
window.handleDeskClick = function(unitId) {
    const dateVal = filterDate.value;
    const startHour = parseInt(filterTime.value, 10);
    const duration = parseInt(filterDuration.value, 10);
    const endHour = startHour + duration;
    const statusObj = getDeskStatus(unitId);

    // Mode Admin: tampilkan modal detail status unit tanpa mengarahkan ke checkout pelanggan
    if (isAdminMode) {
        openAdminUnitModal(unitId, statusObj, dateVal, startHour, endHour);
        return;
    }

    if (startHour < OPEN_HOUR || endHour > CLOSE_HOUR) {
        showToast("Jam operasional hanya 08.00 - 17.00 WIB. Sesuaikan jam mulai atau durasi.");
        return;
    }

    const label = getUnitDisplayName(unitId);

    if (statusObj.state === "maintenance") {
        showToast(label + " sedang dalam perbaikan (Maintenance). Silakan pilih unit lain.");
        return;
    }

    if (statusObj.state === "confirmed") {
        showToast(label + " sudah terpesan pada jadwal ini. Silakan pilih unit lain.");
        return;
    }

    if (statusObj.state === "unconfirmed") {
        openWarnModal(unitId, statusObj);
        return;
    }

    selectedUnitId = normalizeUnitId(unitId);
    openBookingModal(selectedUnitId);
};

function openWarnModal(unitId, statusObj) {
    const warnModal = document.getElementById("doubleBookingModal");
    const label = getUnitDisplayName(unitId);

    if (!warnModal) {
        showToast(label + " sedang menunggu pembayaran/verifikasi. Silakan pilih unit lain.");
        return;
    }

    document.getElementById("warnDeskTitle").textContent = label;
    document.getElementById("warnHolder").textContent = statusObj.record ? statusObj.record.holder : "-";
    document.getElementById("warnTime").textContent = statusObj.record
        ? `${statusObj.record.startTime} - ${statusObj.record.endTime} WIB`
        : "-";

    warnModal.classList.remove("hidden");
    warnModal.classList.add("flex");
}

function openAdminUnitModal(unitId, statusObj, dateVal, startHour, endHour) {
    const modal = document.getElementById("adminUnitDetailModal");
    if (!modal) return;

    const rate = getUnitRate(unitId);
    const statusLabelMap = {
        available: "Tersedia",
        unconfirmed: "Belum Konfirmasi",
        confirmed: "Terkonfirmasi (Terkunci)",
        maintenance: "Maintenance (Nonaktif)"
    };
    const statusClassMap = {
        available: "bg-emerald-50 text-emerald-700 border-emerald-200",
        unconfirmed: "bg-amber-50 text-amber-700 border-amber-200",
        confirmed: "bg-red-50 text-red-700 border-red-200",
        maintenance: "bg-slate-100 text-slate-700 border-slate-300"
    };

    document.getElementById("adminModalZone").textContent = getDeskZoneInfo(unitId);
    document.getElementById("adminModalHeading").textContent = getUnitDisplayName(unitId);
    document.getElementById("adminModalCategory").textContent = isMeetingRoom(unitId) ? "Meeting Room" : "Individual Desk";
    document.getElementById("adminModalRate").textContent = "IDR " + rate.toLocaleString("id-ID") + " / jam";
    document.getElementById("adminModalSchedule").textContent =
        dateVal + " | " + formatHour(startHour) + " - " + formatHour(endHour) + " WIB";

    const facilitiesEl = document.getElementById("adminModalFacilities");
    if (facilitiesEl) {
        const space = getSpaceData(unitId);
        facilitiesEl.textContent = (space && space.facilities) ? space.facilities : "-";
    }

    const statusBadge = document.getElementById("adminModalStatus");
    statusBadge.textContent = statusLabelMap[statusObj.state] || "Tersedia";
    statusBadge.className = "inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold " +
        (statusClassMap[statusObj.state] || statusClassMap.available);

    const holderBox = document.getElementById("adminModalBookingDetail");
    if (statusObj.state === "maintenance") {
        holderBox.textContent = "Unit sedang dinonaktifkan (Maintenance) dari Dashboard Admin.";
    } else if (statusObj.record) {
        const bookingCodeInfo = statusObj.record.bookingCode ? ` [${statusObj.record.bookingCode}]` : "";
        holderBox.textContent =
            "Dipesan oleh " + statusObj.record.holder + bookingCodeInfo + " (" +
            statusObj.record.startTime + " - " + statusObj.record.endTime + " WIB)";
    } else {
        holderBox.textContent = "Belum ada reservasi pada rentang waktu ini.";
    }

    modal.classList.remove("hidden");
    modal.classList.add("flex");
}

function closeAdminUnitModal() {
    const modal = document.getElementById("adminUnitDetailModal");
    if (!modal) return;
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

function openBookingModal(unitId) {
    const bookModal = document.getElementById("bookingModal");
    if (!bookModal) return;

    const dateVal = filterDate.value;
    const startHour = parseInt(filterTime.value, 10);
    const duration = parseInt(filterDuration.value, 10);
    const endHour = startHour + duration;
    const rate = getUnitRate(unitId);
    const totalCost = rate * duration;
    const label = getUnitDisplayName(unitId);

    document.getElementById("modalZoneBadge").textContent = getDeskZoneInfo(unitId);
    document.getElementById("modalDeskHeading").textContent = "Reservasi " + label;
    document.getElementById("summaryDeskInfo").textContent = label + " (" + getDeskZoneInfo(unitId) + ")";
    document.getElementById("summaryDateTime").textContent =
        dateVal + " | " + formatHour(startHour) + " - " + formatHour(endHour) + " WIB";

    const rateLabelEl = document.getElementById("summaryRateLabel");
    if (rateLabelEl) {
        rateLabelEl.textContent = "Total Biaya (IDR " + rate.toLocaleString("id-ID") + "/jam):";
    }
    document.getElementById("summaryCost").textContent =
        "IDR " + totalCost.toLocaleString("id-ID");

    bookModal.classList.remove("hidden");
    bookModal.classList.add("flex");
}

function closeWarnModal() {
    const warnModal = document.getElementById("doubleBookingModal");
    if (!warnModal) return;
    warnModal.classList.add("hidden");
    warnModal.classList.remove("flex");
}

function closeBookModal() {
    const bookModal = document.getElementById("bookingModal");
    if (!bookModal) return;
    bookModal.classList.add("hidden");
    bookModal.classList.remove("flex");
    const form = document.getElementById("bookingForm");
    if (form) form.reset();
}

const closeWarnBtn = document.getElementById("closeWarnModal");
const cancelWarnBtn = document.getElementById("btnCancelWarn");
if (closeWarnBtn) closeWarnBtn.addEventListener("click", closeWarnModal);
if (cancelWarnBtn) cancelWarnBtn.addEventListener("click", closeWarnModal);

const closeBookBtn = document.getElementById("closeBookModal");
const cancelBookBtn = document.getElementById("btnCancelBook");
if (closeBookBtn) closeBookBtn.addEventListener("click", closeBookModal);
if (cancelBookBtn) cancelBookBtn.addEventListener("click", closeBookModal);

const closeAdminModalBtn = document.getElementById("closeAdminUnitModal");
const btnCloseAdminModal = document.getElementById("btnCloseAdminUnitModal");
if (closeAdminModalBtn) closeAdminModalBtn.addEventListener("click", closeAdminUnitModal);
if (btnCloseAdminModal) btnCloseAdminModal.addEventListener("click", closeAdminUnitModal);

// Kirim pilihan unit ke halaman Reservasi & Pembayaran (hanya mode customer)
const bookingFormEl = document.getElementById("bookingForm");
if (bookingFormEl) {
    bookingFormEl.addEventListener("submit", function(e) {
        e.preventDefault();

        if (selectedUnitId === null) return;

        const nameVal = document.getElementById("customerName").value.trim();
        if (!nameVal) {
            alert("Mohon masukkan nama pemesan.");
            return;
        }

        const dateVal = filterDate.value;
        const startHour = parseInt(filterTime.value, 10);
        const duration = parseInt(filterDuration.value, 10);

        if (startHour < OPEN_HOUR || startHour + duration > CLOSE_HOUR) {
            alert("Jam operasional hanya 08.00 - 17.00 WIB.");
            return;
        }

        const startTimeStr = formatHour(startHour);
        const space = getSpaceData(selectedUnitId);

        const pendingBooking = {
            spaceId: space ? space.id : null,
            unitId: String(selectedUnitId),
            name: nameVal,
            date: dateVal,
            time: startTimeStr,
            duration: duration,
            spaceKey: isMeetingRoom(selectedUnitId) ? "meeting" : "individual",
            customPrice: getUnitRate(selectedUnitId)
        };

        // Simpan di sessionStorage (kompatibel dengan reservasi.js lama) + teruskan lewat query URL untuk backend Laravel
        sessionStorage.setItem("UrbanPendingBooking", JSON.stringify(pendingBooking));

        const queryParams = new URLSearchParams({
            unit_id: String(selectedUnitId),
            date: dateVal,
            start_time: startTimeStr,
            duration: String(duration),
            name: nameVal
        });
        if (space && space.id) {
            queryParams.set("space_id", String(space.id));
        }

        window.location.href = `/reservasi?${queryParams.toString()}`;
    });
}

// Fitur Cari Unit Cepat (1 - 85 atau MR-1 - MR-3)
const btnFindDesk = document.getElementById("btnFindDesk");
if (btnFindDesk) {
    btnFindDesk.addEventListener("click", function() {
        const raw = searchDeskInput.value.trim().toUpperCase().replace(/\s+/g, "-");
        let targetId = null;
        let targetFloor = null;

        if (/^MR-?[1-3]$/.test(raw)) {
            const mrNum = raw.replace(/\D/g, "");
            targetId = "MR-" + mrNum;
            targetFloor = 1;
        } else {
            const num = parseInt(raw, 10);
            if (num >= 1 && num <= 85) {
                targetId = String(num);
                targetFloor = num <= 39 ? 1 : 2;
            }
        }

        if (!targetId) {
            fetchAvailabilityAndRender(true);
            return;
        }

        if (currentFloor !== targetFloor) {
            currentFloor = targetFloor;
            renderFloorPlan();
        }

        const btnEl = document.getElementById("desk-btn-" + targetId);
        if (btnEl) {
            btnEl.scrollIntoView({ behavior: "smooth", block: "center" });
            btnEl.classList.add("ring-4", "ring-slate-900", "scale-110");
            setTimeout(function() {
                btnEl.classList.remove("ring-4", "ring-slate-900", "scale-110");
            }, 2200);
        }
    });
}

function showToast(message) {
    clearTimeout(toastTimer);
    const toast = document.getElementById("toast");
    if (!toast) return;
    toast.textContent = message;
    toast.classList.remove("hidden");
    toastTimer = setTimeout(function() {
        toast.classList.add("hidden");
    }, 3200);
}

// Ambil ulang data dari server setiap kali tanggal/jam/durasi diubah
filterDate.addEventListener("change", function() { fetchAvailabilityAndRender(false); });
filterTime.addEventListener("change", function() { fetchAvailabilityAndRender(false); });
filterDuration.addEventListener("change", function() { fetchAvailabilityAndRender(false); });

// Refresh otomatis saat tab browser dibuka kembali (sinkron dengan perubahan dari Admin Dashboard)
document.addEventListener("visibilitychange", function() {
    if (document.visibilityState === "visible") {
        fetchAvailabilityAndRender(false);
    }
});

// Inisialisasi awal langsung dari backend Laravel
fetchAvailabilityAndRender(false);