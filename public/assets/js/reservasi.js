const bookingForm = document.getElementById("bookingForm");
const durationInput = document.getElementById("duration");
const bookingDate = document.getElementById("bookingDate");
const startTime = document.getElementById("startTime");
const bookingResult = document.getElementById("bookingResult");
const simulatePaymentButton = document.getElementById("simulatePaymentButton");
const submitBookingButton = document.getElementById("submitBookingButton");
const viewInvoiceLink = document.getElementById("viewInvoiceLink");

const serverConfig = window.RESERVASI_DATA || {};
const csrfToken =
    document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

const POINT_VALUE = 50;
const CASHBACK_RATE = 0.10;

const spaceNames = {
    individual: "Individual Desk",
    meeting: "Meeting Room"
};

let serverPointsBalance = Math.max(0, Math.floor(Number(serverConfig.userPoints || 0)));
let activeBookingCode = null;
let activeSnapToken = null;

function rupiah(amount) {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0
    }).format(amount);
}

function getRewardPoints() {
    return serverPointsBalance;
}

// ==========================================
// PILIHAN MEJA DARI BACKEND / QUERY DENAH
// ==========================================

let pendingBooking = null;
try {
    pendingBooking = JSON.parse(sessionStorage.getItem("UrbanPendingBooking") || "null");
} catch (error) {
    pendingBooking = null;
}

const queryParams = serverConfig.queryParams || {};
const serverSelectedSpace = serverConfig.selectedSpace || null;
const allSpaces = Array.isArray(serverConfig.spaces) ? serverConfig.spaces : [];

const directSpaceSelector = document.getElementById("directSpaceSelector");
const directSpaceType = document.getElementById("directSpaceType");
const directUnitSelect = document.getElementById("directUnitSelect");
const selectedNotice = document.getElementById("selectedDeskNotice");
const selectedSummary = document.getElementById("selectedDeskSummary");

const deskSelection = (serverSelectedSpace || queryParams.unit_id)
    ? {
        unitId: serverSelectedSpace ? serverSelectedSpace.unit_id : queryParams.unit_id,
        name: queryParams.name || (pendingBooking ? pendingBooking.name : null),
        date: queryParams.date || (pendingBooking ? pendingBooking.date : null),
        time: queryParams.start_time || (pendingBooking ? pendingBooking.time : null),
        duration: queryParams.duration || (pendingBooking ? pendingBooking.duration : null),
        spaceKey: serverSelectedSpace
            ? (serverSelectedSpace.category === "Meeting Room" ? "meeting" : "individual")
            : (String(queryParams.unit_id || "").toUpperCase().startsWith("MR-") ? "meeting" : "individual"),
        customPrice: serverSelectedSpace ? Number(serverSelectedSpace.price) : null
    }
    : pendingBooking;

let selectedUnitId = deskSelection
    ? (deskSelection.deskNumber ?? deskSelection.unitId ?? null)
    : null;

const hasPreselectedUnit = selectedUnitId !== null && String(selectedUnitId).trim() !== "";

let selectedSpaceType = (
    (deskSelection && deskSelection.spaceKey === "meeting") ||
    (selectedUnitId !== null && String(selectedUnitId).toUpperCase().startsWith("MR-"))
)
    ? "meeting"
    : "individual";

let selectedDirectSpace = serverSelectedSpace || (
    selectedUnitId !== null
        ? allSpaces.find((s) => String(s.unit_id).toUpperCase() === String(selectedUnitId).toUpperCase()) || null
        : null
);

