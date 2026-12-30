# 🏢 Urban Space (Laravel 12 Fullstack + MySQL + Midtrans Snap + Tailwind CSS v4)

**Urban Space** adalah aplikasi web *study space & collaborative workspace booking* yang memudahkan mahasiswa dan pekerja lepas dalam mengecek ketersediaan meja secara *real-time* melalui denah interaktif 2 lantai, melakukan reservasi ruang belajar maupun *Meeting Room*, membayar secara digital melalui **Payment Gateway Midtrans Snap**, menukarkan poin loyalitas (*UrbanSpace Rewards*), serta menerima **E-Ticket & Official Invoice** otomatis melalui email.

Proyek ini dikembangkan sebagai **Tugas Besar Mata Kuliah Pemrograman Web — Kelompok 7** menggunakan arsitektur **Laravel 12 Fullstack (MVC, Eloquent ORM, Blade Templating, Laravel Mail SMTP, Vite, & Tailwind CSS v4)** yang terintegrasi penuh dengan basis data **MySQL**.

---

## ✨ Fitur Utama Aplikasi

### 👨‍🎓 Modul Pelanggan (Customer)
* **Autentikasi Multi-Role & Reset Password OTP Email:** Registrasi akun pelanggan, login terpisah untuk *Customer* dan *Staff* dengan proteksi *rate-limiting* (`throttle:5,1`), serta pemulihan kata sandi menggunakan **Kode OTP 6 Digit** via email (berlaku 5 menit dengan batas percobaan).
* **Denah Interaktif Real-Time (88 Unit) & Proteksi Privasi:** Visualisasi ketersediaan **85 Individual Desk** (`M-01` s/d `M-85`) dan **3 Meeting Room** (`MR-1` s/d `MR-3`) di Lantai 1 & Lantai 2 (Zona *Non-Smoking* & *Smoking Indoor*) berdasarkan filter tanggal, jam operasional (`08.00–17.00 WIB`), dan durasi sewa (`1–9 jam`), dilengkapi penyembunyian identitas pemesan lain demi privasi pengunjung publik serta pelepasan otomatis kursi yang melewati batas waktu bayar.
* **Reservasi Anti *Double-Booking*, Auto-Assign, & Auto-Expire:** Validasi bentrok jadwal berbasis irisan waktu di dalam transaksi database atomik (`DB::transaction` + `lockForUpdate`), pemilihan unit spesifik atau otomatis, serta pembatalan kedaluwarsa otomatis (*auto-expire* **15 menit** untuk *Non-cash* dan **60 menit** untuk *Cash*).
* **Integrasi Payment Gateway Midtrans *Snap*:** Pembayaran digital *real-time* (QRIS, *Virtual Account* BCA/BNI/BRI/Mandiri, *E-Wallet* GoPay/ShopeePay) dengan verifikasi status otomatis (*server-to-server* & *Webhook* berproteksi tanda tangan `SHA-512`), maupun opsi pembayaran tunai (*Cash*) di lokasi.
* **UrbanSpace Rewards (Tukar Poin, Cashback 10%, & Auto-Refund):** Potongan harga instan menggunakan saldo poin (`1 Poin = Rp50`), *cashback* poin `10%` otomatis saat pembayaran terverifikasi, serta pengembalian (*refund*) poin secara idempoten apabila transaksi dibatalkan atau kedaluwarsa.
* **E-Ticket Email Otomatis, Official Invoice, & Riwayat:** Pengiriman email HTML **E-Ticket & Bukti Lunas** otomatis melalui SMTP (`DB::afterCommit`) saat pembayaran terverifikasi, halaman cetak *invoice* PDF berkode *Check-In* (`CHK-...`), kirim ulang *E-Ticket*, filter riwayat pemesanan, serta pusat notifikasi.

