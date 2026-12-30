const serverData = window.bookingPageData || {};
const POINT_VALUE = 50;

function escapeHTML(value) {
  return String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[char]));
}

function isSessionCompleted(rawDate, endStr) {
  if (!rawDate || rawDate === '-' || !endStr) return false;
  const parsedEnd = new Date(rawDate + 'T' + endStr + ':00+07:00');
  if (Number.isNaN(parsedEnd.getTime())) return false;
  return Date.now() > parsedEnd.getTime();
}

function mapServerBookingToInvoice(tx) {
  const rawStatus = String(tx.status || 'pending_payment');
  const isVerified = rawStatus === 'verified';
  const isCancelled = rawStatus === 'cancelled';
  const isWaiting = rawStatus === 'waiting_verification';

  function normalizeBookingDate(value) {
    if (!value) return '-';

    const dateValue = String(value).trim();

    if (/^\d{4}-\d{2}-\d{2}$/.test(dateValue)) {
      return dateValue;
    }

    const parsedDate = new Date(dateValue);

    if (Number.isNaN(parsedDate.getTime())) {
      return dateValue.slice(0, 10);
    }

    const parts = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Jakarta',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit'
    }).formatToParts(parsedDate);

    const getPart = type =>
      parts.find(part => part.type === type)?.value;

    return `${getPart('year')}-${getPart('month')}-${getPart('day')}`;
  }

  const rawDate = normalizeBookingDate(tx.booking_date);
  const startStr = tx.start_time ? String(tx.start_time).slice(0, 5) : '-';
  const endStr = tx.end_time ? String(tx.end_time).slice(0, 5) : '';
  const completed = isVerified && isSessionCompleted(rawDate, endStr);

  const status = isCancelled
    ? 'cancelled'
    : (completed ? 'completed' : (isVerified ? 'active' : 'pending'));

  const statusLabel = isCancelled
    ? 'DIBATALKAN'
    : (completed
      ? 'SELESAI'
      : (isVerified
        ? 'LUNAS / PAID'
        : (isWaiting ? 'MENUNGGU VERIFIKASI' : 'MENUNGGU PEMBAYARAN')));

  const space = tx.space || {};
  const duration = Math.max(1, Number(tx.duration || 1));
  const total = Number(tx.total_price || 0);

  const snapshotRate = Number(tx.unit_price || 0);
  const pointsUsed = Math.max(0, Number(tx.points_used || 0));

  let rate = snapshotRate;
  if (rate <= 0) {
    rate = Number(space.price) > 0
      ? Number(space.price)
      : Math.round(total / duration);
  }

  const subtotal = rate * duration;
  const discount = pointsUsed > 0
    ? Math.min(pointsUsed * POINT_VALUE, subtotal)
    : Math.max(0, subtotal - total);

  const rawUnitId = String(space.unit_id || '').toUpperCase();
  const isMeetingUnit = rawUnitId.startsWith('MR-') || space.category === 'Meeting Room';
  const deskNum = Number(rawUnitId);

  const zone = space.floor
    ? (isMeetingUnit ? `${space.floor} • Meeting Room` : space.floor)
    : (isMeetingUnit
      ? 'Lantai 1 • Meeting Room'
      : (!Number.isNaN(deskNum) && deskNum > 0
        ? (deskNum <= 39
          ? 'Lantai 1 • Non-Smoking Indoor'
          : (deskNum >= 63
            ? 'Lantai 2 • Smoking Indoor'
            : 'Lantai 2 • Non-Smoking Indoor'))
        : 'Lantai 1'));

  const schedule = rawDate + ' • ' + startStr +
    (endStr ? (' - ' + endStr) : '') +
    ' WIB (' + duration + ' Jam)';

  const phoneClean = tx.customer_phone && tx.customer_phone !== '-'
    ? tx.customer_phone
    : null;

  const facilitiesText = Array.isArray(space.facilities)
    ? space.facilities.join(', ')
    : (space.facilities || 'WiFi up to 200 Mbps, Colokan Personal, AC Dingin');

  const code = String(tx.booking_code || ('NGS-' + tx.id));

  return {
    id: code,
    bookingCode: code,
    checkinCode: 'CHK-' + code.replace(/^NGS-/, ''),
    dateIssued: tx.created_at
      ? new Date(tx.created_at).toLocaleString('id-ID')
      : '-',
    custName: tx.customer_name || '-',
    custOrg: 'Member Urban Space',
    custContact: [tx.customer_email, phoneClean].filter(Boolean).join(' • ') || '-',
    email: tx.customer_email || '',
    deskName: space.name
      ? (space.name + (space.code ? ' (' + space.code + ')' : ''))
      : ('Unit ' + (rawUnitId || '-')),
    deskType: space.category || (isMeetingUnit ? 'Meeting Room' : 'Individual Desk'),
    facilities: facilitiesText,
    zone: zone,
    schedule: schedule,
    rawDate: rawDate,
    endStr: endStr,
    rate: rate,
    duration: duration,
    subtotal: subtotal,
    pointsUsed: pointsUsed,
    discount: discount,
    pointsEarned: Number(tx.points_earned || 0),
    total: total,
    paymentMethodKey: tx.payment_method || 'cash',
    paymentMethod: tx.payment_provider ||
      (tx.payment_method === 'cash'
        ? 'Cash (bayar di lokasi)'
        : 'Midtrans (Non-cash)'),
    snapToken: tx.snap_token || null,
    rawStatus: rawStatus,
    status: status,
    statusLabel: statusLabel
  };
}

