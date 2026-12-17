const STORAGE_KEY = "Urban_admin_spaces_v3";

// Generate 88 unit tetap sesuai denah fisik Urban Space:
// - Lantai 1: Meja 1 - 39 (Individual Desk) + MR-1, MR-2, MR-3 (Meeting Room)
// - Lantai 2: Meja 40 - 62 (Non-Smoking) + Meja 63 - 85 (Smoking Indoor)
function buildDefaultSpaces() {
    const list = [];

    for (let i = 1; i <= 39; i++) {
        let areaLabel = "Tengah Kanan";
        if (i >= 17 && i <= 32) areaLabel = "Tengah Kiri";
        else if (i >= 33) areaLabel = "Dinding Kiri";

        list.push({
            unitId: String(i),
            code: "M-" + String(i).padStart(2, "0"),
            name: "Individual Desk #" + String(i).padStart(2, "0") + " (" + areaLabel + ")",
            category: "Individual Desk",
            floor: "Lantai 1 - Non-Smoking",
            price: 15000,
            status: "available",
            facilities: "Stop Kontak Personal, Kursi Ergonomis, Wi-Fi, AC"
        });
    }

    const meetingRooms = [
        {
            unitId: "MR-1",
            code: "MR-1",
            name: "Meeting Room 1 (Sisi Kanan Atas)",
            facilities: "TV Projector, Whiteboard, AC, Wi-Fi Cepat"
        },
        {
            unitId: "MR-2",
            code: "MR-2",
            name: "Meeting Room 2 (Sisi Kanan Bawah)",
            facilities: "TV Projector, Whiteboard, AC, Stop Kontak"
        },
        {
            unitId: "MR-3",
            code: "MR-3",
            name: "Meeting Room 3 (Ruang Kiri Bawah)",
            facilities: "TV Projector, Whiteboard, Ruang Tertutup, AC"
        }
    ];

    meetingRooms.forEach(function(room) {
        list.push({
            unitId: room.unitId,
            code: room.code,
            name: room.name,
            category: "Meeting Room",
            floor: "Lantai 1 - Non-Smoking",
            price: 40000,
            status: "available",
            facilities: room.facilities
        });
    });

    for (let i = 40; i <= 62; i++) {
        const areaLabel = i <= 46 ? "Dinding Kanan" : "Tengah Kanan";
        list.push({
            unitId: String(i),
            code: "M-" + String(i).padStart(2, "0"),
            name: "Individual Desk #" + String(i).padStart(2, "0") + " (" + areaLabel + ")",
            category: "Individual Desk",
            floor: "Lantai 2 - Non-Smoking",
            price: 15000,
            status: "available",
            facilities: "Stop Kontak Personal, Kursi Ergonomis, Wi-Fi, AC"
        });
    }

    for (let i = 63; i <= 85; i++) {
        const areaLabel = i >= 79 ? "Dinding Kiri" : "Tengah Kiri";
        list.push({
            unitId: String(i),
            code: "M-" + String(i).padStart(2, "0"),
            name: "Individual Desk #" + String(i).padStart(2, "0") + " (" + areaLabel + ")",
            category: "Individual Desk",
            floor: "Lantai 2 - Smoking Indoor",
            price: 15000,
            status: "available",
            facilities: "Exhaust Fan, Stop Kontak Personal, Wi-Fi"
        });
    }

    return list;
}

const defaultSpaces = buildDefaultSpaces();

// Load dari localStorage atau inisialisasi 88 unit tetap
let spacesList = [];
function loadSpaces() {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved) {
        try {
            const parsed = JSON.parse(saved);
            if (Array.isArray(parsed) && parsed.length === defaultSpaces.length) {
                spacesList = parsed;
                return;
            }
        } catch (e) {
            // fallback ke default
        }
    }
    spacesList = defaultSpaces.map(function(item) { return { ...item }; });
    saveSpaces();
}

function saveSpaces() {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(spacesList));
}

// Tampilkan email admin yang login
const loggedEmail = sessionStorage.getItem("UrbanEmail");
if (loggedEmail) {
    document.getElementById("adminEmailDisplay").textContent = loggedEmail;
}

let toastTimer;

function formatRupiah(num) {
    return "IDR " + Number(num).toLocaleString("id-ID");
}

