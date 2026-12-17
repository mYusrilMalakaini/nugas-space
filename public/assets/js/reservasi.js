const bookingForm = document.getElementById("bookingForm");
const spaceType = document.getElementById("spaceType");
const durationInput = document.getElementById("duration");
const bookingDate = document.getElementById("bookingDate");
const startTime = document.getElementById("startTime");
const noncashOptions = document.getElementById("noncashOptions");
const paymentProvider = document.getElementById("paymentProvider");
const bookingResult = document.getElementById("bookingResult");
const simulatePaymentButton = document.getElementById("simulatePaymentButton");

const STORAGE_KEY = "UrbanSpaceTransactions";
const ADMIN_SPACES_KEY = "Urban_admin_spaces_v3";
const POINTS_KEY = "UrbanSpaceRewardPoints";

const POINT_VALUE = 50;
const CASHBACK_RATE = 0.10;

const spaceNames = {
    individual: "Individual Desk",
    meeting: "Meeting Room"
};

// ==========================================
// LOCAL STORAGE
// ==========================================

function readJSON(key, fallback) {
    try {
        const value = JSON.parse(localStorage.getItem(key));
        return value === null ? fallback : value;
    } catch (error) {
        return fallback;
    }
}

function getTransactions() {
    const transactions = readJSON(STORAGE_KEY, []);
    return Array.isArray(transactions) ? transactions : [];
}

function saveTransactions(transactions) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(transactions));
}

function getRewardPoints() {
    const points = Number(localStorage.getItem(POINTS_KEY));
    return Number.isFinite(points) ? Math.max(0, Math.floor(points)) : 0;
}

function saveRewardPoints(points) {
    localStorage.setItem(
        POINTS_KEY,
        String(Math.max(0, Math.floor(points)))
    );
}

function rupiah(amount) {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0
    }).format(amount);
}

// ==========================================
// PILIHAN MEJA
// ==========================================

let selectedDesk = readJSON("UrbanSpaceSelectedDesk", null);
let pendingBooking = null;

try {
    pendingBooking = JSON.parse(
        sessionStorage.getItem("UrbanPendingBooking") || "null"
    );
} catch (error) {
    pendingBooking = null;
}

const deskSelection = selectedDesk || pendingBooking;

const selectedUnitId = deskSelection
    ? (deskSelection.deskNumber ?? deskSelection.unitId ?? null)
    : null;

const isSelectedMeeting = Boolean(
    (deskSelection && deskSelection.spaceKey === "meeting") ||
    (
        selectedUnitId !== null &&
        String(selectedUnitId).toUpperCase().startsWith("MR-")
    )
);

function getSelectedSpaceLabel() {
    if (selectedUnitId === null) {
        return spaceNames[spaceType.value] || "Individual Desk";
    }

    if (isSelectedMeeting) {
        return "Meeting Room - " + String(selectedUnitId).toUpperCase();
    }

    return "Individual Desk - Meja #" + selectedUnitId;
}

function getAdminUnit(unitId) {
    if (unitId === null || unitId === undefined) return null;

    const list = readJSON(ADMIN_SPACES_KEY, []);

    if (!Array.isArray(list)) return null;

    const target = String(unitId).toUpperCase();

    return list.find(function(item) {
        return item &&
            String(item.unitId || "").toUpperCase() === target;
    }) || null;
}

function getSelectedPrice() {
    if (selectedUnitId !== null) {
        const adminUnit = getAdminUnit(selectedUnitId);

        if (adminUnit && Number(adminUnit.price) > 0) {
            return Number(adminUnit.price);
        }

        if (deskSelection && Number(deskSelection.customPrice) > 0) {
            return Number(deskSelection.customPrice);
        }
    }

    return Number(
        spaceType.options[spaceType.selectedIndex].dataset.price
    );
}