### 🛡️ Modul Administrator / Staff
* **Proteksi Middleware Khusus Staff:** Seluruh rute dan endpoint `/admin/*` dilindungi oleh middleware autentikasi `auth` dan otorisasi peran `EnsureUserIsStaff` (`staff`).
* **Dashboard Analitik & Manajemen Inventaris 88 Unit:** Pemantauan statistik okupansi ruang, estimasi kapasitas pendapatan per jam, pembaruan tarif sewa (*unit price snapshot* menjaga riwayat transaksi lama tetap akurat) & fasilitas ruang, pengaturan status fisik unit (*Available*, *Occupied*, *Maintenance*), serta denah interaktif mode Admin.
* **Manajemen Transaksi, Verifikasi, & Laporan CSV:** Rekapitulasi pendapatan terverifikasi (*Cash* vs *Non-cash*), *server-side pagination*, pencarian & filter status transaksi, verifikasi pembayaran tunai anti-bentrok jadwal (otomatis mengirim *E-Ticket* email & mencairkan poin), pembatalan pesanan disertai *refund* poin otomatis, monitoring okupansi unit per jam, dan **Export Laporan CSV** (UTF-8 BOM Excel dengan proteksi *CSV Formula Injection*).

---

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| **Laravel 12 (PHP 8.2+)** | Backend Framework (Routing, Middleware, Controllers, Eloquent ORM, DB Locking, Mail) |
| **MySQL (`db_urban_space`)** | Basis data relasional pengguna, OTP reset sandi, 88 unit ruang, transaksi, & notifikasi |
| **Midtrans Snap API** | Payment Gateway pembayaran digital non-tunai (QRIS, Virtual Account, E-Wallet, & Webhook) |
| **Laravel Mail (SMTP)** | Pengiriman otomatis HTML *E-Ticket* reservasi & Kode OTP 6 Digit pemulihan akun |
| **Laravel Blade** | Modular Server-Side Views (`layouts`, `partials`, `pages`, `admin`, `emails`) |
| **Tailwind CSS v4 + Vite** | Styling antarmuka modern responsif (*desktop* & *mobile*) dan asset bundling (`@vite`) |
| **Vanilla JavaScript (Fetch API)** | Interaktivitas denah 88 unit, popup Midtrans `snap.js`, kalkulasi poin, & request AJAX ber-CSRF |

---

## 📂 Struktur Proyek Laravel

```text
NUGAS-SPACE/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── PageController.php                # Beranda & ringkasan tarif ruang dinamis dari database
│   │   │   ├── AuthController.php                # Login, Register, Logout, & Forgot Password OTP 6 Digit
│   │   │   ├── SpaceController.php               # Katalog denah interaktif & API cek ketersediaan 88 unit
│   │   │   ├── BookingController.php             # Reservasi anti-bentrok, tukar poin, Midtrans Snap, & Webhook
│   │   │   ├── BookingConfirmationController.php # Official Invoice, kirim ulang E-Ticket, riwayat, & notifikasi
│   │   │   └── AdminController.php               # Dashboard inventaris ruang, denah admin, & manajemen transaksi
│   │   └── Middleware/
│   │       └── EnsureUserIsStaff.php             # Proteksi akses route /admin/* khusus akun ber-role staff
│   ├── Mail/
│   │   └── BookingInvoiceMail.php                # Mailable pengiriman HTML E-Ticket & Invoice resmi ke email
│   └── Models/
│       ├── User.php                              # Model akun pengguna & saldo poin loyalitas
│       ├── Space.php                             # Model inventaris 88 unit meja & Meeting Room
│       ├── Booking.php                           # Model transaksi reservasi, auto-expire, refund poin, & email
│       └── BookingNotification.php               # Model notifikasi aktivitas reservasi & pembayaran pengguna
├── config/
│   ├── app.php                                   # Konfigurasi aplikasi & zona waktu Asia/Jakarta (WIB)
│   └── services.php                              # Konfigurasi kredensial layanan pihak ketiga (Midtrans)
├── database/
│   ├── migrations/                               # Skema tabel users, password_reset_otps, spaces, bookings, notifications
│   └── seeders/
│       ├── DatabaseSeeder.php                    # Pemanggil seeder utama
│       ├── UserSeeder.php                        # Seeder akun demo Staff & Customer
│       └── SpaceSeeder.php                       # Seeder 88 unit fisik Lantai 1 & Lantai 2
├── resources/
│   ├── css/app.css                               # Entrypoint utama Tailwind CSS v4
│   └── views/
│       ├── layouts/app.blade.php                 # Master layout HTML (@vite, CSRF meta, Fonts, FontAwesome)
│       ├── partials/                             # Komponen reusable (navbar responsif, footer, floorplan)
│       ├── pages/                                # Halaman publik & pelanggan (beranda, login, forgot-password, fasilitas, reservasi, konfirmasi, riwayat-booking)
│       ├── admin/                                # Halaman pengelola (dashboard, denah, transaksi)
│       └── emails/booking-invoice.blade.php      # Template HTML E-Ticket & Official Receipt email
├── public/assets/
│   ├── css/Fasilitas.css                         # Styling khusus kanvas peta denah 2 lantai
│   ├── images/                                   # Aset logo & visual Urban Space
│   └── js/                                       # Script interaktif per modul (login, navbar-auth, fasilitas, reservasi, konfirmasi, admin-transaksi)
└── routes/web.php                                # Definisi seluruh route publik, guest, webhook, customer auth, & admin
```