function populateDirectUnitOptions() {
    if (!directUnitSelect) return;

    const targetCategory = selectedSpaceType === "meeting" ? "Meeting Room" : "Individual Desk";
    const matchingSpaces = allSpaces.filter((s) => s.category === targetCategory);

    directUnitSelect.innerHTML = '<option value="">Otomatis pilih unit kosong</option>';

    matchingSpaces.forEach(function (space) {
        const option = document.createElement("option");
        option.value = String(space.unit_id);
        const isMaint = space.status === "maintenance";
        option.disabled = isMaint;
        option.textContent =
            `${space.name} (${space.code}) • ${space.floor}` +
            (isMaint ? " — Maintenance" : "");
        directUnitSelect.appendChild(option);
    });

    if (selectedUnitId !== null && matchingSpaces.some((s) => String(s.unit_id).toUpperCase() === String(selectedUnitId).toUpperCase())) {
        directUnitSelect.value = String(selectedUnitId);
    } else {
        directUnitSelect.value = "";
        if (!hasPreselectedUnit) {
            selectedUnitId = null;
            selectedDirectSpace = null;
        }
    }
}

function initDirectSpaceSelector() {
    if (!directSpaceSelector || !directSpaceType || !directUnitSelect) return;

    if (hasPreselectedUnit) {
        directSpaceSelector.classList.add("hidden");
        return;
    }

    directSpaceSelector.classList.remove("hidden");
    directSpaceType.value = selectedSpaceType;
    populateDirectUnitOptions();

    directSpaceType.addEventListener("change", function () {
        selectedSpaceType = this.value === "meeting" ? "meeting" : "individual";
        selectedUnitId = null;
        selectedDirectSpace = null;
        populateDirectUnitOptions();
        updateSummary();
        updateSelectedDeskNotice();
    });

    directUnitSelect.addEventListener("change", function () {
        const val = this.value.trim();
        if (!val) {
            selectedUnitId = null;
            selectedDirectSpace = null;
        } else {
            selectedUnitId = val;
            selectedDirectSpace =
                allSpaces.find((s) => String(s.unit_id).toUpperCase() === val.toUpperCase()) || null;
        }
        updateSummary();
        updateSelectedDeskNotice();
    });
}

function getSelectedSpaceLabel() {
    if (selectedUnitId === null || String(selectedUnitId).trim() === "") {
        return (spaceNames[selectedSpaceType] || "Individual Desk") + " (Otomatis pilih unit kosong)";
    }

    const activeSpace = selectedDirectSpace || serverSelectedSpace;
    if (activeSpace && activeSpace.name) {
        return activeSpace.name + " (" + activeSpace.code + ")";
    }

    if (selectedSpaceType === "meeting" || String(selectedUnitId).toUpperCase().startsWith("MR-")) {
        return "Meeting Room - " + String(selectedUnitId).toUpperCase();
    }

    return "Individual Desk - Meja #" + selectedUnitId;
}

function getSelectedPrice() {
    const activeSpace = selectedDirectSpace || serverSelectedSpace;
    if (activeSpace && Number(activeSpace.price) > 0) {
        return Number(activeSpace.price);
    }

    if (hasPreselectedUnit && deskSelection && Number(deskSelection.customPrice) > 0) {
        return Number(deskSelection.customPrice);
    }

    const defaultPrices = serverConfig.defaultPrices || { individual: 15000, meeting: 40000 };
    return Number(defaultPrices[selectedSpaceType] || 15000);
}

function formatEndTime(startTimeStr, durationHours) {
    if (!startTimeStr || !/^\d{2}:\d{2}$/.test(startTimeStr)) return "";
    const parts = startTimeStr.split(":").map(Number);
    const totalMinutes = (parts[0] || 0) * 60 + (parts[1] || 0) + Number(durationHours || 0) * 60;
    const endH = String(Math.floor(totalMinutes / 60)).padStart(2, "0");
    const endM = String(totalMinutes % 60).padStart(2, "0");
    return `${endH}:${endM}`;
}