function loadBookingsForInvoice() {
  if (Array.isArray(serverData.bookings)) {
    return serverData.bookings.map(mapServerBookingToInvoice);
  }
  return [];
}

const bookingHistoryData = loadBookingsForInvoice();

let notificationsData = Array.isArray(serverData.notifications)
  ? serverData.notifications.map(n => ({
      id: n.id,
      type: n.type || 'info',
      title: n.title || 'Notifikasi Reservasi',
      desc: n.description || '',
      unread: !n.is_read,
      time: n.created_at ? new Date(n.created_at).toLocaleString('id-ID') : '-',
      invoiceId: n.booking && n.booking.booking_code
        ? n.booking.booking_code
        : ''
    }))
  : [];

let currentUserPoints = typeof serverData.userPoints === 'number'
  ? serverData.userPoints
  : 0;

const requestedCode =
  new URLSearchParams(window.location.search).get('code') ||
  serverData.selectedCode ||
  '';

let activeInvoice = (requestedCode
  ? bookingHistoryData.find(item =>
      item.bookingCode === requestedCode || item.id === requestedCode)
  : null) || bookingHistoryData[0] || null;

let currentFilter = 'all';

const navTabInvoice = document.getElementById('nav-tab-invoice');
const navTabHistory = document.getElementById('nav-tab-history');
const navTabNotif = document.getElementById('nav-tab-notif');

const sectionInvoice = document.getElementById('section-invoice');
const sectionHistory = document.getElementById('section-history');
const sectionNotif = document.getElementById('section-notif');

const toastPopup = document.getElementById('toast-popup');
const toastTitle = document.getElementById('toast-title');
const toastMessage = document.getElementById('toast-message');
const toastIcon = document.getElementById('toast-icon');
const payPendingBtn = document.getElementById('btn-pay-pending');

function switchTab(tabName) {
  const activeCls = 'rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition flex items-center gap-1.5';
  const inactiveCls = 'rounded-lg px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900 flex items-center gap-1.5';

  navTabInvoice.className = tabName === 'invoice' ? activeCls : inactiveCls;
  navTabHistory.className = tabName === 'history' ? activeCls : inactiveCls;
  navTabNotif.className = tabName === 'notif'
    ? activeCls + ' relative'
    : inactiveCls + ' relative';

  sectionInvoice.classList.toggle('hidden', tabName !== 'invoice');
  sectionHistory.classList.toggle('hidden', tabName !== 'history');
  sectionNotif.classList.toggle('hidden', tabName !== 'notif');
}

