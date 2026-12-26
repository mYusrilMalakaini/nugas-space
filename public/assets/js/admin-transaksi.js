const serverData = window.ADMIN_TRANSAKSI_DATA || {};
const csrfToken =
    document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

const PER_PAGE = 10;

let summaryState = serverData.summary || {
    total_transactions: 0,
    pending_transactions: 0,
    verified_transactions: 0,
    verified_revenue: 0,
    cash_count: 0,
    cash_revenue: 0,
    noncash_count: 0,
    noncash_revenue: 0
};

let paginatedItems = Array.isArray(serverData.paginated?.items)
    ? serverData.paginated.items
    : [];

let paginationMeta = serverData.paginated?.pagination || {
    current_page: 1,
    last_page: 1,
    per_page: PER_PAGE,
    total: paginatedItems.length,
    from: paginatedItems.length ? 1 : 0,
    to: paginatedItems.length
};

let monitoringBookingsState = Array.isArray(serverData.monitoringBookings)
    ? serverData.monitoringBookings
    : [];

let spacesState = Array.isArray(serverData.spaces)
    ? serverData.spaces
    : [];

let searchDebounceTimer = null;
let latestPageRequestId = 0;
let latestMonitorRequestId = 0;

const tableBody = document.getElementById("transactionTable");
const searchInput = document.getElementById("searchInput");
const statusFilter = document.getElementById("statusFilter");
const refreshButton = document.getElementById("refreshButton");
const paginationControls = document.getElementById("paginationControls");
const monitorDateInput = document.getElementById("monitorDate");
const monitorTimeInput = document.getElementById("monitorTime");
const monitorDurationInput = document.getElementById("monitorDuration");

// Mobile sidebar drawer toggle (seragam dengan admin/dashboard & admin/denah)
const sidebarEl = document.getElementById("sidebar");
const sidebarBackdrop = document.getElementById("sidebarBackdrop");
const openSidebarBtn = document.getElementById("openSidebarBtn");
const closeSidebarBtn = document.getElementById("closeSidebarBtn");

function openSidebar() {
    if (!sidebarEl) return;
    sidebarEl.classList.remove("-translate-x-full");
    if (sidebarBackdrop) sidebarBackdrop.classList.remove("hidden");
}

function closeSidebar() {
    if (!sidebarEl) return;
    sidebarEl.classList.add("-translate-x-full");
    if (sidebarBackdrop) sidebarBackdrop.classList.add("hidden");
}

if (openSidebarBtn) openSidebarBtn.addEventListener("click", openSidebar);
if (closeSidebarBtn) closeSidebarBtn.addEventListener("click", closeSidebar);
if (sidebarBackdrop) sidebarBackdrop.addEventListener("click", closeSidebar);

function money(value) {
    return (
        "IDR " +
        new Intl.NumberFormat("id-ID", { maximumFractionDigits: 0 }).format(
            Number(value) || 0
        )
    );
}

function escapeHTML(value) {
    return String(value ?? "").replace(
        /[&<>"']/g,
        (char) =>
            ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;"
            }[char])
    );
}

function statusClass(status) {
    if (status === "verified") return "bg-emerald-50 text-emerald-700";
    if (status === "waiting_verification") return "bg-blue-50 text-blue-700";
    if (status === "cancelled") return "bg-slate-100 text-slate-600";
    return "bg-amber-50 text-amber-700";
}

function minutes(value) {
    if (!value) return 0;
    const parts = String(value).split(":").map(Number);
    return (parts[0] || 0) * 60 + (parts[1] || 0);
}

function renderSummary() {
    document.getElementById("totalTransactions").textContent = Number(
        summaryState.total_transactions || 0
    );
    document.getElementById("pendingTransactions").textContent = Number(
        summaryState.pending_transactions || 0
    );
    document.getElementById("verifiedTransactions").textContent = Number(
        summaryState.verified_transactions || 0
    );
    document.getElementById("verifiedRevenue").textContent = money(
        summaryState.verified_revenue || 0
    );
    document.getElementById("cashCount").textContent = Number(
        summaryState.cash_count || 0
    );
    document.getElementById("cashRevenue").textContent = money(
        summaryState.cash_revenue || 0
    );
    document.getElementById("noncashCount").textContent = Number(
        summaryState.noncash_count || 0
    );
    document.getElementById("noncashRevenue").textContent = money(
        summaryState.noncash_revenue || 0
    );
    document.getElementById("reportPeriod").textContent =
        "Diperbarui " + new Date().toLocaleString("id-ID");
}