function updateSelectedDeskNotice() {
    if (!selectedNotice || !selectedSummary) return;

    if (selectedUnitId === null || String(selectedUnitId).trim() === "") {
        selectedNotice.classList.add("hidden");
        return;
    }

    const dateVal = bookingDate ? bookingDate.value : "";
    const timeVal = startTime ? startTime.value : "";
    const durVal = durationInput ? Number(durationInput.value || 1) : 1;
    const endTimeStr = formatEndTime(timeVal, durVal);

    selectedNotice.classList.remove("hidden");
    selectedSummary.textContent =
        getSelectedSpaceLabel() +
        (dateVal ? " • " + dateVal : "") +
        (timeVal ? " • " + timeVal + (endTimeStr ? " - " + endTimeStr : "") + " WIB" : "") +
        ` (${durVal} jam)`;
}

// ==========================================
// SISTEM REWARDS (TERHUBUNG KE MYSQL USERS.POINTS)
// ==========================================

const availablePoints = document.getElementById("availablePoints");
const usePointsCheckbox = document.getElementById("usePoints");
const redeemControls = document.getElementById("redeemControls");
const redeemPointsInput = document.getElementById("redeemPoints");
const useAllPointsButton = document.getElementById("useAllPoints");

let currentSubtotal = 0;
let currentRedeemedPoints = 0;
let currentDiscount = 0;
let currentTotal = 0;

function updateAvailablePoints() {
    const balance = getRewardPoints();
    availablePoints.textContent = balance.toLocaleString("id-ID");
    redeemPointsInput.max = balance;
}

function calculateReward() {
    currentSubtotal = getSelectedPrice() * Number(durationInput.value);

    const balance = getRewardPoints();
    let requestedPoints = 0;

    if (usePointsCheckbox.checked) {
        requestedPoints = Math.max(
            0,
            Math.floor(Number(redeemPointsInput.value) || 0)
        );
    }

    const maximumPoints = Math.floor(currentSubtotal / POINT_VALUE);

    currentRedeemedPoints = Math.min(requestedPoints, balance, maximumPoints);
    currentDiscount = Math.min(currentRedeemedPoints * POINT_VALUE, currentSubtotal);
    currentTotal = Math.max(0, currentSubtotal - currentDiscount);

    redeemPointsInput.value = currentRedeemedPoints;

    return {
        subtotal: currentSubtotal,
        pointsUsed: currentRedeemedPoints,
        discount: currentDiscount,
        total: currentTotal
    };
}

function updateRewardSummary() {
    const balance = getRewardPoints();

    updateAvailablePoints();

    if (balance <= 0 || !serverConfig.isAuthenticated) {
        usePointsCheckbox.checked = false;
        usePointsCheckbox.disabled = balance <= 0;
        redeemPointsInput.value = 0;
        redeemPointsInput.disabled = true;
    } else {
        usePointsCheckbox.disabled = false;
        redeemPointsInput.disabled = false;
    }

    redeemControls.classList.toggle("hidden", !usePointsCheckbox.checked);

    const reward = calculateReward();

    document.getElementById("summaryPoints").textContent =
        reward.pointsUsed.toLocaleString("id-ID") + " Poin";
    document.getElementById("summaryDiscount").textContent =
        "- " + rupiah(reward.discount);
    document.getElementById("summarySubtotal").textContent =
        rupiah(reward.subtotal);
    document.getElementById("totalPrice").textContent =
        rupiah(reward.total);

    const estimatedPoints = Math.floor(
        (reward.total * CASHBACK_RATE) / POINT_VALUE
    );
    document.getElementById("estimatedEarnPoints").textContent =
        estimatedPoints.toLocaleString("id-ID");
}

usePointsCheckbox.addEventListener("change", function () {
    if (!this.checked) {
        redeemPointsInput.value = 0;
    }
    updateRewardSummary();
});

redeemPointsInput.addEventListener("input", updateRewardSummary);

useAllPointsButton.addEventListener("click", function () {
    const balance = getRewardPoints();
    const maximumPoints = Math.floor(currentSubtotal / POINT_VALUE);
    redeemPointsInput.value = Math.min(balance, maximumPoints);
    updateRewardSummary();
});