navTabInvoice.addEventListener('click', () => switchTab('invoice'));
navTabHistory.addEventListener('click', () => switchTab('history'));
navTabNotif.addEventListener('click', () => switchTab('notif'));

let toastTimer = null;

function hideToast() {
  toastPopup.classList.remove('translate-y-0', 'opacity-100');
  toastPopup.classList.add('translate-y-24', 'opacity-0', 'pointer-events-none');

  if (toastTimer) {
    clearTimeout(toastTimer);
    toastTimer = null;
  }
}

function showToast(title, msg, isSuccess = true) {
  if (toastTimer) {
    clearTimeout(toastTimer);
    toastTimer = null;
  }

  toastTitle.textContent = title;
  toastMessage.textContent = msg;
  toastIcon.textContent = isSuccess ? '✓' : '!';

  toastIcon.className = isSuccess
    ? 'w-8 h-8 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold shrink-0'
    : 'w-8 h-8 rounded-full bg-amber-500/20 text-amber-400 flex items-center justify-center font-bold shrink-0';

  toastPopup.classList.remove('translate-y-24', 'opacity-0', 'pointer-events-none');
  toastPopup.classList.add('translate-y-0', 'opacity-100');

  toastTimer = setTimeout(hideToast, 4000);
}

document.getElementById('btn-close-toast').addEventListener('click', hideToast);