function renderUnitMonitoring() {
    const date = monitorDateInput ? monitorDateInput.value : "";
    const time = (monitorTimeInput && monitorTimeInput.value) || "09:00";
    const duration = Number((monitorDurationInput && monitorDurationInput.value) || 1);
    const start = minutes(time);
    const end = start + duration * 60;

    const rows = spacesState.map((space) => {
        const typeLabel = `${space.category} • ${space.floor}`;

        // Prioritas 1: Status fisik unit dari Dashboard Admin (Maintenance / Manual Occupied)
        if (space.physical_status === "maintenance") {
            return {
                code: space.code,
                type: typeLabel,
                categoryKey: "maintenance",
                badgeClass: "bg-slate-200 text-slate-700",
                status: "Maintenance (Nonaktif)",
                detail: "Unit sedang dalam perbaikan dari Dashboard Admin"
            };
        }

        if (space.physical_status === "occupied") {
            return {
                code: space.code,
                type: typeLabel,
                categoryKey: "booked",
                badgeClass: "bg-red-50 text-red-700",
                status: "Terisi / Ditutup Admin",
                detail: "Unit dikunci langsung dari Dashboard Admin"
            };
        }

        // Prioritas 2: Cek jadwal booking aktif pada tanggal monitoring
        const overlapping = monitoringBookingsState.filter((tx) => {
            if (
                String(tx.unit_id).toUpperCase() !== String(space.unit_id).toUpperCase() ||
                tx.date !== date ||
                tx.status === "cancelled"
            ) {
                return false;
            }
            const bookingStart = minutes(tx.start_time);
            const bookingEnd = minutes(tx.end_time);
            return start < bookingEnd && bookingStart < end;
        });

        const verifiedBooking = overlapping.find((tx) => tx.status === "verified");
        if (verifiedBooking) {
            return {
                code: space.code,
                type: typeLabel,
                categoryKey: "booked",
                badgeClass: "bg-red-50 text-red-700",
                status: "Terverifikasi / terpesan",
                detail: `${verifiedBooking.booking_code} • ${verifiedBooking.customer_name} • ${verifiedBooking.start_time}-${verifiedBooking.end_time} WIB`
            };
        }

        const pendingBooking = overlapping[0];
        if (pendingBooking) {
            return {
                code: space.code,
                type: typeLabel,
                categoryKey: "pending",
                badgeClass: "bg-amber-50 text-amber-700",
                status: "Menunggu pembayaran/verifikasi",
                detail: `${pendingBooking.booking_code} • ${pendingBooking.customer_name} • ${pendingBooking.start_time}-${pendingBooking.end_time} WIB`
            };
        }

        return {
            code: space.code,
            type: typeLabel,
            categoryKey: "available",
            badgeClass: "bg-emerald-50 text-emerald-700",
            status: "Tersedia",
            detail: "Tidak ada booking pada rentang waktu ini"
        };
    });

    const available = rows.filter((r) => r.categoryKey === "available").length;
    const pending = rows.filter((r) => r.categoryKey === "pending").length;
    const booked = rows.filter((r) => r.categoryKey === "booked").length;
    const maintenance = rows.filter((r) => r.categoryKey === "maintenance").length;

    document.getElementById("availableUnits").textContent = available + " unit";
    document.getElementById("pendingUnits").textContent = pending + " unit";
    document.getElementById("bookedUnits").textContent = booked + " unit";
    const maintenanceEl = document.getElementById("maintenanceUnits");
    if (maintenanceEl) {
        maintenanceEl.textContent = maintenance + " unit";
    }

    const body = document.getElementById("unitMonitoringTable");
    if (!rows.length) {
        body.innerHTML =
            '<tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data unit ruangan di database.</td></tr>';
        return;
    }

    body.innerHTML = rows
        .map(
            (row) =>
                '<tr class="hover:bg-slate-50/70">' +
                '<td class="px-4 py-3 font-bold text-slate-800">' +
                escapeHTML(row.code) +
                "</td>" +
                '<td class="px-4 py-3 text-slate-600">' +
                escapeHTML(row.type) +
                "</td>" +
                '<td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold ' +
                row.badgeClass +
                '">' +
                escapeHTML(row.status) +
                "</span></td>" +
                '<td class="px-4 py-3 text-[11px] text-slate-500">' +
                escapeHTML(row.detail) +
                "</td></tr>"
        )
        .join("");
}

