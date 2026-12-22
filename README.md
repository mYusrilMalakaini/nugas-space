# 🏢 Urban Space / NUGAS Space (Laravel 12 Fullstack + MySQL + Tailwind CSS v4)

**Urban Space (NUGAS Space)** adalah aplikasi web *study space & collaborative workspace booking* yang memudahkan mahasiswa dalam mengecek ketersediaan meja secara *real-time* melalui denah interaktif, melakukan reservasi ruang belajar maupun *Meeting Room*, menukarkan poin *rewards*, serta mengunduh *official invoice*.

Proyek ini dikembangkan sebagai **Tugas Besar Mata Kuliah Pemrograman Web — Kelompok 7** menggunakan arsitektur **Laravel 12 Fullstack (MVC, Eloquent ORM, Blade Templating, Vite, & Tailwind CSS v4)** yang terintegrasi penuh dengan database **MySQL**.

---

## ✨ Fitur Utama Aplikasi

### 👨‍🎓 Modul Pelanggan (Customer)
* **Autentikasi Multi-Role & Session:** Registrasi akun mahasiswa, login terpisah untuk *Customer* dan *Staff*, serta fitur *Remember Me*.
* **Denah Interaktif Real-Time (88 Unit):** Visualisasi ketersediaan **85 Individual Desk** dan **3 Meeting Room (`MR-1` s/d `MR-3`)** di Lantai 1 & Lantai 2 (Zona *Non-Smoking* & *Smoking Indoor*) berdasarkan filter tanggal, jam mulai (`08.00–17.00 WIB`), dan durasi.
* **Reservasi Anti *Double-Booking* & Auto-Assign:** Validasi bentrok jadwal berbasis irisan waktu dengan *database transaction locking*, otomatis memilihkan unit kosong jika memesan tanpa lewat denah, serta pengisian otomatis nama & email akun.
* **UrbanSpace Rewards (Tukar Poin & Cashback 10%):** Potongan harga menggunakan saldo poin (`1 Poin = Rp50`) dan perolehan *cashback* poin `10%` setelah pembayaran diverifikasi staf.
* **Konfirmasi, Official Invoice, & Notifikasi:** Bukti reservasi siap cetak/PDF, kode *QR Check-In*, kirim rincian tiket ke email, riwayat pemesanan, serta pusat notifikasi status pembayaran.

### 🛡️ Modul Administrator / Staff
* **Proteksi Middleware Khusus Staff:** Seluruh halaman dan API `/admin/*` dilindungi oleh middleware autentikasi dan pengecekan role `EnsureUserIsStaff`.
* **Dashboard Analitik & Manajemen Inventaris 88 Unit:** Pemantauan statistik okupansi, estimasi pendapatan maksimal per jam, pembaruan tarif sewa & fasilitas, pengaturan status fisik unit (*Available*, *Occupied*, *Maintenance*), serta tampilan denah mode Admin.
* **Manajemen & Verifikasi Transaksi:** Rekapitulasi pendapatan terverifikasi (*Cash* vs *Non-cash*), verifikasi pembayaran anti-bentrok jadwal, pencairan poin otomatis ke pelanggan, pembatalan pesanan, monitoring unit per jam, dan **Export Laporan CSV** (UTF-8 Excel).

---

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| **Laravel 12 (PHP 8.2+)** | Backend Framework (Routing, Middleware, Controllers, Eloquent ORM, DB Transactions) |
| **MySQL (`db_urban_space`)** | Relational Database untuk pengguna, inventaris 88 unit, transaksi reservasi, & notifikasi |
| **Laravel Blade** | Modular Server-Side Views (`layouts`, `partials`, `pages`, `admin`) |
| **Tailwind CSS v4 + Vite** | Styling responsif modern & asset bundling (`@vite`) |
| **Vanilla JavaScript (Fetch API)** | Interaktivitas denah 88 unit, kalkulasi poin real-time, & request AJAX dengan proteksi CSRF |

---

## 📂 Struktur Proyek Laravel

