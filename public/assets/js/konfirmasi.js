function loadStoredBookingsForInvoice() {
  try {
    const stored = JSON.parse(localStorage.getItem('UrbanSpaceTransactions') || '[]');
    if (!Array.isArray(stored)) return [];
    return stored.map(tx => {
      const isVerified = tx.status === 'Terverifikasi';
      const isCancelled = tx.status === 'Dibatalkan';
      const status = isCancelled ? 'cancelled' : (isVerified ? 'active' : 'pending');
      const statusLabel = isCancelled ? 'DIBATALKAN' : (isVerified ? 'AKTIF / LUNAS' : String(tx.status || 'MENUNGGU BAYAR').toUpperCase());
      const duration = Number(tx.duration || 1);
      const total = Number(tx.total || 0);
      const rate = duration > 0 ? Math.round(total / duration) : total;
      const rawUnitId = String(tx.unitId || '').toUpperCase();
      const isMeetingUnit = rawUnitId.startsWith('MR-');
      const deskNum = Number(tx.unitId);

      return {
        id: 'INV/URB/' + tx.id,
        checkinCode: 'URB-' + String(tx.id).slice(-4),
        dateIssued: tx.createdAt ? new Date(tx.createdAt).toLocaleString('id-ID') : '-',
        custName: tx.name || '-',
        custOrg: tx.organization || '-',
        custContact: [tx.phone, tx.email].filter(Boolean).join(' • ') || '-',
        email: tx.email || '',
        deskName: isMeetingUnit ? ('Meeting Room ' + rawUnitId.replace('MR-', '')) : (!Number.isNaN(deskNum) ? ('Meja #' + deskNum) : (tx.space || '-')),
        deskType: tx.space || '-',
        zone: tx.zone || (isMeetingUnit
          ? 'Lantai 1 • Meeting Room'
          : (!Number.isNaN(deskNum)
            ? (deskNum <= 39 ? 'Lantai 1 • Non-Smoking Indoor' : (deskNum >= 63 ? 'Lantai 2 • Smoking Indoor' : 'Lantai 2 • Non-Smoking Indoor'))
            : '-')),
        schedule: tx.date && tx.time ? (tx.date + ' \u2022 ' + tx.time + ' WIB (' + duration + ' Jam)') : '-',
        rate: rate,
        duration: duration,
        discount: Number(tx.discount || 0),
        pointsEarned: Number(tx.pointsEarned || 0),
        total: total,
        paymentMethod: tx.paymentProvider || tx.paymentMethod || '-',
        status: status,
        statusLabel: statusLabel
      };
    });
  } catch (e) {
    return [];
  }
}

// Hanya tampilkan transaksi nyata yang tersimpan dari proses reservasi.
const bookingHistoryData = loadStoredBookingsForInvoice();

// Notifikasi ditampilkan hanya jika dibuat dari proses transaksi nyata.
let notificationsData = (() => {
  try {
    const stored = JSON.parse(localStorage.getItem('UrbanSpaceNotifications') || '[]');
    return Array.isArray(stored) ? stored : [];
  } catch (error) {
    return [];
  }
})();

let activeInvoice = bookingHistoryData[0] || null;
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
    'inv-item-rate': item ? ('IDR ' + item.rate.toLocaleString('id-ID')) : '—',
    'inv-item-duration': item ? (item.duration + ' Jam') : '—',
    'inv-item-subtotal': item ? ('IDR ' + item.total.toLocaleString('id-ID')) : '—',
    'inv-sum-sub': item ? ('IDR ' + item.total.toLocaleString('id-ID')) : '—',
    'inv-sum-disc': item ? ('IDR ' + item.discount.toLocaleString('id-ID')) : '—',
    'inv-sum-points': item ? ('+' + item.pointsEarned.toLocaleString('id-ID') + ' Poin') : '—',
    'inv-sum-total': item ? ('IDR ' + item.total.toLocaleString('id-ID')) : '—'
  };

  Object.entries(fields).forEach(([id, value]) => {
    const element = document.getElementById(id);
    if (element) element.textContent = value;
  });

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
  const totalPoints = bookingHistoryData.reduce((sum, b) => sum + Number(b.pointsEarned || 0), 0);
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

document.getElementById('btn-mark-all-read').addEventListener('click', () => {
  notificationsData.forEach(n => { n.unread = false; });
  renderNotifications();
  showToast('Semua Dibaca', 'Seluruh notifikasi konfirmasi telah ditandai sudah dibaca.');
});

renderInvoice(activeInvoice);
renderHistory();
renderNotifications();