function buildQueryParams(page) {
    const params = new URLSearchParams();
    params.set("page", String(Math.max(1, Number(page) || 1)));

    const query = searchInput.value.trim();
    if (query) {
        params.set("search", query);
    }

    const status = statusFilter.value;
    if (status && status !== "all") {
        params.set("status", status);
    }

    return params;
}

function renderPaginationControls() {
    if (!paginationControls) return;

    const currentPage = Math.max(1, Number(paginationMeta.current_page || 1));
    const lastPage = Math.max(1, Number(paginationMeta.last_page || 1));
    const total = Number(paginationMeta.total || 0);

    if (total === 0) {
        paginationControls.innerHTML = "";
        return;
    }

    const isFirst = currentPage <= 1;
    const isLast = currentPage >= lastPage;

    const navBtnClass = (disabled) =>
        "inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition " +
        (disabled
            ? "cursor-not-allowed border-slate-200 bg-slate-50 text-slate-300"
            : "cursor-pointer border-slate-200 bg-white text-slate-700 hover:border-red-300 hover:bg-red-50 hover:text-red-600");

    let startPage = Math.max(1, currentPage - 2);
    let endPage = Math.min(lastPage, startPage + 4);
    if (endPage - startPage < 4) {
        startPage = Math.max(1, endPage - 4);
    }

    let pageButtonsHTML = "";
    for (let p = startPage; p <= endPage; p++) {
        const isActive = p === currentPage;
        pageButtonsHTML +=
            '<button type="button" data-page="' +
            p +
            '" ' +
            (isActive ? 'aria-current="page" ' : "") +
            'class="min-w-[32px] rounded-lg border px-2.5 py-1.5 text-center text-xs font-semibold transition ' +
            (isActive
                ? "border-red-600 bg-red-600 text-white shadow-xs"
                : "cursor-pointer border-slate-200 bg-white text-slate-700 hover:border-red-300 hover:bg-red-50 hover:text-red-600") +
            '">' +
            p +
            "</button>";
    }

    paginationControls.innerHTML =
        '<button type="button" data-page="1" ' +
        (isFirst ? "disabled " : "") +
        'class="' +
        navBtnClass(isFirst) +
        '"><i class="fa-solid fa-angles-left text-[10px]"></i><span>First</span></button>' +
        '<button type="button" data-page="' +
        Math.max(1, currentPage - 1) +
        '" ' +
        (isFirst ? "disabled " : "") +
        'class="' +
        navBtnClass(isFirst) +
        '"><i class="fa-solid fa-angle-left text-[10px]"></i><span>Previous</span></button>' +
        pageButtonsHTML +
        '<button type="button" data-page="' +
        Math.min(lastPage, currentPage + 1) +
        '" ' +
        (isLast ? "disabled " : "") +
        'class="' +
        navBtnClass(isLast) +
        '"><span>Next</span><i class="fa-solid fa-angle-right text-[10px]"></i></button>' +
        '<button type="button" data-page="' +
        lastPage +
        '" ' +
        (isLast ? "disabled " : "") +
        'class="' +
        navBtnClass(isLast) +
        '"><span>Last</span><i class="fa-solid fa-angles-right text-[10px]"></i></button>';
}

