const serverData = window.bookingPageData || {};

function mapServerBookingToInvoice(tx) {
  const rawStatus = String(tx.status || 'pending_payment');
  const isVerified = rawStatus === 'verified';
  const isCancelled = rawStatus === 'cancelled';
  const isWaiting = rawStatus === 'waiting_verification';

  const status = isCancelled ? 'cancelled' : (isVerified ? 'active' : 'pending');
  const statusLabel = isCancelled
    ? 'DIBATALKAN'
    : (isVerified
      ? 'LUNAS / PAID'
      : (isWaiting ? 'MENUNGGU VERIFIKASI' : 'MENUNGGU PEMBAYARAN'));

  const space = tx.space || {};
  const duration = Math.max(1, Number(tx.duration || 1));
  const total = Number(tx.total_price || 0);
  const rate = Number(space.price) > 0
    ? Number(space.price)
    : Math.round(total / duration);
  const subtotal = rate * duration;
  const discount = Math.max(0, subtotal - total);

  const rawUnitId = String(space.unit_id || '').toUpperCase();
  const isMeetingUnit = rawUnitId.startsWith('MR-') || space.category === 'Meeting Room';
  const deskNum = Number(rawUnitId);

  const zone = isMeetingUnit
    ? 'Lantai 1 • Meeting Room'
    : (!Number.isNaN(deskNum) && deskNum > 0
      ? (deskNum <= 39
        ? 'Lantai 1 • Non-Smoking Indoor'
        : (deskNum >= 63 ? 'Lantai 2 • Smoking Indoor' : 'Lantai 2 • Non-Smoking Indoor'))
      : ('Lantai ' + (space.floor || 1)));

  const rawDate = tx.booking_date ? String(tx.booking_date).slice(0, 10) : '-';
  const startStr = tx.start_time ? String(tx.start_time).slice(0, 5) : '-';
  const endStr = tx.end_time ? String(tx.end_time).slice(0, 5) : '';
  const schedule = rawDate + ' \u2022 ' + startStr + (endStr ? (' - ' + endStr) : '') + ' WIB (' + duration + ' Jam)';

  const phoneClean = tx.customer_phone && tx.customer_phone !== '-' ? tx.customer_phone : null;
  const facilitiesText = Array.isArray(space.facilities)
    ? space.facilities.join(', ')
    : (space.facilities || 'WiFi up to 200 Mbps, Colokan Personal, AC Dingin');

  const code = String(tx.booking_code || ('NGS-' + tx.id));

  return {
    id: code,
    bookingCode: code,
    checkinCode: 'CHK-' + code.replace(/^NGS-/, ''),
    dateIssued: tx.created_at ? new Date(tx.created_at).toLocaleString('id-ID') : '-',
    custName: tx.customer_name || '-',
    custOrg: 'Member Urban Space',
    custContact: [tx.customer_email, phoneClean].filter(Boolean).join(' • ') || '-',
    email: tx.customer_email || '',
    deskName: space.name ? (space.name + (space.code ? ' (' + space.code + ')' : '')) : ('Unit ' + (rawUnitId || '-')),
    deskType: space.category || (isMeetingUnit ? 'Meeting Room' : 'Individual Desk'),
    facilities: facilitiesText,
    zone: zone,
    schedule: schedule,
    rate: rate,
    duration: duration,
    subtotal: subtotal,
    discount: discount,
    pointsEarned: Number(tx.points_earned || 0),
    total: total,
    paymentMethod: tx.payment_provider || (tx.payment_method === 'cash' ? 'Cash (bayar di lokasi)' : 'Non-cash'),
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
      invoiceId: n.booking && n.booking.booking_code ? n.booking.booking_code : ''
    }))
  : [];