function renderInvoice(item) {
  activeInvoice = item || null;

  const fields = {
    'inv-code': item ? item.id : 'Belum tersedia',
    'inv-date-issued': item
      ? ('Diterbitkan: ' + item.dateIssued)
      : 'Invoice akan diterbitkan setelah reservasi tersimpan.',
    'inv-cust-name': item ? item.custName : 'Belum ada data pemesan',
    'inv-cust-org': item ? item.custOrg : '—',
    'inv-cust-contact': item ? item.custContact : '—',
    'inv-space-name': item
      ? (item.deskName + ' — ' + item.deskType)
      : 'Belum ada data tempat',
    'inv-zone': item ? item.zone : '—',
    'inv-schedule': item ? item.schedule : '—',
    'inv-checkin-code': item ? item.checkinCode : '—',
    'inv-payment-method': item ? item.paymentMethod : '—',
    'inv-item-title': item
      ? ('Sewa ' + item.deskName + ' - ' + item.deskType)
      : 'Belum ada layanan',
    'inv-item-facilities': item
      ? ('Fasilitas: ' + item.facilities)
      : 'Fasilitas: WiFi up to 200 Mbps, Colokan Personal, AC Dingin',
    'inv-item-rate': item
      ? ('IDR ' + item.rate.toLocaleString('id-ID'))
      : '—',
    'inv-item-duration': item ? (item.duration + ' Jam') : '—',
    'inv-item-subtotal': item
      ? ('IDR ' + (item.subtotal ?? item.total).toLocaleString('id-ID'))
      : '—',
    'inv-sum-sub': item
      ? ('IDR ' + (item.subtotal ?? item.total).toLocaleString('id-ID'))
      : '—',
    'inv-sum-disc': item
      ? (item.discount > 0
        ? ('- IDR ' + item.discount.toLocaleString('id-ID'))
        : 'IDR 0')
      : '—',
    'inv-sum-points': item
      ? ('+' + item.pointsEarned.toLocaleString('id-ID') + ' Poin')
      : '—',
    'inv-sum-total': item
      ? ('IDR ' + item.total.toLocaleString('id-ID'))
      : '—'
  };

  Object.entries(fields).forEach(([id, value]) => {
    const element = document.getElementById(id);
    if (element) element.textContent = value;
  });

  const qrBox = document.getElementById('inv-qr-placeholder');

  if (qrBox) {
    if (item && (item.status === 'active' || item.status === 'completed')) {
      qrBox.className = 'flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-md border border-emerald-200 bg-emerald-50 text-center text-[9px] font-bold text-emerald-700';
      qrBox.innerHTML = '<i class="fa-solid fa-qrcode text-xl text-emerald-600"></i><span class="mt-0.5">VALID</span>';
    } else if (item && item.status === 'pending') {
      qrBox.className = 'flex h-16 w-16 shrink-0 items-center justify-center rounded-md border border-dashed border-amber-300 bg-amber-50 text-center text-[9px] font-semibold text-amber-700';
      qrBox.innerHTML = 'Menunggu<br>Bayar';
    } else {
      qrBox.className = 'flex h-16 w-16 shrink-0 items-center justify-center rounded-md border border-dashed border-slate-300 bg-slate-50 text-center text-[9px] font-semibold text-slate-400';
      qrBox.innerHTML = 'QR<br>Belum tersedia';
    }
  }

  const banner = document.getElementById('confirmation-banner');
  const iconBox = document.getElementById('banner-icon-box');
  const heading = document.getElementById('banner-heading');
  const pill = document.getElementById('banner-pill');
  const subtext = document.getElementById('banner-subtext');
  const emailButton = document.getElementById('btn-email-share');
  const copyButton = document.getElementById('btn-copy-inv');

  if (payPendingBtn) {
    const canPayPending = Boolean(
      item && item.status === 'pending' && item.paymentMethodKey === 'noncash'
    );

    payPendingBtn.classList.toggle('hidden', !canPayPending);
    payPendingBtn.classList.toggle('flex', canPayPending);
    payPendingBtn.disabled = false;
  }

  if (!item) {
    banner.className = 'no-print bg-slate-50 border border-slate-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm';
    iconBox.className = 'w-10 h-10 rounded-lg bg-slate-500 text-white flex items-center justify-center text-lg font-bold shrink-0 shadow-sm';
    iconBox.textContent = 'i';
    heading.textContent = 'Belum Ada Reservasi';
    pill.className = 'hidden';
    pill.textContent = '';
    subtext.textContent = 'Data invoice dan QR Check-In akan muncul otomatis setelah kamu menyelesaikan reservasi.';

    if (emailButton) emailButton.disabled = true;
    if (copyButton) copyButton.disabled = true;

    return;
  }

  if (emailButton) emailButton.disabled = !item.email;
  if (copyButton) copyButton.disabled = false;

  if (item.status === 'active' || item.status === 'completed') {
    banner.className = 'no-print bg-emerald-50 border border-emerald-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm';
    iconBox.className = 'w-10 h-10 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-lg font-bold shrink-0 shadow-sm';
    iconBox.textContent = '✓';
    heading.textContent = item.status === 'completed'
      ? 'Sesi Booking Selesai'
      : 'Reservasi Terkonfirmasi!';
    pill.className = 'px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold uppercase tracking-wider';
    pill.textContent = item.statusLabel;
    subtext.textContent = item.status === 'completed'
      ? 'Sesi pemesanan telah selesai. Terima kasih telah menggunakan Urban Space.'
      : 'Bukti reservasi tersedia. Tunjukkan kode Check-In kepada staf saat tiba.';
  } else if (item.status === 'pending') {
    banner.className = 'no-print bg-amber-50 border border-amber-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm';
    iconBox.className = 'w-10 h-10 rounded-lg bg-amber-600 text-white flex items-center justify-center text-lg font-bold shrink-0 shadow-sm';
    iconBox.textContent = '!';
    heading.textContent = 'Menunggu Pembayaran';
    pill.className = 'px-2.5 py-0.5 rounded-full bg-amber-600 text-white text-[10px] font-bold uppercase tracking-wider';
    pill.textContent = item.statusLabel;
    subtext.textContent = item.paymentMethodKey === 'noncash'
      ? 'Selesaikan pembayaran Midtrans atau klik tombol Bayar / Cek Status Pembayaran di sebelah kanan.'
      : 'Silakan lakukan pembayaran cash di lokasi Urban Space untuk diverifikasi staf.';
  } else {
    banner.className = 'no-print bg-slate-100 border border-slate-300 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm';
    iconBox.className = 'w-10 h-10 rounded-lg bg-slate-500 text-white flex items-center justify-center text-lg font-bold shrink-0 shadow-sm';
    iconBox.textContent = '✕';
    heading.textContent = 'Reservasi Dibatalkan';
    pill.className = 'px-2.5 py-0.5 rounded-full bg-slate-600 text-white text-[10px] font-bold uppercase tracking-wider';
    pill.textContent = item.statusLabel;
    subtext.textContent = 'Pemesanan ini telah dibatalkan.';
  }
}

