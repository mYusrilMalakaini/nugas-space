const serverData = window.ADMIN_TRANSAKSI_DATA || {};
const csrfToken =
    document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

let transactionsState = Array.isArray(serverData.transactions)
    ? serverData.transactions
    : [];

let spacesState = Array.isArray(serverData.spaces)
    ? serverData.spaces
    : [];

const tableBody = document.getElementById("transactionTable");
const searchInput = document.getElementById("searchInput");
const statusFilter = document.getElementById("statusFilter");
const refreshButton = document.getElementById("refreshButton");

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

function hasVerifiedSlotConflict(candidate) {
    const startA = minutes(candidate.start_time);
    const endA = minutes(candidate.end_time);

    return transactionsState.some((other) => {
        if (
            other.db_id === candidate.db_id ||
            other.status !== "verified" ||
            other.date !== candidate.date ||
            String(other.unit_id).toUpperCase() !== String(candidate.unit_id).toUpperCase()
        ) {
            return false;
        }
        const startB = minutes(other.start_time);
        const endB = minutes(other.end_time);
        return startA < endB && startB < endA;
    });
}

function renderUnitMonitoring() {
    const date = document.getElementById("monitorDate").value;
    const time = document.getElementById("monitorTime").value || "09:00";
    const duration = Number(document.getElementById("monitorDuration").value || 1);
    const start = minutes(time);
    const end = start + duration * 60;

    const rows = spacesState.map((space) => {
        const typeLabel = `${space.category} • ${space.floor}`;

        // Prioritas 1: Status fisik unit dari Dashboard Admin (Maintenance / Manual Occupied)
        if (space.physical_status === "maintenance") {
            return {
                code: space.code,
                type: typeLabel,
                categoryKey: "booked",
                badgeClass: "bg-slate-100 text-slate-700",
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

        // Prioritas 2: Cek jadwal booking aktif di MySQL
        const overlapping = transactionsState.filter((tx) => {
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

    document.getElementById("availableUnits").textContent = available + " unit";
    document.getElementById("pendingUnits").textContent = pending + " unit";
    document.getElementById("bookedUnits").textContent = booked + " unit";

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

function render() {
    const activeTransactions = transactionsState.filter(
        (item) => item.status !== "cancelled"
    );
    const verified = transactionsState.filter(
        (item) => item.status === "verified"
    );
    const pending = transactionsState.filter(
        (item) =>
            item.status === "pending_payment" ||
            item.status === "waiting_verification"
    );

    const verifiedRevenue = verified.reduce(
        (sum, item) => sum + Number(item.total_price || 0),
        0
    );

    const cash = activeTransactions.filter(
        (item) => item.payment_method === "cash"
    );
    const noncash = activeTransactions.filter(
        (item) => item.payment_method === "noncash"
    );

    const cashRevenue = cash
        .filter((item) => item.status === "verified")
        .reduce((sum, item) => sum + Number(item.total_price || 0), 0);

    const noncashRevenue = noncash
        .filter((item) => item.status === "verified")
        .reduce((sum, item) => sum + Number(item.total_price || 0), 0);

    document.getElementById("totalTransactions").textContent =
        transactionsState.length;
    document.getElementById("pendingTransactions").textContent = pending.length;
    document.getElementById("verifiedTransactions").textContent = verified.length;
    document.getElementById("verifiedRevenue").textContent = money(verifiedRevenue);
    document.getElementById("cashCount").textContent = cash.length;
    document.getElementById("cashRevenue").textContent = money(cashRevenue);
    document.getElementById("noncashCount").textContent = noncash.length;
    document.getElementById("noncashRevenue").textContent = money(noncashRevenue);
    document.getElementById("reportPeriod").textContent =
        "Diperbarui " + new Date().toLocaleString("id-ID");

    const query = searchInput.value.trim().toLowerCase();
    const filter = statusFilter.value;

    const filtered = transactionsState.filter((item) => {
        const matchQuery = [
            item.booking_code,
            item.customer_name,
            item.customer_email,
            item.space_name,
            item.space_code
        ].some((value) => String(value || "").toLowerCase().includes(query));

        const matchStatus = filter === "all" || item.status === filter;
        return matchQuery && matchStatus;
    });

    if (!filtered.length) {
        tableBody.innerHTML =
            '<tr><td colspan="6" class="px-5 py-12 text-center text-slate-400">Tidak ada transaksi yang cocok. Buat reservasi baru dari halaman Reservasi untuk melihat data di sini.</td></tr>';
    } else {
        tableBody.innerHTML = filtered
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
                } else if (hasVerifiedSlotConflict(item)) {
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

    document.getElementById("tableCount").textContent =
        "Menampilkan " +
        filtered.length +
        " dari " +
        transactionsState.length +
        " transaksi";

    renderUnitMonitoring();
}

async function sendTransactionAction(url, confirmMessage, button) {
    if (!confirm(confirmMessage)) return;

    const originalText = button.textContent;
    button.disabled = true;
    button.textContent = "...";

    try {
        const response = await fetch(url, {
            method: "PATCH",
            headers: {
                "Accept": "application/json",
                "X-CSRF-TOKEN": csrfToken
            }
        });

        const payload = await response.json();

        if (!response.ok || !payload.success) {
            alert(payload.message || "Gagal memproses transaksi.");
            if (Array.isArray(payload.transactions)) {
                transactionsState = payload.transactions;
                render();
            } else {
                button.disabled = false;
                button.textContent = originalText;
            }
            return;
        }

        if (Array.isArray(payload.transactions)) {
            transactionsState = payload.transactions;
        }
        render();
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
        const item = transactionsState.find((tx) => tx.db_id === dbId);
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
        const item = transactionsState.find((tx) => tx.db_id === dbId);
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

if (refreshButton) {
    refreshButton.addEventListener("click", async function () {
        const originalHTML = refreshButton.innerHTML;
        refreshButton.disabled = true;
        refreshButton.textContent = "Memuat...";

        try {
            const response = await fetch(serverData.listUrl || "/admin/transaksi", {
                headers: {
                    "Accept": "application/json"
                }
            });
            const payload = await response.json();
            if (response.ok && payload.success) {
                transactionsState = payload.transactions || [];
                spacesState = payload.spaces || spacesState;
                render();
            }
        } catch (error) {
            console.error("Gagal memuat ulang data transaksi:", error);
        } finally {
            refreshButton.disabled = false;
            refreshButton.innerHTML = originalHTML;
        }
    });
}

searchInput.addEventListener("input", render);
statusFilter.addEventListener("change", render);

const monitorDate = document.getElementById("monitorDate");
const now = new Date();
monitorDate.value = new Date(
    now.getTime() - now.getTimezoneOffset() * 60000
).toISOString().split("T")[0];

monitorDate.addEventListener("change", renderUnitMonitoring);
document.getElementById("monitorTime").addEventListener("change", renderUnitMonitoring);
document.getElementById("monitorDuration").addEventListener("change", renderUnitMonitoring);

render();