const requestedCode = new URLSearchParams(window.location.search).get('code') || serverData.selectedCode || '';
let activeInvoice = (requestedCode
  ? bookingHistoryData.find(item => item.bookingCode === requestedCode || item.id === requestedCode)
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

function switchTab(tabName) {
  const activeCls = 'rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition flex items-center gap-1.5';
  const inactiveCls = 'rounded-lg px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900 flex items-center gap-1.5';

  navTabInvoice.className = tabName === 'invoice' ? activeCls : inactiveCls;
  navTabHistory.className = tabName === 'history' ? activeCls : inactiveCls;
  navTabNotif.className = tabName === 'notif' ? activeCls + ' relative' : inactiveCls + ' relative';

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
  toastIcon.textContent = isSuccess ? '\u2713' : '!';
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
    'inv-date-issued': item ? ('Diterbitkan: ' + item.dateIssued) : 'Invoice akan diterbitkan setelah reservasi tersimpan.',
    'inv-cust-name': item ? item.custName : 'Belum ada data pemesan',
    'inv-cust-org': item ? item.custOrg : '—',
    'inv-cust-contact': item ? item.custContact : '—',
    'inv-space-name': item ? (item.deskName + ' — ' + item.deskType) : 'Belum ada data tempat',
    'inv-zone': item ? item.zone : '—',
    'inv-schedule': item ? item.schedule : '—',
    'inv-checkin-code': item ? item.checkinCode : '—',
    'inv-payment-method': item ? item.paymentMethod : '—',
    'inv-item-title': item ? ('Sewa ' + item.deskName + ' - ' + item.deskType) : 'Belum ada layanan',
    'inv-item-facilities': item ? ('Fasilitas: ' + item.facilities) : 'Fasilitas: WiFi up to 200 Mbps, Colokan Personal, AC Dingin',
    'inv-item-rate': item ? ('IDR ' + item.rate.toLocaleString('id-ID')) : '—',
    'inv-item-duration': item ? (item.duration + ' Jam') : '—',
    'inv-item-subtotal': item ? ('IDR ' + (item.subtotal ?? item.total).toLocaleString('id-ID')) : '—',
    'inv-sum-sub': item ? ('IDR ' + (item.subtotal ?? item.total).toLocaleString('id-ID')) : '—',
    'inv-sum-disc': item ? (item.discount > 0 ? ('- IDR ' + item.discount.toLocaleString('id-ID')) : 'IDR 0') : '—',
    'inv-sum-points': item ? ('+' + item.pointsEarned.toLocaleString('id-ID') + ' Poin') : '—',
    'inv-sum-total': item ? ('IDR ' + item.total.toLocaleString('id-ID')) : '—'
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
    heading.textContent = item.status === 'completed' ? 'Sesi Booking Selesai' : 'Reservasi Terkonfirmasi!';
    pill.className = 'px-2.5 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold uppercase tracking-wider';
    pill.textContent = item.statusLabel;
    subtext.textContent = 'Bukti reservasi tersedia. Tunjukkan kode Check-In kepada staf saat tiba.';
  } else if (item.status === 'pending') {
    banner.className = 'no-print bg-amber-50 border border-amber-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm';
    iconBox.className = 'w-10 h-10 rounded-lg bg-amber-600 text-white flex items-center justify-center text-lg font-bold shrink-0 shadow-sm';
    iconBox.textContent = '!';
    heading.textContent = 'Menunggu Pembayaran';
    pill.className = 'px-2.5 py-0.5 rounded-full bg-amber-600 text-white text-[10px] font-bold uppercase tracking-wider';
    pill.textContent = item.statusLabel;
    subtext.textContent = 'Selesaikan pembayaran sesuai instruksi yang tersedia pada halaman reservasi.';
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

document.getElementById('btn-copy-inv').addEventListener('click', () => {
  if (!activeInvoice) {
    showToast('Invoice Belum Tersedia', 'Lakukan reservasi terlebih dahulu.', false);
    return;
  }
  const code = activeInvoice.id;
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(code).then(() => {
      showToast('Nomor Invoice Disalin', 'Kode ' + code + ' berhasil disalin ke clipboard.');
    }).catch(() => {});
  } else {
    showToast('Nomor Invoice', 'Kode: ' + code);
  }
});

document.getElementById('btn-print-page').addEventListener('click', () => {
  window.print();
});

document.getElementById('btn-email-share').addEventListener('click', () => {
  if (!activeInvoice) {
    showToast('Invoice Belum Tersedia', 'Lakukan reservasi terlebih dahulu.', false);
    return;
  }

  if (!activeInvoice.email) {
    showToast('Email Belum Tersedia', 'Alamat email belum tersimpan pada data reservasi.', false);
    return;
  }

  const subject = encodeURIComponent('Konfirmasi Reservasi NUGAS Space - ' + activeInvoice.id);
  const body = encodeURIComponent(
    'Halo ' + activeInvoice.custName + ',\n\n' +
    'Berikut detail reservasi NUGAS Space Anda:\n' +
    'Nomor invoice: ' + activeInvoice.id + '\n' +
    'Tempat: ' + activeInvoice.deskName + ' (' + activeInvoice.deskType + ')\n' +
    'Jadwal: ' + activeInvoice.schedule + '\n' +
    'Total: IDR ' + activeInvoice.total.toLocaleString('id-ID') + '\n' +
    'Status: ' + activeInvoice.statusLabel + '\n\n' +
    'Terima kasih telah menggunakan NUGAS Space.'
  );

  window.location.href = 'mailto:' + encodeURIComponent(activeInvoice.email) +
    '?subject=' + subject + '&body=' + body;
  showToast('Email Siap Dikirim', 'Aplikasi email akan dibuka untuk alamat ' + activeInvoice.email + '.');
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

  document.getElementById('stat-total-bookings').textContent = bookingHistoryData.length + ' Sesi';
  const totalHours = bookingHistoryData.reduce((sum, b) => sum + Number(b.duration || 0), 0);
  document.getElementById('stat-total-hours').textContent = totalHours + ' Jam';
  const totalPoints = typeof serverData.userPoints === 'number'
    ? serverData.userPoints
    : bookingHistoryData.reduce((sum, b) => sum + Number(b.pointsEarned || 0), 0);
  document.getElementById('stat-total-points').textContent = totalPoints.toLocaleString('id-ID') + ' Poin';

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
        Belum ada riwayat reservasi. Riwayat akan muncul setelah kamu melakukan pemesanan.
      </div>
    `;
    return;
  }

  container.innerHTML = filtered.map(item => `
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm hover:border-red-500 transition flex flex-col md:flex-row md:items-center justify-between gap-4">
      <div class="space-y-1.5">
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-mono text-xs font-bold text-slate-500">${item.id}</span>
          <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold uppercase tracking-wider ${getStatusBadgeClass(item.status)}">
            ${item.statusLabel}
          </span>
        </div>
        <div class="font-extrabold text-base text-slate-900">
          ${item.deskName} <span class="text-slate-400 font-semibold text-xs">&bull; ${item.deskType}</span>
        </div>
        <div class="text-xs text-slate-600">${item.schedule}</div>
        <div class="text-[11px] text-slate-400">${item.zone}</div>
      </div>

      <div class="flex flex-row md:flex-col items-center md:items-end justify-between gap-2 pt-3 md:pt-0 border-t md:border-t-0 border-slate-100">
        <div class="text-left md:text-right">
          <div class="text-[11px] text-slate-400 font-medium">Total Biaya</div>
          <div class="text-lg font-extrabold text-red-600">IDR ${item.total.toLocaleString('id-ID')}</div>
          ${item.pointsEarned > 0 ? `<div class="text-[10px] font-bold text-emerald-600">+${item.pointsEarned.toLocaleString('id-ID')} Poin</div>` : ''}
        </div>
        <div class="flex items-center gap-2">
          <button class="btn-view-invoice px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition" data-id="${item.id}">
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
    btn.addEventListener('click', (e) => {
      const id = e.currentTarget.getAttribute('data-id');
      const found = bookingHistoryData.find(x => x.id === id);
      if (found) {
        renderInvoice(found);
        switchTab('invoice');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  });
}

document.querySelectorAll('.filter-btn').forEach(btn => {
  btn.addEventListener('click', (e) => {
    document.querySelectorAll('.filter-btn').forEach(b => {
      b.className = 'filter-btn px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition';
    });
    e.currentTarget.className = 'filter-btn px-3.5 py-2 rounded-lg bg-slate-900 text-white transition';
    currentFilter = e.currentTarget.getAttribute('data-filter');
    renderHistory();
  });
});

document.getElementById('history-search').addEventListener('input', renderHistory);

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
              <span class="font-bold text-sm text-slate-900">${n.title}</span>
              ${n.unread ? '<span class="px-1.5 py-0.5 rounded bg-red-600 text-white text-[9px] font-bold uppercase">BARU</span>' : ''}
            </div>
            <p class="text-slate-600 leading-relaxed">${n.desc}</p>
            <div class="text-[11px] text-slate-400 pt-0.5">${n.time}</div>
          </div>
        </div>
        <button class="btn-notif-open shrink-0 px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-red-600 text-xs font-semibold text-slate-900 transition" data-id="${n.id}" data-inv="${n.invoiceId}">
          Buka Invoice
        </button>
      </div>
    `;
  }).join('');

  listEl.querySelectorAll('.btn-notif-open').forEach(btn => {
    btn.addEventListener('click', (e) => {
      const nid = parseInt(e.currentTarget.getAttribute('data-id'), 10);
      const invId = e.currentTarget.getAttribute('data-inv');
      const notifObj = notificationsData.find(x => x.id === nid);
      if (notifObj) notifObj.unread = false;
      const foundInv = bookingHistoryData.find(x => x.id === invId);
      if (foundInv) {
        renderInvoice(foundInv);
        switchTab('invoice');
      }
      renderNotifications();
    });
  });
}

document.getElementById('btn-mark-all-read').addEventListener('click', async () => {
  if (serverData.readAllUrl) {
    try {
      await fetch(serverData.readAllUrl, {
        method: 'PATCH',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': serverData.csrfToken || ''
        }
      });
    } catch (error) {
      console.error('Gagal menandai notifikasi:', error);
    }
  }
  notificationsData.forEach(n => { n.unread = false; });
  renderNotifications();
  showToast('Semua Dibaca', 'Seluruh notifikasi konfirmasi telah ditandai sudah dibaca.');
});

renderInvoice(activeInvoice);
renderHistory();
renderNotifications();