---

## 🚀 Cara Menjalankan Proyek

### 1. Clone & Install Dependencies

```powershell
composer install
npm.cmd install
Copy-Item .env.example .env
php artisan key:generate
```

### 2. Konfigurasi Database, Midtrans, & SMTP Email di `.env`

Nyalakan **MySQL** (XAMPP / Laragon) dan buat database `db_urban_space`, lalu sesuaikan variabel berikut pada file `.env`:

```env
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_urban_space
DB_USERNAME=root
DB_PASSWORD=

# Konfigurasi SMTP Email (untuk pengiriman E-Ticket & OTP Reset Password)
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=email_anda@gmail.com
MAIL_PASSWORD=16_digit_google_app_password
MAIL_FROM_ADDRESS="email_anda@gmail.com"
MAIL_FROM_NAME="Urban Space"

# Konfigurasi Midtrans Snap Payment Gateway (Mode Sandbox)
MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxxxxxxxxxxxxxx
MIDTRANS_CLIENT_KEY=Mid-client-xxxxxxxxxxxxxxxx
MIDTRANS_IS_PRODUCTION=false
```

Jalankan migrasi tabel beserta *seeder* data awal (88 unit ruangan + akun demo):

```powershell
php artisan migrate:fresh --seed
```

### 3. Build Asset Frontend & Jalankan Server

```powershell
npm.cmd run build
php artisan optimize:clear
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser.

---

## 🔑 Akun Demo Default (`UserSeeder`)

| Role | Email | Password Default | Hak Akses Utama |
|---|---|---|---|
| **Staff / Admin** | `admin@gmail.com` | `AdminUrban#2026` | Dashboard Admin, Edit Inventaris & Tarif, Denah Admin, Verifikasi/Batal Transaksi & Export CSV |
| **Customer** | `customer@urbanspace.test` | `Customer12345!` | Pilih Meja Denah, Reservasi, Tukar Poin, Pembayaran Midtrans Snap / Cash, Invoice & Riwayat |

---

## 🔗 Daftar Route Utama (`routes/web.php`)

