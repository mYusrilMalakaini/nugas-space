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

filterDate.value = todayStr;
filterDate.min = todayStr;

let currentFloor = 1;
let selectedUnitId = null;
let toastTimer;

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

// Sumber data reservasi bersama & status/tarif unit dari Admin Dashboard
const STORAGE_KEY = "UrbanSpaceTransactions";
const ADMIN_SPACES_KEY = "Urban_admin_spaces_v3";

function getAdminSpacesMap() {
    try {
        const list = JSON.parse(localStorage.getItem(ADMIN_SPACES_KEY) || "[]");
        const map = {};
        if (Array.isArray(list)) {
            list.forEach(function(item) {
                if (item && item.unitId) {
                    map[String(item.unitId).toUpperCase()] = item;
                }
            });
        }
        return map;
    } catch (error) {
        return {};
    }
}

function getAdminUnit(unitId) {
    const map = getAdminSpacesMap();
    return map[String(unitId).toUpperCase()] || null;
}

function isMeetingRoom(unitId) {
    return String(unitId).toUpperCase().startsWith("MR-");
}

function getUnitDisplayName(unitId) {
    const normalized = String(unitId).toUpperCase();
    if (normalized === "MR-1") return "Meeting Room 1 (MR-1)";
    if (normalized === "MR-2") return "Meeting Room 2 (MR-2)";
    if (normalized === "MR-3") return "Meeting Room 3 (MR-3)";
    return "Meja #" + unitId;
}

function getUnitRate(unitId) {
    const adminUnit = getAdminUnit(unitId);
    if (adminUnit && Number(adminUnit.price) > 0) {
        return Number(adminUnit.price);
    }
    return isMeetingRoom(unitId) ? 40000 : 15000;
}

function getReservationsDB() {
    try {
        const transactions = JSON.parse(localStorage.getItem(STORAGE_KEY) || "[]");

        return transactions
            .filter(function(item) {
                return item.unitId && item.status !== "Dibatalkan";
            })
            .map(function(item) {
                const startHour = Number(String(item.time || "00:00").split(":")[0]);
                return {
                    unitId: String(item.unitId).toUpperCase(),
                    date: item.date,
                    startHour: startHour,
                    endHour: startHour + Number(item.duration || 0),
                    holder: item.name || "Pemesan",
                    status: item.status === "Terverifikasi" ? "confirmed" : "unconfirmed"
                };
            });
    } catch (error) {
        console.error("Gagal membaca data reservasi:", error);
        return [];
    }
}

function formatHour(h) {
    return String(h).padStart(2, "0") + ":00";
}

function isOverlap(startA, endA, startB, endB) {
    return startA < endB && endA > startB;
}