function renderTransactionsTable() {
    if (!paginatedItems.length) {
        tableBody.innerHTML =
            '<tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">Tidak ada transaksi yang cocok. Buat reservasi baru dari halaman Reservasi untuk melihat data di sini.</td></tr>';
    } else {
        tableBody.innerHTML = paginatedItems
            .map((item) => {
                const schedule =
                    escapeHTML(item.date) +
                    " • " +
                    escapeHTML(item.start_time) +
                    " - " +
                    escapeHTML(item.end_time) +
                    " WIB (" +
                    escapeHTML(item.duration) +
                    " jam)";
                const payment =
                    item.payment_method === "cash" ? "Cash" : "Non-cash";

                let actionHTML = "";
                if (item.status === "verified") {
                    actionHTML =
                        '<span class="text-[11px] font-semibold text-emerald-600"><i class="fa-solid fa-check mr-1"></i>Selesai</span>';
                } else if (item.status === "cancelled") {
                    actionHTML =
                        '<span class="text-[11px] font-semibold text-slate-400"><i class="fa-solid fa-ban mr-1"></i>Dibatalkan</span>';
                } else if (item.has_verified_conflict) {
                    actionHTML =
                        '<div class="inline-flex flex-col items-end gap-1.5">' +
                        '<span class="text-[10px] font-bold text-red-600">Slot sudah terisi</span>' +
                        '<button type="button" data-cancel="' +
                        escapeHTML(item.db_id) +
                        '" class="rounded-lg border border-slate-200 px-3 py-1.5 text-[11px] font-semibold text-slate-600 transition hover:border-red-300 hover:bg-red-50 hover:text-red-600">Batalkan</button>' +
                        "</div>";
                } else {
                    actionHTML =
                        '<div class="inline-flex items-center gap-1.5">' +
                        '<button type="button" data-verify="' +
                        escapeHTML(item.db_id) +
                        '" class="rounded-lg bg-red-600 px-3 py-2 text-[11px] font-semibold text-white transition hover:bg-red-700">Verifikasi</button>' +
                        '<button type="button" data-cancel="' +
                        escapeHTML(item.db_id) +
                        '" class="rounded-lg border border-slate-200 px-2.5 py-2 text-[11px] font-semibold text-slate-600 transition hover:border-red-300 hover:bg-red-50 hover:text-red-600" title="Batalkan pesanan">Batal</button>' +
                        "</div>";
                }

                return (
                    '<tr class="align-top hover:bg-slate-50/70">' +
                    '<td class="px-5 py-4">' +
                    '<p class="font-bold text-slate-800">' +
                    escapeHTML(item.booking_code) +
                    "</p>" +
                    '<p class="mt-1 font-semibold">' +
                    escapeHTML(item.customer_name) +
                    "</p>" +
                    '<p class="mt-1 text-[10px] text-slate-400">' +
                    escapeHTML(item.customer_email) +
                    "</p>" +
                    "</td>" +
                    '<td class="px-5 py-4">' +
                    '<p class="font-semibold text-slate-700">' +
                    escapeHTML(item.space_name) +
                    " (" +
                    escapeHTML(item.space_code) +
                    ")</p>" +
                    '<p class="mt-1 text-[10px] text-slate-400">' +
                    schedule +
                    "</p>" +
                    "</td>" +
                    '<td class="px-5 py-4">' +
                    '<p class="font-semibold">' +
                    payment +
                    "</p>" +
                    '<p class="mt-1 text-[10px] text-slate-400">' +
                    escapeHTML(item.payment_provider) +
                    "</p>" +
                    "</td>" +
                    '<td class="px-5 py-4 font-bold text-slate-800">' +
                    money(item.total_price) +
                    (item.points_earned > 0
                        ? '<p class="mt-1 text-[10px] font-semibold text-amber-600">+' +
                          escapeHTML(item.points_earned) +
                          " poin</p>"
                        : "") +
                    "</td>" +
                    '<td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-[10px] font-bold ' +
                    statusClass(item.status) +
                    '">' +
                    escapeHTML(item.status_label) +
                    "</span></td>" +
                    '<td class="px-5 py-4 text-right">' +
                    actionHTML +
                    "</td></tr>"
                );
            })
            .join("");
    }

    const totalFiltered = Number(paginationMeta.total || 0);
    const fromItem = Number(paginationMeta.from || 0);
    const toItem = Number(paginationMeta.to || 0);
    const currentPage = Number(paginationMeta.current_page || 1);
    const lastPage = Number(paginationMeta.last_page || 1);

    document.getElementById("tableCount").textContent =
        totalFiltered > 0
            ? `Menampilkan ${fromItem}–${toItem} dari ${totalFiltered} transaksi (Halaman ${currentPage} dari ${lastPage})`
            : "Menampilkan 0 transaksi";

    renderPaginationControls();
}