// ==========================================
// SISTEM REWARDS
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
    availablePoints.textContent = getRewardPoints().toLocaleString("id-ID");

    redeemPointsInput.max = getRewardPoints();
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

    // Maksimal diskon tidak boleh melebihi subtotal.
    const maximumPoints = Math.ceil(currentSubtotal / POINT_VALUE);

    currentRedeemedPoints = Math.min(
        requestedPoints,
        balance,
        maximumPoints
    );

    currentDiscount = Math.min(
        currentRedeemedPoints * POINT_VALUE,
        currentSubtotal
    );

    currentTotal = Math.max(
        0,
        currentSubtotal - currentDiscount
    );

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

    redeemControls.classList.toggle(
        "hidden",
        !usePointsCheckbox.checked
    );

    const reward = calculateReward();

    document.getElementById("summaryPoints").textContent =
        reward.pointsUsed.toLocaleString("id-ID") + " Poin";

    document.getElementById("summaryDiscount").textContent =
        "- " + rupiah(reward.discount);

    document.getElementById("summarySubtotal").textContent =
        rupiah(reward.subtotal);

    document.getElementById("totalPrice").textContent =
        rupiah(reward.total);

    // Cashback 10% dikonversi ke poin.
    const estimatedPoints = Math.floor(
        (reward.subtotal * CASHBACK_RATE) / POINT_VALUE
    );

    document.getElementById("estimatedEarnPoints").textContent =
        estimatedPoints.toLocaleString("id-ID");

    if (balance <= 0) {
        usePointsCheckbox.checked = false;
        redeemPointsInput.value = 0;
        redeemPointsInput.disabled = true;
    } else {
        redeemPointsInput.disabled = false;
    }
}

usePointsCheckbox.addEventListener("change", function() {
    if (!this.checked) {
        redeemPointsInput.value = 0;
    }

    updateRewardSummary();
});

redeemPointsInput.addEventListener("input", function() {
    updateRewardSummary();
});

useAllPointsButton.addEventListener("click", function() {
    const balance = getRewardPoints();
    const maximumPoints = Math.ceil(currentSubtotal / POINT_VALUE);

    redeemPointsInput.value = Math.min(balance, maximumPoints);

    updateRewardSummary();
});

function updateSummary() {
    const price = getSelectedPrice();
    const duration = Number(durationInput.value);

    document.getElementById("summarySpace").textContent =
        getSelectedSpaceLabel();

    document.getElementById("summaryPrice").textContent =
        rupiah(price);

    document.getElementById("summaryDuration").textContent =
        duration + " jam";

    updateRewardSummary();
}

// ==========================================
// METODE PEMBAYARAN
// ==========================================

function updatePaymentView() {
    const selectedMethod = document.querySelector(
        'input[name="paymentMethod"]:checked'
    ).value;

    noncashOptions.classList.toggle(
        "hidden",
        selectedMethod !== "noncash"
    );

    document.querySelectorAll(".payment-option").forEach(function(option) {
        const radio = option.querySelector("input");

        option.classList.toggle("border-red-500", radio.checked);
        option.classList.toggle("bg-red-50", radio.checked);
        option.classList.toggle("border-slate-200", !radio.checked);
    });
}

// ==========================================
// TANGGAL DAN PILIHAN MEJA
// ==========================================

function setTodayAsMinimum() {
    const now = new Date();

    const today = new Date(
        now.getTime() - now.getTimezoneOffset() * 60000
    ).toISOString().split("T")[0];

    bookingDate.min = today;

    const selectedDate = deskSelection?.date;

    bookingDate.value = (
        selectedDate && selectedDate >= today
    ) ? selectedDate : today;

    if (deskSelection) {
        spaceType.value = isSelectedMeeting ? "meeting" : "individual";
        spaceType.disabled = true;

        if (deskSelection.time) {
            startTime.value = deskSelection.time;
        }

        if (deskSelection.duration) {
            durationInput.value = String(deskSelection.duration);
        }

        const customerName = document.getElementById("customerName");

        if (deskSelection.name) {
            customerName.value = deskSelection.name;
        }

        const selectedNotice = document.getElementById("selectedDeskNotice");
        const selectedSummary = document.getElementById("selectedDeskSummary");

        if (selectedNotice && selectedSummary && selectedUnitId !== null) {
            selectedNotice.classList.remove("hidden");

            selectedSummary.textContent =
                getSelectedSpaceLabel() +
                (bookingDate.value ? " • " + bookingDate.value : "") +
                (startTime.value ? " • " + startTime.value + " WIB" : "");
        }
    }

    bookingDate.readOnly = false;
    startTime.readOnly = false;
    durationInput.disabled = false;
}

// ==========================================
// CEK KONFLIK RESERVASI
// ==========================================