```text
NUGAS-SPACE/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── PageController.php                # Beranda & tarif ruang dinamis dari database
│   │   │   ├── AuthController.php                # Login, Register, & Logout (Customer & Staff)
│   │   │   ├── SpaceController.php               # Denah interaktif & API cek ketersediaan 88 unit
│   │   │   ├── BookingController.php             # Proses reservasi, tukar poin, & simulasi bayar
│   │   │   ├── BookingConfirmationController.php # Invoice resmi, riwayat booking, & notifikasi
│   │   │   └── AdminController.php               # Dashboard inventaris ruang & manajemen transaksi
│   │   └── Middleware/
│   │       └── EnsureUserIsStaff.php             # Proteksi akses route /admin/* khusus Staff
│   └── Models/
│       ├── User.php                              # Model akun pengguna & saldo poin rewards
│       ├── Space.php                             # Model 88 unit meja & Meeting Room
│       ├── Booking.php                           # Model transaksi reservasi & pembayaran
│       └── BookingNotification.php               # Model notifikasi aktivitas booking pengguna
├── database/
│   ├── migrations/                               # Skema tabel users, spaces, bookings, notifications
│   └── seeders/
│       ├── DatabaseSeeder.php                    # Pemanggil seeder utama
│       ├── UserSeeder.php                        # Seeder akun demo Staff & Customer
│       └── SpaceSeeder.php                       # Seeder 88 unit fisik Lantai 1 & Lantai 2
├── resources/
│   ├── css/app.css                               # Konfigurasi utama Tailwind CSS v4
│   └── views/
│       ├── layouts/app.blade.php                 # Master layout HTML (@vite, CSRF meta, Fonts, Icons)
│       ├── partials/                             # Komponen reusable (navbar, footer, floorplan)
│       ├── pages/                                # Halaman pelanggan (beranda, login, fasilitas, reservasi, konfirmasi)
│       └── admin/                                # Halaman staf (dashboard, denah, transaksi)
├── public/assets/
│   ├── css/Fasilitas.css                         # Styling khusus kanvas denah 2 lantai
│   ├── images/                                   # Aset logo & ilustrasi Urban Space
│   └── js/                                       # Script interaktif & Fetch AJAX per halaman
└── routes/web.php                                # Definisi seluruh route publik, auth, & admin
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

### 2. Konfigurasi Database MySQL di `.env`

Nyalakan **MySQL** (XAMPP / Laragon), lalu sesuaikan konfigurasi database pada file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_urban_space
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi tabel beserta *seeder* data awal (88 unit ruangan + akun demo):

```powershell
php artisan migrate:fresh --seed
```

### 3. Build Asset Frontend & Jalankan Server

```powershell
npm.cmd run build
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser.

---

## 🔑 Akun Demo Default (`UserSeeder`)

| Role | Email | Password | Hak Akses |
|---|---|---|---|
| **Staff / Admin** | `admin@gmail.com` | `admin` | Dashboard Admin, Edit Inventaris, Denah Admin, Verifikasi Transaksi & Export CSV |
| **Customer** | `customer@urbanspace.test` | `Customer12345!` | Pilih Meja Denah, Reservasi, Tukar Poin, Simulasi Bayar, Invoice & Riwayat |

---

## 🔗 Daftar Route Utama (`routes/web.php`)

| Method | URI | Named Route | Middleware | Controller |
|---|---|---|---|---|
| `GET` | `/` | `beranda` | `web` | `PageController@beranda` |
| `GET` | `/login` | `login` | `web` | `AuthController@showLogin` |
| `POST` | `/login` | `login.process` | `web` | `AuthController@login` |
| `POST` | `/register` | `register` | `web` | `AuthController@register` |
| `POST` | `/logout` | `logout` | `web` | `AuthController@logout` |
| `GET` | `/fasilitas` | `fasilitas` | `web` | `SpaceController@index` |
| `GET` | `/fasilitas/availability` | `fasilitas.availability` | `web` | `SpaceController@availability` |
| `GET` | `/reservasi` | `reservasi` | `web, auth` | `BookingController@reservasi` |
| `POST` | `/reservasi` | `reservasi.store` | `web, auth` | `BookingController@store` |
| `PATCH` | `/reservasi/{booking:booking_code}/pay` | `reservasi.pay` | `web, auth` | `BookingController@simulatePay` |
| `GET` | `/konfirmasi` | `konfirmasi` | `web, auth` | `BookingConfirmationController@index` |
| `GET` | `/riwayat-booking` | `booking.history` | `web, auth` | `BookingConfirmationController@history` |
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
| **Muhammad Yusril Malakaini** | **Booking, Payment, Rewards Redeem, & Admin Transactions** | `BookingController.php`, `AdminController.php` *(Transaksi)*, `pages/reservasi.blade.php`, `admin/transaksi.blade.php`, `reservasi.js`, `admin-transaksi.js` |
| **Muhammad Jiwa** | **Katalog Ruangan, Real-Time Denah 88 Unit, & Admin Room Management** | `SpaceController.php`, `AdminController.php` *(Inventaris & Denah)*, `SpaceSeeder.php`, `pages/fasilitas.blade.php`, `admin/dashboard.blade.php`, `admin/denah.blade.php`, `partials/floorplan.blade.php` |
| **Edmundt Jonathan** | **Authentication, Role Middleware, Beranda, & Profile UI/UX** | `AuthController.php`, `PageController.php`, `EnsureUserIsStaff.php`, `UserSeeder.php`, `pages/login.blade.php`, `pages/beranda.blade.php`, `partials/navbar.blade.php` |
| **Irfan Satrio Yudanto** | **Official Invoice, Booking History, Notifikasi, & Rewards UI** | `BookingConfirmationController.php`, `pages/konfirmasi.blade.php`, `pages/riwayat-booking.blade.php`, `partials/footer.blade.php`, `konfirmasi.js` |
