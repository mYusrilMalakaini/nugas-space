# NUGAS Space (Laravel 12 + Blade + Tailwind CSS v4)

**Urban Space / NUGAS Space** adalah aplikasi berbasis website yang dirancang untuk memudahkan pengguna dalam mencari dan melakukan reservasi ruang maupun meja untuk belajar atau bekerja. Proyek ini dikembangkan sebagai Tugas Besar mata kuliah Pemrograman Web (Kelompok 7) menggunakan **Laravel 12 Fullstack (Blade + Vite + Tailwind CSS v4)**.

---

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| **Laravel 12 (PHP 8.3)** | Framework Web Fullstack (Routing, Controllers, Blade Templating) |
| **Laravel Blade** | Modular Frontend Views (`layouts`, `partials`, `pages`, `admin`) |
| **Tailwind CSS v4 + Vite** | Asset bundling & utility styling (`@vite`) |
| **JavaScript** | Interaktivitas denah 98 meja, simulasi booking, invoice & CRUD |
| **SQLite / MySQL** | Database bawaan Laravel (siap dihubungkan ke Eloquent Models) |

---

## 📂 Struktur Proyek Laravel (Frontend & Routing)

```text
NUGAS-SPACE/
├── app/Http/Controllers/
│   ├── PageController.php            # Beranda (Features, Tipe Ruang, FAQ)
│   ├── AuthController.php            # Halaman Login Customer & Staff
│   ├── SpaceController.php           # Denah Interaktif 98 Meja (Lantai 1 & 2)
│   ├── BookingController.php         # Reservasi, Pembayaran, Konfirmasi & Invoice
│   └── AdminController.php           # Admin Dashboard CRUD & Manajemen Transaksi
├── resources/
│   ├── css/app.css                   # Tailwind CSS v4 entry
│   ├── js/app.js                     # Vite JS entry
│   └── views/
│       ├── layouts/app.blade.php     # Master HTML layout (@vite, Fonts, Icons)
│       ├── partials/
│       │   ├── navbar.blade.php      # Navbar reusable pelanggan
│       │   └── footer.blade.php      # Footer reusable pelanggan
│       ├── pages/
│       │   ├── beranda.blade.php     # GET /
│       │   ├── login.blade.php       # GET /login
│       │   ├── fasilitas.blade.php   # GET /fasilitas
│       │   ├── reservasi.blade.php   # GET /reservasi
│       │   └── konfirmasi.blade.php  # GET /konfirmasi
│       └── admin/
│           ├── dashboard.blade.php   # GET /admin/dashboard
│           └── transaksi.blade.php   # GET /admin/transaksi
├── public/assets/
│   ├── css/Fasilitas.css             # Styling khusus kanvas denah meja
│   └── js/                           # Script interaktif per halaman
└── routes/web.php                    # Definisi Named Routes & Redirect kompatibilitas
```

---

## 🚀 Cara Menjalankan Proyek

### 1. Install Dependencies (Jika Baru Clone)

```powershell
composer install
npm.cmd install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
```

### 2. Build Asset Tailwind CSS (Vite)

```powershell
npm.cmd run build
```
*(Atau jalankan `npm.cmd run dev` di terminal terpisah saat sedang aktif mengubah class Tailwind)*

### 3. Jalankan Server Laravel

```powershell
php artisan serve
```
Buka **`http://127.0.0.1:8000`** di browser.

---

## 🔗 Daftar Route Laravel (`routes/web.php`)

| Method | URI | Named Route | Controller |
|---|---|---|---|
| `GET` | `/` | `beranda` | `PageController@beranda` |
| `GET` | `/login` | `login` | `AuthController@showLogin` |
| `GET` | `/fasilitas` | `fasilitas` | `SpaceController@fasilitas` |
| `GET` | `/reservasi` | `reservasi` | `BookingController@reservasi` |
| `GET` | `/konfirmasi` | `konfirmasi` | `BookingController@konfirmasi` |
| `GET` | `/admin/dashboard` | `admin.dashboard` | `AdminController@dashboard` |
| `GET` | `/admin/transaksi` | `admin.transaksi` | `AdminController@transaksi` |

---

## 👥 Pembagian Modul Tim (Kelompok 7)

| Nama | Tanggung Jawab | File di Laravel |
|---|---|---|
| Muhammad Yusril Malakaini | Authentication, Profile, dan UI/UX | `AuthController.php`, `PageController.php`, `pages/login.blade.php`, `pages/beranda.blade.php` |
| Muhammad Jiwa | Katalog Ruangan, Availability, dan Admin Room CRUD | `SpaceController.php`, `pages/fasilitas.blade.php`, `admin/dashboard.blade.php` |
| Edmundt Jonathan | Booking, Payment, dan Admin Transactions | `BookingController.php`, `AdminController.php`, `pages/reservasi.blade.php`, `admin/transaksi.blade.php` |
| Irfan Satrio Yudanto | Invoice, Booking History, dan UI/UX | `BookingController.php`, `pages/konfirmasi.blade.php`, `partials/navbar.blade.php`, `partials/footer.blade.php` |