function updateSummary() {
    const price = getSelectedPrice();
    const duration = Number(durationInput.value);

    document.getElementById("summarySpace").textContent = getSelectedSpaceLabel();
    document.getElementById("summaryPrice").textContent = rupiah(price);
    document.getElementById("summaryDuration").textContent = duration + " jam";

    updateRewardSummary();
}

// ==========================================
// METODE PEMBAYARAN
// ==========================================

function updatePaymentView() {
    document.querySelectorAll(".payment-option").forEach(function (option) {
        const radio = option.querySelector("input");
        option.classList.toggle("border-red-500", radio.checked);
        option.classList.toggle("bg-red-50", radio.checked);
        option.classList.toggle("border-slate-200", !radio.checked);
    });
}

// ==========================================
// TANGGAL DAN PILIHAN MEJA AWAL
// ==========================================

function setTodayAsMinimum() {
    const now = new Date();
    const today = new Date(
        now.getTime() - now.getTimezoneOffset() * 60000
    ).toISOString().split("T")[0];

    bookingDate.min = today;

    const selectedDate = deskSelection?.date;
    bookingDate.value = (selectedDate && selectedDate >= today) ? selectedDate : today;

    if (deskSelection) {
        if (deskSelection.time) {
            startTime.value = deskSelection.time;
        }

        if (deskSelection.duration) {
            durationInput.value = String(deskSelection.duration);
        }

        const customerName = document.getElementById("customerName");
        if (deskSelection.name && customerName && !customerName.value) {
            customerName.value = deskSelection.name;
        }
    }

    updateSelectedDeskNotice();

    bookingDate.readOnly = false;
    startTime.readOnly = false;
    durationInput.disabled = false;
}

bookingDate.addEventListener("change", updateSelectedDeskNotice);
startTime.addEventListener("change", updateSelectedDeskNotice);
startTime.addEventListener("input", updateSelectedDeskNotice);
durationInput.addEventListener("change", function () {
    updateSummary();
    updateSelectedDeskNotice();
});
document.querySelectorAll('input[name="paymentMethod"]').forEach(function (radio) {
    radio.addEventListener("change", updatePaymentView);
});

// ==========================================
// SUBMIT RESERVASI KE BACKEND MYSQL (POST /reservasi)
// ==========================================