// Menentukan informasi zona dari kode unit
function getDeskZoneInfo(unitId) {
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

// Mengecek ketersediaan suatu unit pada tanggal & jam terpilih (termasuk status Maintenance/Occupied dari Admin)
function getDeskStatus(unitId, dateVal, reqStart, reqEnd) {
    const normalizedId = String(unitId).toUpperCase();
    const adminUnit = getAdminUnit(normalizedId);

    if (adminUnit && adminUnit.status === "maintenance") {
        return { state: "maintenance", record: null };
    }

    if (adminUnit && adminUnit.status === "occupied") {
        return {
            state: "confirmed",
            record: {
                holder: "Ditutup / Terisi (Admin)",
                startHour: OPEN_HOUR,
                endHour: CLOSE_HOUR
            }
        };
    }

    const conflicts = getReservationsDB().filter(function(r) {
        return (
            r.unitId === normalizedId &&
            r.date === dateVal &&
            isOverlap(reqStart, reqEnd, r.startHour, r.endHour)
        );
    });

    const confirmedConflict = conflicts.find(function(c) {
        return c.status === "confirmed";
    });
    if (confirmedConflict) {
        return { state: "confirmed", record: confirmedConflict };
    }

    const unconfirmedConflict = conflicts.find(function(c) {
        return c.status === "unconfirmed";
    });
    if (unconfirmedConflict) {
        return { state: "unconfirmed", record: unconfirmedConflict };
    }

    return { state: "available", record: null };
}

// Membuat class warna dan atribut tombol unit berdasarkan statusnya
function getDeskButtonMeta(unitId) {
    const dateVal = filterDate.value;
    const startHour = parseInt(filterTime.value, 10);
    const endHour = startHour + parseInt(filterDuration.value, 10);
    const statusObj = getDeskStatus(unitId, dateVal, startHour, endHour);
    const label = getUnitDisplayName(unitId);

    let colorClass = "desk-available";
    let titleText = label + " - Tersedia" + (isAdminMode ? " (Klik untuk detail)" : " (Klik untuk pesan)");

    if (statusObj.state === "maintenance") {
        colorClass = "desk-maintenance";
        titleText = label + " - Sedang Maintenance / Perbaikan";
    } else if (statusObj.state === "unconfirmed") {
        colorClass = "desk-unconfirmed";
        titleText = label + " - Sedang menunggu konfirmasi oleh " + statusObj.record.holder;
    } else if (statusObj.state === "confirmed") {
        colorClass = "desk-confirmed";
        titleText = label + " - Tidak Tersedia / Terkonfirmasi oleh " + statusObj.record.holder;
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
            title="${meta.titleText}"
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
                title="${meta.titleText}"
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
    return `
        <button
            type="button"
            id="desk-btn-${room.id}"
            onclick="handleDeskClick('${room.id}')"
            title="${meta.titleText}"
            class="desk-btn ${meta.colorClass} h-[86px] w-[46px]"
        >
            <span class="rot-right whitespace-nowrap text-xs">${room.shortLabel}</span>
        </button>
        <span class="meeting-room-label">${room.name}</span>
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

// Render seluruh denah sesuai lantai yang aktif
function renderFloorPlan() {
    const layout = floorLayouts[currentFloor];
    const dateVal = filterDate.value;
    const startHour = parseInt(filterTime.value, 10);
    const endHour = startHour + parseInt(filterDuration.value, 10);

    // Update Jadwal Badge (jam operasional 08.00 - 17.00 WIB)
    const scheduleBadge = document.getElementById("scheduleSummaryBadge");
    if (endHour > CLOSE_HOUR) {
        scheduleBadge.textContent =
            dateVal + " • " + formatHour(startHour) + " - " + formatHour(endHour) + " WIB (Melewati 17:00)";
        scheduleBadge.className = "rounded bg-amber-100 px-2.5 py-1 font-semibold text-amber-800";
    } else {
        scheduleBadge.textContent =
            dateVal + " • " + formatHour(startHour) + " - " + formatHour(endHour) + " WIB";
        scheduleBadge.className = "rounded bg-red-50 px-2.5 py-1 font-semibold text-red-600";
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
        const st = getDeskStatus(unitId, dateVal, startHour, endHour).state;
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
    const statusObj = getDeskStatus(unitId, dateVal, startHour, endHour);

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
        showToast(
            label + " sudah terverifikasi oleh " +
            statusObj.record.holder + ". Silakan pilih unit lain."
        );
        return;
    }

    if (statusObj.state === "unconfirmed") {
        showToast(
            label + " sedang menunggu pembayaran/verifikasi. Silakan pilih unit lain."
        );
        return;
    }

    selectedUnitId = String(unitId).toUpperCase();
    openBookingModal(selectedUnitId);
};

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

    const statusBadge = document.getElementById("adminModalStatus");
    statusBadge.textContent = statusLabelMap[statusObj.state] || "Tersedia";
    statusBadge.className = "inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-bold " +
        (statusClassMap[statusObj.state] || statusClassMap.available);

    const holderBox = document.getElementById("adminModalBookingDetail");
    if (statusObj.state === "maintenance") {
        holderBox.textContent = "Unit sedang dinonaktifkan (Maintenance) dari Dashboard Admin.";
    } else if (statusObj.record) {
        holderBox.textContent =
            "Dipesan oleh " + statusObj.record.holder + " (" +
            formatHour(statusObj.record.startHour) + " - " + formatHour(statusObj.record.endHour) + " WIB)";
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

        const pendingBooking = {
            unitId: String(selectedUnitId),
            name: nameVal,
            date: dateVal,
            time: String(startHour).padStart(2, "0") + ":00",
            duration: duration,
            spaceKey: isMeetingRoom(selectedUnitId) ? "meeting" : "individual",
            customPrice: getUnitRate(selectedUnitId)
        };

        sessionStorage.setItem("UrbanPendingBooking", JSON.stringify(pendingBooking));
        window.location.href = "/reservasi";
    });
}

// Fitur Cari Unit Cepat (1 - 85 atau MR-1 - MR-3)
document.getElementById("btnFindDesk").addEventListener("click", function() {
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
        renderFloorPlan();
        showToast("Ketersediaan denah berhasil diperbarui!");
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

// Render ulang setiap kali tanggal/jam/durasi diubah
filterDate.addEventListener("change", renderFloorPlan);
filterTime.addEventListener("change", renderFloorPlan);
filterDuration.addEventListener("change", renderFloorPlan);

// Inisialisasi awal
renderFloorPlan();

window.addEventListener("storage", function(event) {
    if (event.key === STORAGE_KEY || event.key === ADMIN_SPACES_KEY || event.key === null) {
        renderFloorPlan();
    }
});