function renderAll() {
    renderSummary();
    renderTransactionsTable();
    renderUnitMonitoring();
}

// Payload hemat untuk pagination, search, & filter status (hanya 10 baris halaman aktif)
async function fetchTransactionsPage(page = 1, syncUrl = true) {
    const requestId = ++latestPageRequestId;
    const params = buildQueryParams(page);
    params.set("partial", "table");

    const baseUrl = serverData.listUrl || "/admin/transaksi";
    const requestUrl = `${baseUrl}?${params.toString()}`;

    try {
        const response = await fetch(requestUrl, {
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest"
            }
        });
        const payload = await response.json();

        if (requestId !== latestPageRequestId) return;

        if (response.ok && payload.success && payload.paginated) {
            paginatedItems = Array.isArray(payload.paginated.items)
                ? payload.paginated.items
                : [];
            if (payload.paginated.pagination) {
                paginationMeta = payload.paginated.pagination;
            }

            if (syncUrl && window.history && window.history.replaceState) {
                const urlParams = buildQueryParams(paginationMeta.current_page);
                if (urlParams.get("page") === "1" && !urlParams.has("search") && !urlParams.has("status")) {
                    window.history.replaceState({}, "", baseUrl);
                } else {
                    window.history.replaceState({}, "", `${baseUrl}?${urlParams.toString()}`);
                }
            }

            renderTransactionsTable();
        }
    } catch (error) {
        console.error("Gagal memuat halaman transaksi:", error);
    }
}

// Payload hemat untuk monitoring per tanggal
async function fetchMonitoringData(date) {
    const requestId = ++latestMonitorRequestId;
    const baseUrl = serverData.listUrl || "/admin/transaksi";
    const params = new URLSearchParams({
        partial: "monitor",
        monitor_date: date
    });

    try {
        const response = await fetch(`${baseUrl}?${params.toString()}`, {
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest"
            }
        });
        const payload = await response.json();

        if (requestId !== latestMonitorRequestId) return;

        if (response.ok && payload.success) {
            if (Array.isArray(payload.monitoring_bookings)) {
                monitoringBookingsState = payload.monitoring_bookings;
            }
            if (Array.isArray(payload.spaces)) {
                spacesState = payload.spaces;
            }
            renderUnitMonitoring();
        }
    } catch (error) {
        console.error("Gagal memuat data monitoring unit:", error);
    }
}

// Refresh penuh (summary + tabel halaman aktif + monitoring tanggal aktif)
async function fetchFullRefresh() {
    const requestId = ++latestPageRequestId;
    const params = buildQueryParams(paginationMeta.current_page || 1);
    if (monitorDateInput && monitorDateInput.value) {
        params.set("monitor_date", monitorDateInput.value);
    }

    const baseUrl = serverData.listUrl || "/admin/transaksi";

    try {
        const response = await fetch(`${baseUrl}?${params.toString()}`, {
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest"
            }
        });
        const payload = await response.json();

        if (requestId !== latestPageRequestId) return;

        if (response.ok && payload.success) {
            if (payload.summary) {
                summaryState = payload.summary;
            }
            if (payload.paginated) {
                paginatedItems = Array.isArray(payload.paginated.items)
                    ? payload.paginated.items
                    : [];
                if (payload.paginated.pagination) {
                    paginationMeta = payload.paginated.pagination;
                }
            }
            if (Array.isArray(payload.monitoring_bookings)) {
                monitoringBookingsState = payload.monitoring_bookings;
            }
            if (Array.isArray(payload.spaces)) {
                spacesState = payload.spaces;
            }
            renderAll();
        }
    } catch (error) {
        console.error("Gagal menyegarkan data transaksi:", error);
    }
}