async function checkOrResumeMidtransPayment(invoiceItem, openSnapIfPending = true) {
  if (!invoiceItem || invoiceItem.paymentMethodKey !== 'noncash') return;

  const payUrl = (serverData.payUrlTemplate || '/reservasi/__CODE__/pay')
    .replace('__CODE__', encodeURIComponent(invoiceItem.bookingCode));

  if (payPendingBtn) payPendingBtn.disabled = true;

  try {
    const response = await fetch(payUrl, {
      method: 'PATCH',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': serverData.csrfToken || ''
      }
    });

    const payload = await response.json();

    if (response.ok && payload.success && payload.payment_status === 'verified') {
      const completed = isSessionCompleted(invoiceItem.rawDate, invoiceItem.endStr);

      invoiceItem.rawStatus = 'verified';
      invoiceItem.status = completed ? 'completed' : 'active';
      invoiceItem.statusLabel = completed ? 'SELESAI' : 'LUNAS / PAID';

      if (payload.data && payload.data.payment_provider) {
        invoiceItem.paymentMethod = payload.data.payment_provider;
      }

      if (typeof payload.remaining_points === 'number') {
        currentUserPoints = payload.remaining_points;
      }

      renderInvoice(invoiceItem);
      renderHistory();

      showToast(
        'Pembayaran Terverifikasi',
        'Pembayaran berhasil diverifikasi otomatis oleh Midtrans.'
      );

      return;
    }

    if (payload.payment_status === 'cancelled') {
      invoiceItem.rawStatus = 'cancelled';
      invoiceItem.status = 'cancelled';
      invoiceItem.statusLabel = 'DIBATALKAN';

      if (typeof payload.remaining_points === 'number') {
        currentUserPoints = payload.remaining_points;
      }

      renderInvoice(invoiceItem);
      renderHistory();

      showToast(
        'Reservasi Dibatalkan',
        payload.message || 'Pembayaran dibatalkan atau kadaluarsa.',
        false
      );

      return;
    }

    if (openSnapIfPending && invoiceItem.snapToken && typeof window.snap !== 'undefined') {
      window.snap.pay(invoiceItem.snapToken, {
        onSuccess: function () {
          checkOrResumeMidtransPayment(invoiceItem, false);
        },
        onPending: function () {
          showToast(
            'Menunggu Pembayaran',
            'Silakan selesaikan pembayaran di Midtrans, lalu klik Cek Status Pembayaran.',
            false
          );
        },
        onError: function () {
          showToast(
            'Pembayaran Gagal',
            'Terjadi kesalahan pada sesi pembayaran Midtrans.',
            false
          );
        },
        onClose: function () {
          checkOrResumeMidtransPayment(invoiceItem, false);
        }
      });
    } else {
      showToast(
        'Belum Lunas',
        payload.message || 'Pembayaran belum selesai di Midtrans.',
        false
      );
    }
  } catch (error) {
    console.error('Gagal mengecek pembayaran:', error);

    showToast(
      'Gagal Memeriksa Status',
      'Terjadi kesalahan koneksi saat memeriksa status pembayaran.',
      false
    );
  } finally {
    if (payPendingBtn) payPendingBtn.disabled = false;
  }
}

if (payPendingBtn) {
  payPendingBtn.addEventListener('click', () => {
    if (activeInvoice) {
      checkOrResumeMidtransPayment(activeInvoice, true);
    }
  });
}