// Render Metrik Kartu Atas, Breakdown Kategori, dan Tabel Inventaris
function renderDashboard() {
    const searchVal = document.getElementById("searchInput").value.trim().toLowerCase();
    const floorFilter = document.getElementById("filterFloor").value;
    const catFilter = document.getElementById("filterCategory").value;
    const statusFilter = document.getElementById("filterStatus").value;

    // 1. Hitung Statistik Keseluruhan
    const totalUnits = spacesList.length;
    let availCount = 0;
    let occCount = 0;
    let maintCount = 0;
    let maxRevenue = 0;

    spacesList.forEach(function(item) {
        maxRevenue += Number(item.price);
        if (item.status === "available") availCount++;
        else if (item.status === "occupied") occCount++;
        else if (item.status === "maintenance") maintCount++;
    });

    const availPct = totalUnits ? Math.round((availCount / totalUnits) * 100) : 0;
    const occPct = totalUnits ? Math.round((occCount / totalUnits) * 100) : 0;
    const maintPct = totalUnits ? Math.round((maintCount / totalUnits) * 100) : 0;

    const categories = ["Individual Desk", "Meeting Room"];

    document.getElementById("sidebarTotalBadge").textContent = totalUnits;
    document.getElementById("metricTotalUnits").textContent = totalUnits + " Unit";
    const totalCatEl = document.getElementById("metricTotalCategories");
    if (totalCatEl) totalCatEl.textContent = categories.length + " Kategori";

    document.getElementById("metricAvailableUnits").textContent = availCount + " Unit";
    document.getElementById("metricAvailablePct").textContent = availPct + "%";

    document.getElementById("metricOccupiedUnits").textContent = occCount + " Unit";
    document.getElementById("metricOccupiedPct").textContent = occPct + "%";

    document.getElementById("metricMaintenanceUnits").textContent = maintCount + " Unit";
    document.getElementById("metricMaintenancePct").textContent = maintPct + "%";

    document.getElementById("metricMaxRevenuePerHour").textContent = formatRupiah(maxRevenue) + " / jam";
    document.getElementById("bubbleAvailPct").textContent = availPct + "%";
    document.getElementById("bubbleOccPct").textContent = occPct + "%";
    document.getElementById("bubbleMaintPct").textContent = maintPct + "%";

    // 2. Render Breakdown per Kategori
    const breakdownContainer = document.getElementById("categoryBreakdownList");
    breakdownContainer.innerHTML = "";

    categories.forEach(function(catName) {
        const catItems = spacesList.filter(function(s) { return s.category === catName; });
        const catAvail = catItems.filter(function(s) { return s.status === "available"; }).length;
        const pct = catItems.length ? Math.round((catAvail / catItems.length) * 100) : 0;

        breakdownContainer.innerHTML += `
            <div>
                <div class="mb-1.5 flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-800">${catName}</span>
                    <span class="text-slate-500">
                        <strong>${catAvail}</strong>/${catItems.length} Unit Tersedia
                    </span>
                </div>
                <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-red-600 transition-all duration-300" style="width: ${pct}%;"></div>
                </div>
            </div>
        `;
    });

    // 3. Render Tabel Inventaris
    const tbody = document.getElementById("crudTableBody");
    const emptyState = document.getElementById("emptyTableState");
    tbody.innerHTML = "";

    let visibleRows = 0;

    spacesList.forEach(function(item, index) {
        const matchSearch =
            item.code.toLowerCase().includes(searchVal) ||
            item.unitId.toLowerCase().includes(searchVal) ||
            item.name.toLowerCase().includes(searchVal) ||
            item.floor.toLowerCase().includes(searchVal) ||
            item.facilities.toLowerCase().includes(searchVal);

        const matchFloor = floorFilter === "all" || item.floor === floorFilter;
        const matchCat = catFilter === "all" || item.category === catFilter;
        const matchStatus = statusFilter === "all" || item.status === statusFilter;

        if (!matchSearch || !matchFloor || !matchCat || !matchStatus) return;

        visibleRows++;

        let statusSelectClass = "bg-emerald-50 text-emerald-700 border-emerald-200";
        if (item.status === "occupied") {
            statusSelectClass = "bg-red-50 text-red-700 border-red-200";
        } else if (item.status === "maintenance") {
            statusSelectClass = "bg-amber-50 text-amber-700 border-amber-200";
        }

        const tr = document.createElement("tr");
        tr.className = "transition hover:bg-slate-50/80";

        tr.innerHTML = `
            <td class="py-3.5 pl-6 pr-3 font-bold text-slate-900 whitespace-nowrap">
                <span class="rounded bg-slate-100 px-2.5 py-1 text-xs font-extrabold text-slate-800">#${item.code}</span>
            </td>

            <td class="px-3 py-3.5">
                <div class="font-bold text-slate-900">${item.name}</div>
                <div class="mt-0.5 text-[11px] font-medium text-red-600">${item.category} • <span class="font-normal text-slate-400">${item.facilities}</span></div>
            </td>

            <td class="px-3 py-3.5 whitespace-nowrap text-slate-600">
                <i class="fa-solid fa-location-dot mr-1 text-slate-400"></i>${item.floor}
            </td>

            <td class="px-3 py-3.5 whitespace-nowrap">
                <select
                    onchange="quickChangeStatus(${index}, this.value)"
                    class="cursor-pointer rounded-full border px-3 py-1 text-[11px] font-bold outline-none ${statusSelectClass}"
                >
                    <option value="available" ${item.status === "available" ? "selected" : ""}>● Tersedia (Live)</option>
                    <option value="occupied" ${item.status === "occupied" ? "selected" : ""}>● Terisi (Occupied)</option>
                    <option value="maintenance" ${item.status === "maintenance" ? "selected" : ""}>● Maintenance (Disable)</option>
                </select>
            </td>

            <td class="px-3 py-3.5 font-bold text-slate-800 whitespace-nowrap">
                ${formatRupiah(item.price)}
            </td>

            <td class="py-3.5 pl-3 pr-6 text-right whitespace-nowrap">
                <button
                    type="button"
                    onclick="openEditModal(${index})"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:border-slate-900 hover:bg-slate-900 hover:text-white"
                    title="Edit Data Ruangan"
                >
                    <i class="fa-regular fa-pen-to-square"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);
    });

    const countLabel = document.getElementById("inventoryCountLabel");
    if (countLabel) {
        countLabel.textContent = "Menampilkan " + visibleRows + " dari " + totalUnits + " unit";
    }

    if (visibleRows === 0) {
        emptyState.classList.remove("hidden");
    } else {
        emptyState.classList.add("hidden");
    }
}

// Ubah Status Ketersediaan Langsung dari Tabel (langsung tersinkron ke denah)
window.quickChangeStatus = function(index, newStatus) {
    spacesList[index].status = newStatus;
    saveSpaces();
    renderDashboard();
    const labelMap = {
        available: "Tersedia (Live)",
        occupied: "Terisi (Occupied)",
        maintenance: "Maintenance (Disable)"
    };
    showToast("Status " + spacesList[index].code + " diubah ke " + labelMap[newStatus] + " & disinkron ke denah.");
};

// Buka Modal Edit Data Unit
window.openEditModal = function(index) {
    const item = spacesList[index];
    document.getElementById("editIndex").value = index;
    document.getElementById("modalSubtitle").textContent = "EDIT INVENTARIS #" + item.code;
    document.getElementById("modalTitle").textContent = "Edit Data Meja & Ruangan";

    document.getElementById("inputCode").value = item.code;
    document.getElementById("inputCategory").value = item.category;
    document.getElementById("inputName").value = item.name;
    document.getElementById("inputFloor").value = item.floor;
    document.getElementById("inputPrice").value = item.price;
    document.getElementById("inputStatus").value = item.status;
    document.getElementById("inputFacilities").value = item.facilities;

    const modal = document.getElementById("crudModal");
    modal.classList.remove("hidden");
    modal.classList.add("flex");
};

function closeCrudModal() {
    const modal = document.getElementById("crudModal");
    modal.classList.add("hidden");
    modal.classList.remove("flex");
}

document.getElementById("closeModalBtn").addEventListener("click", closeCrudModal);
document.getElementById("cancelModalBtn").addEventListener("click", closeCrudModal);

// Simpan Perubahan Edit Unit
document.getElementById("spaceForm").addEventListener("submit", function(e) {
    e.preventDefault();

    const editIdx = parseInt(document.getElementById("editIndex").value, 10);
    if (Number.isNaN(editIdx) || !spacesList[editIdx]) return;

    const existing = spacesList[editIdx];
    spacesList[editIdx] = {
        ...existing,
        name: document.getElementById("inputName").value.trim() || existing.name,
        price: parseInt(document.getElementById("inputPrice").value, 10) || 0,
        status: document.getElementById("inputStatus").value,
        facilities: document.getElementById("inputFacilities").value.trim() || "Standar Urban Space"
    };

    saveSpaces();
    closeCrudModal();
    renderDashboard();
    showToast("Data #" + existing.code + " berhasil diperbarui & disinkron ke denah!");
});

// Set Semua Unit Tersedia
window.setAllAvailable = function() {
    spacesList.forEach(function(item) {
        item.status = "available";
    });
    saveSpaces();
    renderDashboard();
    showToast("Seluruh 88 unit berhasil diset ke status Tersedia!");
};

window.setCategoryFilter = function(cat) {
    document.getElementById("filterCategory").value = cat;
    renderDashboard();
};

// Filter & Search Event Listeners
document.getElementById("searchInput").addEventListener("input", renderDashboard);
document.getElementById("filterFloor").addEventListener("change", renderDashboard);
document.getElementById("filterCategory").addEventListener("change", renderDashboard);
document.getElementById("filterStatus").addEventListener("change", renderDashboard);

// Sidebar Mobile Toggle
const sidebar = document.getElementById("sidebar");
document.getElementById("openSidebarBtn").addEventListener("click", function() {
    sidebar.classList.remove("-translate-x-full");
});
document.getElementById("closeSidebarBtn").addEventListener("click", function() {
    sidebar.classList.add("-translate-x-full");
});

// Logout kembali ke halaman login
document.getElementById("logoutBtn").addEventListener("click", function() {
    sessionStorage.removeItem("UrbanRole");
    sessionStorage.removeItem("UrbanEmail");
    showToast("Logout berhasil! Mengalihkan ke halaman login...");
    setTimeout(function() {
        window.location.href = "/login";
    }, 900);
});

// Toast Helper
function showToast(msg) {
    clearTimeout(toastTimer);
    const toast = document.getElementById("toast");
    toast.textContent = msg;
    toast.classList.remove("hidden");
    toastTimer = setTimeout(function() {
        toast.classList.add("hidden");
    }, 2800);
}

// Sinkron lintas tab
window.addEventListener("storage", function(event) {
    if (event.key === STORAGE_KEY || event.key === null) {
        loadSpaces();
        renderDashboard();
    }
});

// Jalankan saat halaman dimuat
loadSpaces();
renderDashboard();