bookingForm.addEventListener("submit", async function (event) {
    event.preventDefault();

    const name = document.getElementById("customerName").value.trim();
    const email = document.getElementById("customerEmail").value.trim();
    const date = bookingDate.value;
    const time = startTime.value;
    const duration = Number(durationInput.value);
    const method = document.querySelector('input[name="paymentMethod"]:checked').value;
    const provider = method === "cash" ? "Cash (bayar di lokasi)" : "Midtrans (Non-cash)";
    const reward = calculateReward();

    if (!name || !email || !date || !time) {
        alert("Mohon lengkapi semua data reservasi.");
        return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        alert("Format alamat email tidak valid.");
        return;
    }

    if (time < "08:00" || time > "16:00") {
        alert("Jam mulai reservasi harus berada antara pukul 08.00 sampai 16.00 WIB.");
        return;
    }

    const startDateTime = new Date(date + "T" + time + ":00");
    if (startDateTime < new Date()) {
        alert("Tanggal dan jam reservasi tidak boleh berada di waktu yang sudah lewat.");
        return;
    }

    const endHour = Number(time.slice(0, 2)) + Number(time.slice(3, 5)) / 60 + duration;
    if (endHour > 17) {
        alert("Durasi reservasi melewati jam operasional (maksimal sampai pukul 17.00 WIB).");
        return;
    }

    const originalButtonHTML = submitBookingButton ? submitBookingButton.innerHTML : "";
    if (submitBookingButton) {
        submitBookingButton.disabled = true;
        submitBookingButton.textContent = "Memproses Reservasi...";
    }

    try {
        const response = await fetch(serverConfig.storeUrl || "/reservasi", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": csrfToken
            },
            body: JSON.stringify({
                unit_id: selectedUnitId !== null ? String(selectedUnitId) : null,
                space_type: selectedSpaceType,
                customer_name: name,
                customer_email: email,
                booking_date: date,
                start_time: time,
                duration: duration,
                payment_method: method,
                payment_provider: provider,
                points_used: reward.pointsUsed
            })
        });

        const payload = await response.json();

        if (!response.ok || !payload.success) {
            const firstValidationError = payload.errors
                ? Object.values(payload.errors)[0]?.[0]
                : null;
            alert(firstValidationError || payload.message || "Gagal menyimpan reservasi.");
            return;
        }

        const data = payload.data;
        activeBookingCode = data.booking_code;
        activeSnapToken = data.snap_token || null;
        serverPointsBalance = Number(data.remaining_points ?? serverPointsBalance);

        localStorage.removeItem("UrbanSpaceSelectedDesk");
        sessionStorage.removeItem("UrbanPendingBooking");

        document.getElementById("resultBookingId").textContent = data.booking_code;
        document.getElementById("resultName").textContent =
            data.customer_name + " (" + data.customer_email + ")";
        document.getElementById("resultSchedule").textContent =
            data.space_name + " (" + data.space_code + ") • " +
            data.booking_date + " • " + data.start_time + " - " + data.end_time +
            " WIB (" + data.duration + " jam)";
        document.getElementById("resultPayment").textContent = data.payment_provider;
        document.getElementById("resultPointsUsed").textContent =
            Number(data.points_used || 0).toLocaleString("id-ID") + " Poin";
        document.getElementById("resultPointsEarned").textContent =
            "+" + Number(data.points_earned || 0).toLocaleString("id-ID") + " Poin";
        document.getElementById("resultTotal").textContent = rupiah(data.total_price);

        const statusBadge = document.getElementById("transactionStatus");
        statusBadge.textContent = "Menunggu pembayaran";
        statusBadge.className =
            "inline-flex w-fit items-center rounded-full bg-amber-100 px-4 py-2 text-xs font-bold text-amber-800";

        document.getElementById("resultNote").textContent =
            data.payment_method === "cash"
                ? "Reservasi telah tersimpan di sistem! Silakan lakukan pembayaran cash di lokasi Urban Space untuk diverifikasi oleh staf."
                : "Reservasi berhasil dibuat! Silakan selesaikan pembayaran melalui popup Midtrans.";

        if (viewInvoiceLink && serverConfig.konfirmasiUrl) {
            viewInvoiceLink.href = serverConfig.konfirmasiUrl + "?code=" + encodeURIComponent(data.booking_code);
        }

        simulatePaymentButton.classList.toggle("hidden", data.payment_method !== "noncash");
        simulatePaymentButton.disabled = false;
        simulatePaymentButton.textContent = activeSnapToken
            ? "Bayar Sekarang (Midtrans)"
            : "Konfirmasi Pembayaran";
        simulatePaymentButton.classList.remove("cursor-not-allowed", "opacity-60");

        bookingResult.classList.remove("hidden");
        bookingResult.scrollIntoView({ behavior: "smooth", block: "start" });

        updateRewardSummary();
        if (data.payment_method === "noncash" && activeSnapToken) {
            openMidtransPopup();
        }
    } catch (error) {
        console.error("Gagal mengirim reservasi:", error);
        alert("Terjadi kesalahan koneksi saat menyimpan reservasi.");
    } finally {
        if (submitBookingButton) {
            submitBookingButton.disabled = false;
            submitBookingButton.innerHTML = originalButtonHTML;
        }
    }
});

// ==========================================
// SIMULASI PEMBAYARAN NON-CASH KE BACKEND (PATCH /reservasi/{code}/pay)
// ==========================================

// ==========================================
// PEMBAYARAN MIDTRANS SNAP & VERIFIKASI OTOMATIS
// ==========================================