document.getElementById('btn-copy-inv').addEventListener('click', () => {
  if (!activeInvoice) {
    showToast(
      'Invoice Belum Tersedia',
      'Lakukan reservasi terlebih dahulu.',
      false
    );
    return;
  }

  const code = activeInvoice.id;

  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(code).then(() => {
      showToast(
        'Nomor Invoice Disalin',
        'Kode ' + code + ' berhasil disalin ke clipboard.'
      );
    }).catch(() => {});
  } else {
    showToast('Nomor Invoice', 'Kode: ' + code);
  }
});

document.getElementById('btn-print-page').addEventListener('click', () => {
  window.print();
});

// KIRIM E-TICKET & INVOICE RESMI MELALUI LARAVEL SMTP
document.getElementById('btn-email-share').addEventListener('click', async () => {
  const emailButton = document.getElementById('btn-email-share');

  if (!activeInvoice) {
    showToast(
      'Invoice Belum Tersedia',
      'Lakukan reservasi terlebih dahulu.',
      false
    );
    return;
  }

  if (!activeInvoice.email) {
    showToast(
      'Email Belum Tersedia',
      'Alamat email belum tersimpan pada data reservasi.',
      false
    );
    return;
  }

  const urlTemplate = serverData.sendEmailUrlTemplate || serverData.emailUrlTemplate || '/konfirmasi/__CODE__/send-email';
  const code = activeInvoice.bookingCode || activeInvoice.id;
  if (!code) {
    showToast(
      'Data Tidak Lengkap',
      'Kode booking tidak ditemukan pada invoice ini.',
      false
    );
    return;
  }

  const originalContent = emailButton ? emailButton.innerHTML : '';

  try {
    if (emailButton) {
      emailButton.disabled = true;
      emailButton.innerHTML =
        '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Mengirim E-Ticket...';
    }

    const response = await fetch(
      urlTemplate.replace('__CODE__', encodeURIComponent(code)),
      {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': serverData.csrfToken || ''
        }
      }
    );

    const payload = await response.json().catch(() => ({}));

    if (!response.ok || !payload.success) {
      showToast(
        'Gagal Mengirim Email',
        payload.message || 'Tidak dapat mengirim email E-Ticket saat ini.',
        false
      );
      return;
    }

    showToast(
      'E-Ticket Terkirim!',
      payload.message || ('E-Ticket berhasil dikirim ke ' + activeInvoice.email + '.')
    );
  } catch (error) {
    console.error('Gagal mengirim email invoice:', error);
    showToast(
      'Kesalahan Koneksi',
      'Terjadi kesalahan jaringan saat mengirim email E-Ticket.',
      false
    );
  } finally {
    if (emailButton) {
      emailButton.disabled = false;
      emailButton.innerHTML = originalContent;
    }
  }
});

function getStatusBadgeClass(status) {
  if (status === 'active') return 'bg-emerald-50 text-emerald-700 border-emerald-200';
  if (status === 'pending') return 'bg-amber-50 text-amber-700 border-amber-200';
  if (status === 'completed') return 'bg-slate-100 text-slate-700 border-slate-200';
  return 'bg-red-50 text-red-700 border-red-200';
}