function hasBookingConflict(unitId, date, time, duration, transactions) {
    const requestedStart =
        Number(time.slice(0, 2)) * 60 +
        Number(time.slice(3, 5));

    const requestedEnd = requestedStart + duration * 60;

    return transactions.some(function(item) {
        if (
            String(item.unitId || "").toUpperCase() !==
                String(unitId).toUpperCase() ||
            item.date !== date ||
            item.status === "Dibatalkan"
        ) {
            return false;
        }

        const existingTime = String(item.time || "00:00");

        const existingStart =
            Number(existingTime.slice(0, 2)) * 60 +
            Number(existingTime.slice(3, 5));

        const existingEnd =
            existingStart + Number(item.duration || 0) * 60;

        return (
            requestedStart < existingEnd &&
            existingStart < requestedEnd
        );
    });
}

// ==========================================
// EVENT LISTENER
// ==========================================

spaceType.addEventListener("change", updateSummary);

durationInput.addEventListener("change", updateSummary);

document.querySelectorAll(
    'input[name="paymentMethod"]'
).forEach(function(radio) {
    radio.addEventListener("change", updatePaymentView);
});

// ==========================================
// BUAT RESERVASI
// ==========================================

bookingForm.addEventListener("submit", function(event) {
    event.preventDefault();

    const name = document.getElementById("customerName").value.trim();
    const phone = document.getElementById("customerPhone").value.trim();

    const date = bookingDate.value;
    const time = startTime.value;
    const duration = Number(durationInput.value);

    const method = document.querySelector(
        'input[name="paymentMethod"]:checked'
    ).value;

    const provider = method === "cash"
        ? "Cash (bayar di lokasi)"
        : paymentProvider.value;

    const price = getSelectedPrice();
    const reward = calculateReward();

    const subtotal = price * duration;
    const pointsUsed = reward.pointsUsed;
    const discount = reward.discount;
    const total = reward.total;

    if (!name || !phone || !date || !time) {
        alert("Mohon lengkapi semua data reservasi.");
        return;
    }

    if (!/^[0-9+()\-\s]{9,20}$/.test(phone)) {
        alert("Nomor WhatsApp tidak valid.");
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

    const endHour =
        Number(time.slice(0, 2)) +
        Number(time.slice(3, 5)) / 60 +
        duration;

    if (endHour > 17) {
        alert("Durasi reservasi melewati jam operasional (maksimal sampai pukul 17.00 WIB).");
        return;
    }

    const adminUnit = getAdminUnit(selectedUnitId);

    if (adminUnit && adminUnit.status === "maintenance") {
        alert("Maaf, unit tersebut sedang dalam perbaikan (Maintenance). Silakan pilih unit lain.");
        return;
    }

    if (adminUnit && adminUnit.status === "occupied") {
        alert("Maaf, unit tersebut sedang tidak tersedia. Silakan kembali ke Fasilitas dan pilih unit lain.");
        return;
    }

    const transactions = getTransactions();

    if (
        selectedUnitId !== null &&
        hasBookingConflict(
            selectedUnitId,
            date,
            time,
            duration,
            transactions
        )
    ) {
        alert("Maaf, unit tersebut baru saja dipesan. Silakan kembali ke Fasilitas dan pilih unit lain.");
        return;
    }

    // Pastikan saldo masih cukup.
    if (pointsUsed > getRewardPoints()) {
        alert("Saldo poin tidak mencukupi. Silakan periksa kembali.");
        updateRewardSummary();
        return;
    }

    const bookingId = "NGS-" + Date.now().toString().slice(-8);

    const selectedSpaceName = getSelectedSpaceLabel();

    const pointsEarned = Math.floor(
        (subtotal * CASHBACK_RATE) / POINT_VALUE
    );

    const transaction = {
        id: bookingId,
        bookingId: bookingId,

        unitId: selectedUnitId !== null
            ? String(selectedUnitId).toUpperCase()
            : spaceType.value,

        deskNumber: selectedUnitId !== null
            ? String(selectedUnitId).toUpperCase()
            : null,

        name: name,
        phone: phone,

        space: selectedSpaceName,

        spaceKey: selectedUnitId !== null
            ? (isSelectedMeeting ? "meeting" : "individual")
            : spaceType.value,

        date: date,
        time: time,
        duration: duration,

        paymentMethod: method,
        paymentProvider: provider,

        pricePerHour: price,
        subtotal: subtotal,

        pointsUsed: pointsUsed,
        pointsRedeemed: pointsUsed,
        discount: discount,

        total: total,

        pointsEarned: pointsEarned,
        rewardProcessed: false,

        status: "Menunggu pembayaran",
        createdAt: new Date().toISOString()
    };

    // Kurangi saldo poin saat poin digunakan dalam reservasi.
    if (pointsUsed > 0) {
        saveRewardPoints(getRewardPoints() - pointsUsed);
    }

    transactions.unshift(transaction);

    saveTransactions(transactions);

    localStorage.setItem(
        "UrbanSpaceLastBooking",
        JSON.stringify(transaction)
    );

    localStorage.removeItem("UrbanSpaceSelectedDesk");
    sessionStorage.removeItem("UrbanPendingBooking");

    // ======================================
    // TAMPILKAN HASIL TRANSAKSI
    // ======================================

    document.getElementById("resultBookingId").textContent =
        bookingId;

    document.getElementById("resultName").textContent =
        name + " (" + phone + ")";

    document.getElementById("resultSchedule").textContent =
        selectedSpaceName +
        " • " + date +
        " • " + time +
        " (" + duration + " jam)";

    document.getElementById("resultPayment").textContent =
        provider;

    document.getElementById("resultPointsUsed").textContent =
        pointsUsed.toLocaleString("id-ID") + " Poin";

    document.getElementById("resultPointsEarned").textContent =
        "+" + pointsEarned.toLocaleString("id-ID") + " Poin";

    document.getElementById("resultTotal").textContent =
        rupiah(total);

    document.getElementById("transactionStatus").textContent =
        transaction.status;

    document.getElementById("resultNote").textContent =
        method === "cash"
            ? "Silakan lakukan pembayaran cash di lokasi Urban Space. Cashback poin akan diberikan setelah pembayaran dikonfirmasi admin."
            : "Lakukan pembayaran sesuai metode yang dipilih, lalu tekan tombol simulasi. Setelah simulasi berhasil, cashback poin akan ditambahkan. Ini masih prototype frontend.";

    simulatePaymentButton.classList.toggle(
        "hidden",
        method !== "noncash"
    );

    simulatePaymentButton.disabled = false;

    simulatePaymentButton.textContent =
        "Simulasikan pembayaran berhasil";

    simulatePaymentButton.classList.remove(
        "cursor-not-allowed",
        "opacity-60"
    );

    bookingResult.classList.remove("hidden");

    bookingResult.scrollIntoView({
        behavior: "smooth",
        block: "start"
    });

    // Perbarui saldo setelah poin digunakan.
    updateAvailablePoints();
});

// ==========================================
// SIMULASI PEMBAYARAN BERHASIL
// ==========================================

simulatePaymentButton.addEventListener("click", function() {
    const savedBooking = readJSON("UrbanSpaceLastBooking", null);

    if (!savedBooking) return;

    const transactions = getTransactions();

    const index = transactions.findIndex(function(item) {
        return (
            item.id === savedBooking.id ||
            item.bookingId === savedBooking.bookingId
        );
    });

    if (index < 0) return;

    const transaction = transactions[index];

    // Hindari cashback diberikan dua kali.
    if (!transaction.rewardProcessed) {
        const currentBalance = getRewardPoints();

        saveRewardPoints(
            currentBalance + Number(transaction.pointsEarned || 0)
        );

        transaction.rewardProcessed = true;
    }

    transaction.status = "Menunggu verifikasi";
    transaction.paymentNote =
        "Pembayaran disimulasikan oleh pengguna";

    saveTransactions(transactions);

    savedBooking.status = "Menunggu verifikasi";
    savedBooking.rewardProcessed = true;

    localStorage.setItem(
        "UrbanSpaceLastBooking",
        JSON.stringify(savedBooking)
    );

    const statusBadge = document.getElementById("transactionStatus");

    statusBadge.textContent = "Menunggu verifikasi";

    statusBadge.className =
        "inline-flex w-fit items-center rounded-full bg-emerald-100 px-4 py-2 text-xs font-bold text-emerald-800";

    document.getElementById("resultNote").textContent =
        "Pembayaran disimulasikan dan menunggu verifikasi admin. Cashback poin telah ditambahkan ke saldo rewards. Ini masih prototype frontend.";

    simulatePaymentButton.disabled = true;

    simulatePaymentButton.textContent =
        "Pembayaran disimulasikan";

    simulatePaymentButton.classList.add(
        "cursor-not-allowed",
        "opacity-60"
    );

    updateAvailablePoints();
});

// ==========================================
// INISIALISASI
// ==========================================

setTodayAsMinimum();

updateAvailablePoints();

updateSummary();

updatePaymentView();