async function sendTransactionAction(url, confirmMessage, button) {
    if (!confirm(confirmMessage)) return;

    const originalText = button.textContent;
    button.disabled = true;
    button.textContent = "...";

    const params = buildQueryParams(paginationMeta.current_page);
    if (monitorDateInput && monitorDateInput.value) {
        params.set("monitor_date", monitorDateInput.value);
    }
    const actionUrl = `${url}?${params.toString()}`;

    try {
        const response = await fetch(actionUrl, {
            method: "PATCH",
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken
            }
        });

        const payload = await response.json();

        if (payload.summary) {
            summaryState = payload.summary;
        }
        if (payload.paginated) {
            paginatedItems = Array.isArray(payload.paginated.items)
                ? payload.paginated.items
                : [];
            if (payload.paginated.pagination) {
                paginationMeta = payload.paginated.pagination;
            }
        }
        if (Array.isArray(payload.monitoring_bookings)) {
            monitoringBookingsState = payload.monitoring_bookings;
        }

        if (!response.ok || !payload.success) {
            alert(payload.message || "Gagal memproses transaksi.");
            if (payload.paginated) {
                renderAll();
            } else {
                button.disabled = false;
                button.textContent = originalText;
            }
            return;
        }

        renderAll();
    } catch (error) {
        console.error("Gagal memproses aksi transaksi:", error);
        alert("Terjadi kesalahan jaringan saat memproses transaksi.");
        button.disabled = false;
        button.textContent = originalText;
    }
}

tableBody.addEventListener("click", function (event) {
    const verifyBtn = event.target.closest("[data-verify]");
    if (verifyBtn) {
        const dbId = Number(verifyBtn.dataset.verify);
        const item = paginatedItems.find((tx) => tx.db_id === dbId);
        if (!item) return;

        const url = (serverData.verifyUrlTemplate || "/admin/transaksi/__ID__/verify")
            .replace("__ID__", String(dbId));

        sendTransactionAction(
            url,
            `Verifikasi pembayaran untuk transaksi ${item.booking_code} atas nama ${item.customer_name}?`,
            verifyBtn
        );
        return;
    }

    const cancelBtn = event.target.closest("[data-cancel]");
    if (cancelBtn) {
        const dbId = Number(cancelBtn.dataset.cancel);
        const item = paginatedItems.find((tx) => tx.db_id === dbId);
        if (!item) return;

        const url = (serverData.cancelUrlTemplate || "/admin/transaksi/__ID__/cancel")
            .replace("__ID__", String(dbId));

        sendTransactionAction(
            url,
            `Batalkan transaksi ${item.booking_code} atas nama ${item.customer_name}? Kursi akan kembali tersedia di denah.`,
            cancelBtn
        );
    }
});

if (paginationControls) {
    paginationControls.addEventListener("click", function (event) {
        const btn = event.target.closest("button[data-page]");
        if (!btn || btn.disabled) return;

        const targetPage = Number(btn.dataset.page);
        if (!targetPage || targetPage === Number(paginationMeta.current_page)) return;

        fetchTransactionsPage(targetPage, true);
    });
}

if (refreshButton) {
    refreshButton.addEventListener("click", async function () {
        const originalHTML = refreshButton.innerHTML;
        refreshButton.disabled = true;
        refreshButton.textContent = "Memuat...";

        try {
            await fetchFullRefresh();
        } finally {
            refreshButton.disabled = false;
            refreshButton.innerHTML = originalHTML;
        }
    });
}

searchInput.addEventListener("input", function () {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(function () {
        fetchTransactionsPage(1, true);
    }, 250);
});

statusFilter.addEventListener("change", function () {
    fetchTransactionsPage(1, true);
});

if (monitorDateInput) {
    if (!monitorDateInput.value) {
        const now = new Date();
        monitorDateInput.value =
            serverData.monitorDate ||
            new Date(now.getTime() - now.getTimezoneOffset() * 60000)
                .toISOString()
                .split("T")[0];
    }

    monitorDateInput.addEventListener("change", function () {
        if (this.value) {
            fetchMonitoringData(this.value);
        }
    });
}

if (monitorTimeInput) {
    monitorTimeInput.addEventListener("change", renderUnitMonitoring);
}

if (monitorDurationInput) {
    monitorDurationInput.addEventListener("change", renderUnitMonitoring);
}

renderAll();