function renderHistory() {
  const container = document.getElementById('history-list-container');
  const query = document.getElementById('history-search').value.trim().toLowerCase();

  document.getElementById('stat-total-bookings').textContent =
    bookingHistoryData.length + ' Sesi';

  const totalHours = bookingHistoryData
    .filter(b => b.rawStatus === 'verified')
    .reduce((sum, b) => sum + Number(b.duration || 0), 0);

  document.getElementById('stat-total-hours').textContent = totalHours + ' Jam';

  document.getElementById('stat-total-points').textContent =
    currentUserPoints.toLocaleString('id-ID') + ' Poin';

  const filtered = bookingHistoryData.filter(item => {
    const matchFilter = currentFilter === 'all' || item.status === currentFilter;

    const matchQuery = !query ||
      item.id.toLowerCase().includes(query) ||
      item.deskName.toLowerCase().includes(query) ||
      item.deskType.toLowerCase().includes(query);

    return matchFilter && matchQuery;
  });

  if (filtered.length === 0) {
    container.innerHTML = `
      <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-500">
        Tidak ada riwayat reservasi yang cocok dengan filter ini.
      </div>
    `;
    return;
  }

  container.innerHTML = filtered.map(item => `
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm hover:border-red-500 transition flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="space-y-1.5">
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-mono text-xs font-bold text-slate-500">${escapeHTML(item.id)}</span>
          <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold uppercase tracking-wider ${getStatusBadgeClass(item.status)}">
            ${escapeHTML(item.statusLabel)}
          </span>
        </div>
        <div class="font-extrabold text-base text-slate-900">
          ${escapeHTML(item.deskName)} <span class="text-slate-400 font-semibold text-xs">&bull; ${escapeHTML(item.deskType)}</span>
        </div>
        <div class="text-xs text-slate-600">${escapeHTML(item.schedule)}</div>
        <div class="text-[11px] text-slate-400">${escapeHTML(item.zone)}</div>
      </div>

      <div class="flex flex-row md:flex-col items-center md:items-end justify-between gap-2 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100">
        <div class="text-left md:text-right">
          <div class="text-[11px] text-slate-400 font-medium">Total Biaya</div>
          <div class="text-lg font-extrabold text-red-600">IDR ${Number(item.total).toLocaleString('id-ID')}</div>
          ${item.pointsEarned > 0 && item.rawStatus === 'verified'
            ? `<div class="text-[10px] font-bold text-emerald-600">+${Number(item.pointsEarned).toLocaleString('id-ID')} Poin</div>`
            : ''}
        </div>

        <div class="flex flex-wrap items-center gap-2">
          ${item.status === 'pending' && item.paymentMethodKey === 'noncash'
            ? `<button type="button" class="btn-resume-pay px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition" data-id="${escapeHTML(item.id)}">Bayar / Cek Status</button>`
            : ''}

          <button type="button" class="btn-view-invoice px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition" data-id="${escapeHTML(item.id)}">
            Lihat Invoice
          </button>

          <a href="/fasilitas" class="px-3 py-2 rounded-lg bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold transition">
            Pesan Lagi
          </a>
        </div>
      </div>
    </div>
  `).join('');

  container.querySelectorAll('.btn-view-invoice').forEach(btn => {
    btn.addEventListener('click', e => {
      const id = e.currentTarget.getAttribute('data-id');
      const found = bookingHistoryData.find(x => x.id === id);

      if (found) {
        renderInvoice(found);
        switchTab('invoice');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  });

  container.querySelectorAll('.btn-resume-pay').forEach(btn => {
    btn.addEventListener('click', e => {
      const id = e.currentTarget.getAttribute('data-id');
      const found = bookingHistoryData.find(x => x.id === id);

      if (found) {
        renderInvoice(found);
        switchTab('invoice');
        checkOrResumeMidtransPayment(found, true);
      }
    });
  });
}

document.querySelectorAll('.filter-btn').forEach(btn => {
  btn.addEventListener('click', e => {
    document.querySelectorAll('.filter-btn').forEach(b => {
      b.className = 'filter-btn px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition';
    });

    e.currentTarget.className =
      'filter-btn px-3.5 py-2 rounded-lg bg-slate-900 text-white transition';

    currentFilter = e.currentTarget.getAttribute('data-filter');
    renderHistory();
  });
});

document.getElementById('history-search').addEventListener('input', renderHistory);

async function persistSingleNotificationRead(notifId) {
  if (!serverData.readOneUrlTemplate || !notifId) return false;

  const url = serverData.readOneUrlTemplate.replace(
    '__ID__',
    encodeURIComponent(String(notifId))
  );

  try {
    const response = await fetch(url, {
      method: 'PATCH',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': serverData.csrfToken || ''
      }
    });

    if (!response.ok) return false;

    const payload = await response.json();
    return Boolean(payload.success);

  } catch (error) {
    console.error('Gagal menyimpan status baca notifikasi:', error);
    return false;
  }
}

function renderNotifications() {
  const listEl = document.getElementById('notif-feed-list');
  const unreadCount = notificationsData.filter(n => n.unread).length;
  const badge = document.getElementById('notif-badge-count');

  badge.textContent = unreadCount;
  badge.classList.toggle('hidden', unreadCount === 0);

  if (notificationsData.length === 0) {
    listEl.innerHTML = `
      <div class="p-8 text-center text-xs text-slate-500">
        Belum ada notifikasi. Pemberitahuan akan muncul setelah ada aktivitas reservasi atau pembayaran.
      </div>
    `;
    return;
  }

  listEl.innerHTML = notificationsData.map(n => {
    let dotColor = 'bg-slate-400';

    if (n.type === 'success') dotColor = 'bg-emerald-500';
    if (n.type === 'warning') dotColor = 'bg-amber-600';
    if (n.type === 'info') dotColor = 'bg-red-600';

    return `
      <div class="p-5 transition ${n.unread ? 'bg-red-50' : 'bg-white'} hover:bg-slate-50 flex items-start justify-between gap-4">
        <div class="flex items-start gap-3">
          <span class="w-2.5 h-2.5 rounded-full mt-1.5 shrink-0 ${dotColor}"></span>
          <div class="space-y-1 text-xs">
            <div class="flex items-center gap-2">
              <span class="font-bold text-sm text-slate-900">${escapeHTML(n.title)}</span>
              ${n.unread
                ? '<span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[9px] font-bold uppercase">BARU</span>'
                : ''}
            </div>
            <p class="text-slate-600 leading-relaxed">${escapeHTML(n.desc)}</p>
            <div class="text-[11px] text-slate-400 pt-0.5">${escapeHTML(n.time)}</div>
          </div>
        </div>

        <button type="button" class="btn-notif-open shrink-0 px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-red-600 text-xs font-semibold text-slate-900 transition" data-id="${escapeHTML(n.id)}" data-inv="${escapeHTML(n.invoiceId)}">
          Buka Invoice
        </button>
      </div>
    `;
  }).join('');

  listEl.querySelectorAll('.btn-notif-open').forEach(btn => {
    btn.addEventListener('click', async e => {
      const nid = parseInt(e.currentTarget.getAttribute('data-id'), 10);
      const invId = e.currentTarget.getAttribute('data-inv');
      const notifObj = notificationsData.find(x => x.id === nid);

      if (notifObj && notifObj.unread) {
        const persisted = await persistSingleNotificationRead(nid);

        if (persisted) {
          notifObj.unread = false;
          renderNotifications();
        }
      }

      const foundInv = bookingHistoryData.find(x => x.id === invId);

      if (foundInv) {
        renderInvoice(foundInv);
        switchTab('invoice');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  });
}

document.getElementById('btn-mark-all-read').addEventListener('click', async () => {
  if (!serverData.readAllUrl) return;

  try {
    const response = await fetch(serverData.readAllUrl, {
      method: 'PATCH',
      headers: {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': serverData.csrfToken || ''
      }
    });

    const payload = await response.json().catch(() => ({}));

    if (!response.ok || !payload.success) {
      showToast(
        'Gagal Menyimpan',
        payload.message || 'Gagal menandai notifikasi sebagai dibaca.',
        false
      );
      return;
    }

    notificationsData.forEach(n => {
      n.unread = false;
    });

    renderNotifications();

    showToast(
      'Semua Dibaca',
      'Seluruh notifikasi konfirmasi telah ditandai sudah dibaca.'
    );

  } catch (error) {
    console.error('Gagal menandai notifikasi:', error);

    showToast(
      'Kesalahan Jaringan',
      'Tidak dapat menghubungi server. Coba lagi nanti.',
      false
    );
  }
});

renderInvoice(activeInvoice);
renderHistory();
renderNotifications();