| Method | URI | Named Route | Middleware | Controller / Handler |
|---|---|---|---|---|
| `GET` | `/` | `beranda` | `web` | `PageController@beranda` |
| `GET` | `/login` | `login` | `web, guest` | `AuthController@showLogin` |
| `POST` | `/login` | `login.process` | `web, guest, throttle:5,1` | `AuthController@login` |
| `POST` | `/register` | `register` | `web, guest, throttle:5,1` | `AuthController@register` |
| `GET` | `/forgot-password` | `password.request` | `web, guest` | View `pages.forgot-password` |
| `POST` | `/forgot-password/send-otp` | `password.email` | `web, guest, throttle:5,1` | `AuthController@sendPasswordOtp` |
| `POST` | `/forgot-password/verify-otp` | `password.verify` | `web, guest, throttle:5,1` | `AuthController@verifyPasswordOtp` |
| `POST` | `/forgot-password/reset` | `password.update` | `web, guest, throttle:5,1` | `AuthController@resetPassword` |
| `POST` | `/logout` | `logout` | `web, auth` | `AuthController@logout` |
| `GET` | `/fasilitas` | `fasilitas` | `web` | `SpaceController@index` |
| `GET` | `/fasilitas/availability` | `fasilitas.availability` | `web` | `SpaceController@availability` |
| `POST` | `/webhooks/midtrans` | `webhooks.midtrans` | `web` *(CSRF-exempt + SHA-512)* | `BookingController@midtransWebhook` |
| `GET` | `/reservasi` | `reservasi` | `web, auth` | `BookingController@reservasi` |
| `POST` | `/reservasi` | `reservasi.store` | `web, auth` | `BookingController@store` |
| `PATCH` | `/reservasi/{booking:booking_code}/pay` | `reservasi.pay` | `web, auth` | `BookingController@simulatePay` |
| `GET` | `/konfirmasi` | `konfirmasi` | `web, auth` | `BookingConfirmationController@index` |
| `GET` | `/riwayat-booking` | `booking.history` | `web, auth` | `BookingConfirmationController@history` |
| `POST` | `/konfirmasi/{booking:booking_code}/send-email` | `konfirmasi.sendEmail` | `web, auth, throttle:5,1` | `BookingConfirmationController@sendInvoiceEmail` |
| `PATCH` | `/konfirmasi/notifications/{notification}/read` | `notifications.readOne` | `web, auth` | `BookingConfirmationController@readNotification` |
| `PATCH` | `/konfirmasi/notifications/read-all` | `notifications.readAll` | `web, auth` | `BookingConfirmationController@readAllNotifications` |
| `GET` | `/admin/dashboard` | `admin.dashboard` | `web, auth, staff` | `AdminController@dashboard` |
| `GET` | `/admin/denah` | `admin.denah` | `web, auth, staff` | `AdminController@denah` |
| `PUT` | `/admin/spaces/{space}` | `admin.spaces.update` | `web, auth, staff` | `AdminController@updateSpace` |
| `PATCH` | `/admin/spaces/{space}/status` | `admin.spaces.status` | `web, auth, staff` | `AdminController@updateSpaceStatus` |
| `POST` | `/admin/spaces/set-all-available` | `admin.spaces.allAvailable` | `web, auth, staff` | `AdminController@setAllAvailable` |
| `GET` | `/admin/transaksi` | `admin.transaksi` | `web, auth, staff` | `AdminController@transaksi` |
| `PATCH` | `/admin/transaksi/{booking}/verify` | `admin.transaksi.verify` | `web, auth, staff` | `AdminController@verifyTransaction` |
| `PATCH` | `/admin/transaksi/{booking}/cancel` | `admin.transaksi.cancel` | `web, auth, staff` | `AdminController@cancelTransaction` |
| `GET` | `/admin/transaksi/export` | `admin.transaksi.export` | `web, auth, staff` | `AdminController@exportCsv` |

---

## 👥 Pembagian Modul Tim (Kelompok 7)

| Nama Anggota | Tanggung Jawab Modul | File Utama di Proyek |
|---|---|---|
| **Muhammad Yusril Malakaini** | **Booking, Midtrans Payment Gateway, Rewards Redeem, Auto E-Ticket Email, & Admin Transactions** | `BookingController.php`, `AdminController.php` *(Transaksi)*, `BookingInvoiceMail.php`, `Booking.php`, `pages/reservasi.blade.php`, `admin/transaksi.blade.php`, `emails/booking-invoice.blade.php`, `reservasi.js`, `admin-transaksi.js` |
| **Muhammad Jiwa** | **Katalog Ruangan, Real-Time Denah 88 Unit (Privasi Publik vs Mode Admin), & Admin Room Management** | `SpaceController.php`, `AdminController.php` *(Inventaris & Denah)*, `SpaceSeeder.php`, `pages/fasilitas.blade.php`, `admin/dashboard.blade.php`, `admin/denah.blade.php`, `partials/floorplan.blade.php`, `fasilitas.js` |
| **Edmundt Jonathan** | **Authentication, Forgot Password OTP, Role Middleware, Beranda, & Responsive Navbar** | `AuthController.php`, `PageController.php`, `EnsureUserIsStaff.php`, `UserSeeder.php`, `pages/login.blade.php`, `pages/forgot-password.blade.php`, `pages/beranda.blade.php`, `partials/navbar.blade.php`, `login.js`, `navbar-auth.js` |
| **Irfan Satrio Yudanto** | **Official Invoice, Booking History, Notifikasi, & Resend Invoice UI** | `BookingConfirmationController.php`, `pages/konfirmasi.blade.php`, `pages/riwayat-booking.blade.php`, `partials/footer.blade.php`, `konfirmasi.js` |