async function verifyMidtransPayment(silentIfPending = false) {
    if (!activeBookingCode) return false;

    const payUrl = (serverConfig.payUrlTemplate || "/reservasi/__CODE__/pay")
        .replace("__CODE__", encodeURIComponent(activeBookingCode));

    try {
        const response = await fetch(payUrl, {
            method: "PATCH",
            headers: {
                "Accept": "application/json",
                "X-CSRF-TOKEN": csrfToken
            }
        });

        const payload = await response.json();

        if (response.ok && payload.success && payload.payment_status === "verified") {
            const statusBadge = document.getElementById("transactionStatus");
            statusBadge.textContent = "Terverifikasi (Lunas)";
            statusBadge.className =
                "inline-flex w-fit items-center rounded-full bg-emerald-100 px-4 py-2 text-xs font-bold text-emerald-800";

            if (payload.data && payload.data.payment_provider) {
                document.getElementById("resultPayment").textContent = payload.data.payment_provider;
            }

            if (typeof payload.remaining_points === "number") {
                serverPointsBalance = payload.remaining_points;
                updateRewardSummary();
            }

            document.getElementById("resultNote").textContent =
                "Pembayaran Midtrans berhasil diverifikasi otomatis! Cashback poin telah ditambahkan ke akun kamu.";

            simulatePaymentButton.textContent = "Pembayaran Lunas";
            simulatePaymentButton.disabled = true;
            simulatePaymentButton.classList.add("cursor-not-allowed", "opacity-60");
            return true;
        }

        if (payload.payment_status === "cancelled") {
            const statusBadge = document.getElementById("transactionStatus");
            statusBadge.textContent = "Dibatalkan / Kadaluarsa";
            statusBadge.className =
                "inline-flex w-fit items-center rounded-full bg-red-100 px-4 py-2 text-xs font-bold text-red-700";
            alert(payload.message || "Pembayaran dibatalkan atau kadaluarsa.");
            return false;
        }

        if (!silentIfPending) {
            alert(payload.message || "Pembayaran belum diselesaikan di Midtrans.");
        }
        return false;
    } catch (error) {
        console.error("Gagal mengecek status pembayaran:", error);
        if (!silentIfPending) {
            alert("Terjadi kesalahan koneksi saat mengecek status pembayaran.");
        }
        return false;
    }
}

function openMidtransPopup() {
    if (!activeSnapToken || typeof window.snap === "undefined") {
        verifyMidtransPayment(false);
        return;
    }

    window.snap.pay(activeSnapToken, {
        onSuccess: function () {
            verifyMidtransPayment(false);
        },
        onPending: function () {
            document.getElementById("resultNote").textContent =
                "Menunggu pembayaran di Midtrans. Setelah membayar di Simulator Midtrans, klik tombol 'Bayar / Cek Status Midtrans' di atas.";
            simulatePaymentButton.disabled = false;
            simulatePaymentButton.textContent = "Bayar / Cek Status Midtrans";
        },
        onError: function () {
            alert("Terjadi kesalahan pada pembayaran Midtrans.");
            simulatePaymentButton.disabled = false;
            simulatePaymentButton.textContent = "Bayar Sekarang (Midtrans)";
        },
        onClose: function () {
            verifyMidtransPayment(true);
            simulatePaymentButton.disabled = false;
            if (!simulatePaymentButton.classList.contains("cursor-not-allowed")) {
                simulatePaymentButton.textContent = "Bayar / Cek Status Midtrans";
            }
        }
    });
}

simulatePaymentButton.addEventListener("click", async function () {
    if (!activeBookingCode) return;

    simulatePaymentButton.disabled = true;
    simulatePaymentButton.textContent = "Memeriksa status...";

    const alreadyPaid = await verifyMidtransPayment(true);
    if (alreadyPaid) return;

    simulatePaymentButton.disabled = false;
    simulatePaymentButton.textContent = "Bayar Sekarang (Midtrans)";
    openMidtransPopup();
});

// ==========================================
// INISIALISASI
// ==========================================

initDirectSpaceSelector();
setTodayAsMinimum();
updateAvailablePoints();
updateSummary();
updatePaymentView();
