# 📋 Pembagian Tugas & Alur Pengerjaan Backend — Urban Space (Kelompok 7)

Dokumen ini berisi panduan alur kerja, kesepakatan struktur database, daftar endpoint route, serta pembagian tugas pengerjaan **Backend Laravel 12 + MySQL (`db_urban_space`)** berdasarkan modul masing-masing anggota **Kelompok 7**.

---

## 1. Struktur File Backend yang Sudah Tersedia di Proyek

Kerangka file kosong (*skeleton*) backend sudah disiapkan di dalam repositori dengan pembagian area kerja berikut:

* **Models (`app/Models/`):**
  * `User.php` — Data akun pengguna (Customer & Staff) beserta saldo poin
  * `Space.php` — Data 88 unit fisik sesuai denah (85 Individual Desk + 3 Meeting Room)
  * `Booking.php` — Data transaksi reservasi dan status pembayaran
  * `BookingNotification.php` — Data riwayat notifikasi pemesanan & verifikasi
* **Controllers (`app/Http/Controllers/`):**
  * `AdminController.php` — Dashboard Inventaris (Jiwa) & Manajemen Transaksi (Yusril)
  * `AuthController.php` — Login, Sign Up, dan Logout (Edmund)
  * `PageController.php` — Halaman Utama / Beranda (Edmund)
  * `SpaceController.php` — Halaman Fasilitas & Cek Ketersediaan Denah (Jiwa)
  * `BookingController.php` — Proses Reservasi (Yusril) & Halaman Invoice/Riwayat (Irfan)
* **Middleware (`app/Http/Middleware/`):**
  * `EnsureUserIsStaff.php` — Penjaga akses halaman `/admin/*` khusus role Staff (Edmund)
* **Migrations (`database/migrations/`):**
  * `0001_01_01_000000_create_users_table.php`
  * `2026_12_17_125540_create_spaces_table.php`
  * `2026_12_17_125547_create_bookings_table.php`
  * `2026_12_17_130430_create_booking_notifications_table.php`
* **Seeders (`database/seeders/`):**
  * `DatabaseSeeder.php` — Pemanggil utama seluruh seeder
  * `UserSeeder.php` — Data akun awal Staff & Customer (Edmund)
  * `SpaceSeeder.php` — Data awal 88 unit meja & Meeting Room (Jiwa)

---

## 2. Kesepakatan Struktur Database & Nilai Status (Wajib Seragam!)

Agar fitur yang dikerjakan Yusril, Jiwa, Edmund, dan Irfan langsung saling terhubung tanpa beda nama kolom, seluruh anggota wajib mengacu pada struktur tabel dan ejaan nilai status berikut.

### A. Rincian Kolom 4 Tabel Utama

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : "memesan"
    SPACES ||--o{ BOOKINGS : "unit_dipesan"
    USERS ||--o{ BOOKING_NOTIFICATIONS : "menerima"
    BOOKINGS ||--o{ BOOKING_NOTIFICATIONS : "memicu"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role
        string phone
        uint points
        timestamps created_at_updated_at
    }

    SPACES {
        bigint id PK
        string unit_id UK
        string code UK
        string name
        string category
        string floor
        uint price
        string status
        text facilities
        timestamps created_at_updated_at
    }

    BOOKINGS {
        bigint id PK
        string booking_code UK
        bigint user_id FK
        bigint space_id FK
        string customer_name
        string customer_phone
        string customer_email
        date booking_date
        time start_time
        time end_time
        uint duration
        uint total_price
        uint points_earned
        string payment_method
        string payment_provider
        string status
        timestamp verified_at
        timestamps created_at_updated_at
    }

    BOOKING_NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint booking_id FK
        string type
        string title
        text description
        boolean is_read
        timestamps created_at_updated_at
    }
```

| Tabel | Daftar Kolom yang Harus Ada | Relasi Eloquent |
|---|---|---|
| **`users`** | `id`, `name`, `email` (unik), `password`, `role` (default: `customer`), `phone` (nullable), `points` (default: `0`), `remember_token`, `timestamps` | *hasMany* ke `Booking` dan `BookingNotification` |
| **`spaces`** | `id`, `unit_id` (unik: `1`..`85`, `MR-1`..`MR-3`), `code` (unik: `M-01`..`M-85`, `MR-1`..`MR-3`), `name`, `category`, `floor`, `price`, `status` (default: `available`), `facilities` (nullable), `timestamps` | *hasMany* ke `Booking` |
| **`bookings`** | `id`, `booking_code` (unik: `NGS-...`), `user_id` (FK nullable ke `users`), `space_id` (FK ke `spaces`), `customer_name`, `customer_phone`, `customer_email` (nullable), `booking_date`, `start_time`, `end_time`, `duration`, `total_price`, `points_earned` (default: `0`), `payment_method`, `payment_provider`, `status` (default: `pending_payment`), `verified_at` (nullable), `timestamps` | *belongsTo* ke `User` dan `Space`; *hasMany* ke `BookingNotification` |
| **`booking_notifications`** | `id`, `user_id` (FK ke `users`), `booking_id` (FK nullable ke `bookings`), `type`, `title`, `description`, `is_read` (default: `false`), `timestamps` | *belongsTo* ke `User` dan `Booking` |

### B. Standar Ejaan Nilai Kolom Resmi

| Kolom | Nilai yang Disepakati | Keterangan Penggunaan |
|---|---|---|
| `users.role` | `customer` / `staff` | Penentu hak akses pelanggan vs admin |
| `spaces.category` | `Individual Desk` / `Meeting Room` | Kategori 85 meja individu & 3 ruang rapat |
| `spaces.floor` | `Lantai 1 - Non-Smoking` / `Lantai 2 - Non-Smoking` / `Lantai 2 - Smoking Indoor` | Lokasi lantai & zona ruangan |
| `spaces.status` | `available` / `occupied` / `maintenance` | Status fisik meja dari Dashboard Admin |
| `bookings.payment_method` | `cash` / `noncash` | Metode bayar di tempat vs digital |
| `bookings.status` | `pending_payment` | Pesanan baru dibuat, belum dibayar |
| `bookings.status` | `waiting_verification` | Pembayaran non-cash disimulasikan pelanggan, menunggu cek Admin |
| `bookings.status` | `verified` | Sudah diverifikasi Admin (Lunas, kursi terkunci, poin bertambah) |
| `bookings.status` | `cancelled` | Pesanan ditolak/dibatalkan Admin (kursi kembali tersedia) |
| `booking_notifications.type` | `info` / `warning` / `success` | Warna indikator notifikasi di halaman Konfirmasi |

---

## 3. Tahap 0: Fondasi Bersama (Dikerjakan Sebelum Bagi Branch)

Sebelum keempat anggota bekerja paralel di branch masing-masing, selesaikan daftar fondasi ini terlebih dahulu di branch `develop`:

- [ ] **1. Lengkapi ke-4 file Migration** (`users`, `spaces`, `bookings`, `booking_notifications`) sesuai tabel kesepakatan pada Bagian 2.
- [ ] **2. Lengkapi ke-4 file Model** (`User`, `Space`, `Booking`, `BookingNotification`) dengan daftar atribut `$fillable` dan fungsi relasi Eloquent (`hasMany` / `belongsTo`).
- [ ] **3. Hubungkan `DatabaseSeeder.php`** agar memanggil `UserSeeder` dan `SpaceSeeder`.
- [ ] **4. Tambahkan meta tag `csrf-token`** di bagian `<head>` pada `resources/views/layouts/app.blade.php` supaya request JavaScript aman dari error `419`.
- [ ] **5. Pastikan `php artisan migrate:fresh` berjalan sukses** di database MySQL `db_urban_space`, lalu *push* fondasi ini ke GitHub agar seluruh anggota bisa `git pull`.

---

## 4. Daftar Endpoint Route Backend (`routes/web.php`)

| Method | URI | Nama Route | Penanggung Jawab | Kegunaan |
|---|---|---|---|---|
| `GET` | `/` | `beranda` | **Edmund** | Menampilkan halaman utama & harga kategori ruang dari database |
| `GET` | `/login` | `login` | **Edmund** | Menampilkan halaman Login & Sign Up |
| `POST` | `/login` | `login.process` | **Edmund** | Memvalidasi login akun & redirect sesuai role (`customer` / `staff`) |
| `POST` | `/register` | `register` | **Edmund** | Mendaftarkan akun Customer baru ke tabel `users` |
| `POST` | `/logout` | `logout` | **Edmund** | Menghapus sesi login pengguna / staff |
| `GET` | `/fasilitas` | `fasilitas` | **Jiwa** | Menampilkan halaman denah interaktif pelanggan |
| `GET` | `/fasilitas/availability` | `fasilitas.availability` | **Jiwa** | Mengirim data JSON status 88 unit per tanggal, jam, & durasi |
| `GET` | `/admin/dashboard` | `admin.dashboard` | **Jiwa** | Menampilkan metrik & tabel manajemen 88 unit ruangan |
| `GET` | `/admin/denah` | `admin.denah` | **Jiwa** | Menampilkan pemantauan denah interaktif mode Admin |
| `PUT` | `/admin/spaces/{space}` | `admin.spaces.update` | **Jiwa** | Menyimpan edit nama, harga, fasilitas, & status unit dari modal |
| `PATCH` | `/admin/spaces/{space}/status` | `admin.spaces.status` | **Jiwa** | Mengubah status ketersediaan unit langsung dari tabel dashboard |
| `POST` | `/admin/spaces/set-all-available` | `admin.spaces.allAvailable` | **Jiwa** | Mengembalikan status seluruh 88 unit menjadi `available` |
| `GET` | `/reservasi` | `reservasi` | **Yusril** | Menampilkan form pemesanan & ringkasan biaya |
| `POST` | `/reservasi` | `reservasi.store` | **Yusril** | Memvalidasi jadwal, mencegah *double-booking*, & menyimpan transaksi |
| `PATCH` | `/reservasi/{booking:booking_code}/pay` | `reservasi.pay` | **Yusril** | Mengubah status pembayaran non-cash menjadi `waiting_verification` |
| `GET` | `/admin/transaksi` | `admin.transaksi` | **Yusril** | Menampilkan rekap pendapatan, monitoring unit, & daftar transaksi |
| `PATCH` | `/admin/transaksi/{booking}/verify` | `admin.transaksi.verify` | **Yusril** | Memverifikasi pembayaran (anti-bentrok), menambah poin, & buat notifikasi |
| `PATCH` | `/admin/transaksi/{booking}/cancel` | `admin.transaksi.cancel` | **Yusril** | Membatalkan transaksi agar unit kembali tersedia di denah |
| `GET` | `/admin/transaksi/export` | `admin.transaksi.export` | **Yusril** | Mengunduh laporan seluruh transaksi dalam format `.csv` |
| `GET` | `/konfirmasi` | `konfirmasi` | **Irfan** | Menampilkan Invoice aktif, tab Riwayat Booking, & tab Notifikasi |
| `PATCH` | `/konfirmasi/notifications/read-all` | `notifications.readAll` | **Irfan** | Menandai seluruh notifikasi milik user menjadi sudah dibaca |

---

## 5. Pembagian Tugas Detail per Anggota Tim

---

### 👤 1. Muhammad Yusril Malakaini
**Modul Fitur:** **Manajemen Transaksi Admin (`/admin/transaksi`) & Alur Transaksi Reservasi (`/reservasi`)**

* **File yang Dikerjakan:**
  * `app/Http/Controllers/AdminController.php` *(bagian transaksi, verifikasi, pembatalan, export CSV)*
  * `app/Http/Controllers/BookingController.php` *(bagian form reservasi, simpan transaksi baru, simulasi bayar)*
  * `resources/views/admin/transaksi.blade.php` & `public/assets/js/admin-transaksi.js`
  * `resources/views/pages/reservasi.blade.php` & `public/assets/js/reservasi.js`

* **Rincian Tugas Backend:**
  - [ ] **Simpan Transaksi Baru (`/reservasi`):**
    - Wajibkan setiap reservasi memilih unit spesifik (`1`–`85` atau `MR-1`–`MR-3`), tidak boleh tersimpan tanpa nomor unit.
    - Validasi jam operasional (`08.00–17.00 WIB`), tanggal tidak boleh sudah lewat, status fisik unit di tabel `spaces` harus `available`, dan tidak ada transaksi aktif di tanggal & jam yang beririsan.
    - Simpan transaksi ke tabel `bookings` (menggantikan `localStorage`) serta buat notifikasi awal `"Menunggu Pembayaran"` jika pemesan sedang login.
  - [ ] **Simulasi Pembayaran Non-Cash:**
    - Saat pelanggan menekan tombol simulasi pembayaran pada metode Non-cash, perbarui status transaksi di database dari `pending_payment` menjadi `waiting_verification`.
  - [ ] **Kartu Statistik & Rekap Laporan di `/admin/transaksi`:**
    - Hitung langsung dari database: Total Transaksi, Menunggu Verifikasi, Terverifikasi, Total Pendapatan Terverifikasi, serta rincian jumlah & pendapatan Cash vs Non-cash.
  - [ ] **Tabel Daftar Transaksi, Filter & Pencarian:**
    - Tampilkan seluruh transaksi dari database lengkap dengan filter status dan pencarian berdasarkan kode booking, nama pemesan, nomor WhatsApp, atau unit ruangan.
  - [ ] **Verifikasi Pembayaran Anti-Bentrok Jadwal:**
    - Sebelum menyetujui verifikasi, cek apakah sudah ada transaksi lain yang berstatus `verified` pada unit, tanggal, dan irisan jam yang sama. Jika sudah ada, tolak verifikasi.
    - Saat transaksi berhasil diverifikasi: ubah status menjadi `verified`, catat `verified_at`, otomatis ubah pesanan *pending* lain yang bentrok di unit & jam yang sama menjadi `cancelled`, tambahkan cashback poin ke akun `users`, dan buat notifikasi `"Pembayaran Terverifikasi"` di tabel `booking_notifications`.
  - [ ] **Batalkan Transaksi, Monitoring 88 Unit, & Export CSV:**
    - Sediakan aksi batalkan transaksi (`cancelled`), sinkronkan tabel *Monitoring Meja & Ruangan* dengan status `maintenance`/`occupied` dari tabel `spaces` + jadwal `bookings`, serta buat fitur unduh laporan `.csv` dari server.

---

### 👤 2. Muhammad Jiwa
**Modul Fitur:** **Katalog / Denah Interaktif (`/fasilitas` & `/admin/denah`) dan Admin Dashboard (`/admin/dashboard`)**

* **File yang Dikerjakan:**
  * `database/seeders/SpaceSeeder.php`
  * `app/Http/Controllers/SpaceController.php`
  * `app/Http/Controllers/AdminController.php` *(bagian dashboard inventaris, denah admin, & update data ruang)*
  * `resources/views/pages/fasilitas.blade.php` & `resources/views/partials/floorplan.blade.php`
  * `resources/views/admin/dashboard.blade.php` & `resources/views/admin/denah.blade.php`
  * `public/assets/js/fasilitas.js` & `public/assets/js/admin-dashboard.js`

* **Rincian Tugas Backend:**
  - [ ] **Isi Data Awal 88 Unit di `SpaceSeeder.php`:**
    - Generate 88 unit tetap sesuai denah fisik: Lantai 1 (Meja `1–39` & `MR-1` s/d `MR-3`), Lantai 2 Non-Smoking (Meja `40–62`), dan Lantai 2 Smoking Indoor (Meja `63–85`) beserta tarif dasar dan fasilitasnya.
  - [ ] **Analitik & Tabel Inventaris di `/admin/dashboard`:**
    - Pindahkan sumber data inventaris dari `localStorage` ke tabel `spaces` MySQL.
    - Hitung jumlah unit *Total*, *Available*, *Occupied*, *Maintenance*, persentase distribusi per kategori (`Individual Desk` & `Meeting Room`), dan potensi pendapatan maksimal per jam dari database.
  - [ ] **Fitur Update Inventaris Ruangan:**
    - Sambungkan ubah status cepat di tabel, simpan edit detail unit pada Modal Edit (nama, harga per jam, fasilitas, status), serta tombol *"Set Semua Unit Tersedia"* langsung ke database.
  - [ ] **Endpoint Cek Ketersediaan Denah Real-Time (`/fasilitas/availability`):**
    - Buat endpoint JSON di `SpaceController` yang mengecek status ke-88 unit berdasarkan parameter tanggal, jam mulai, dan durasi dengan menggabungkan kondisi fisik di tabel `spaces` (`maintenance`/`occupied`) dan irisan jadwal di tabel `bookings` (`verified` vs `pending_payment`/`waiting_verification`).
  - [ ] **Integrasi Denah Pelanggan (`/fasilitas`) & Denah Admin (`/admin/denah`):**
    - Ganti pembacaan `localStorage` pada `fasilitas.js` agar mengambil status warna meja & tarif terbaru dari endpoint `/fasilitas/availability`, serta teruskan data unit yang dipilih pelanggan ke halaman `/reservasi`.

---

### 👤 3. Edmundt Jonathan
**Modul Fitur:** **Halaman Utama / Beranda (`/`) dan Autentikasi Login / Sign Up (`/login`, `/register`, `/logout`)**

* **File yang Dikerjakan:**
  * `database/seeders/UserSeeder.php`
  * `app/Http/Controllers/AuthController.php`
  * `app/Http/Controllers/PageController.php`
  * `app/Http/Middleware/EnsureUserIsStaff.php` & `bootstrap/app.php`
  * `resources/views/pages/beranda.blade.php`
  * `resources/views/pages/login.blade.php` & `public/assets/js/login.js`
  * `resources/views/partials/navbar.blade.php`

* **Rincian Tugas Backend:**
  - [ ] **Isi Akun Awal di `UserSeeder.php`:**
    - Buat minimal 1 akun demo **Staff/Admin** (`role: staff`) dan 1 akun demo **Customer** (`role: customer`) agar seluruh tim mudah menguji akses pelanggan dan admin.
  - [ ] **Sempurnakan Alur Sign Up & Pesan Notifikasi di `/login`:**
    - Pastikan pendaftaran akun baru otomatis memiliki role `customer` dan poin awal `0`.
    - Tampilkan pesan notifikasi sukses di halaman Login setelah user berhasil mendaftar akun baru, serta pesan error validasi jika input salah.
  - [ ] **Sambungkan Form Login & Logout ke Database:**
    - Hapus simulasi login berbasis `sessionStorage`/`localStorage` pada `login.js` agar form Login benar-benar memverifikasi email & password ke tabel `users` termasuk fitur *Remember Me*.
    - Validasi kecocokan tab login (*Customer* vs *Staff*) dengan kolom `role` user: arahkan `staff` ke `/admin/dashboard` dan `customer` ke `/`.
    - Sambungkan seluruh tombol Logout (di Navbar pelanggan maupun Sidebar 3 halaman Admin) ke route `POST /logout` Laravel.
  - [ ] **Aktifkan Middleware Proteksi Admin (`EnsureUserIsStaff`):**
    - Isi logika pengecekan role `staff` pada middleware `EnsureUserIsStaff`, daftarkan aliasnya di `bootstrap/app.php`, dan pasang pada grup route `/admin/*` supaya tamu maupun akun Customer tidak bisa membuka halaman Admin lewat URL.
  - [ ] **Navbar Status Login & Data Dinamis Beranda:**
    - Perbarui Navbar utama menggunakan sesi autentikasi Laravel (tampilkan tombol *Join Us* saat belum login, dan profil inisial + email + role + link Dashboard Admin khusus staff saat sudah login).
    - Ambil informasi harga tipe ruangan pada section Booking di halaman Beranda secara dinamis dari tabel `spaces`.

---

### 👤 4. Irfan Satrio Yudanto
**Modul Fitur:** **Konfirmasi Reservasi, Invoice Resmi, Riwayat Booking & Notifikasi (`/konfirmasi`)**

* **File yang Dikerjakan:**
  * `app/Http/Controllers/BookingController.php` *(bagian halaman konfirmasi, invoice, riwayat, & notifikasi)*
  * `resources/views/pages/konfirmasi.blade.php`
  * `public/assets/js/konfirmasi.js`

* **Rincian Tugas Backend:**
  - [ ] **Tampilkan Invoice Resmi dari Database:**
    - Lepas pembacaan `localStorage` pada `konfirmasi.js` dan ganti dengan data transaksi asli dari tabel `bookings` beserta relasi `spaces`.
    - Tampilkan transaksi berdasarkan parameter kode booking dari URL (setelah selesai memesan) atau transaksi terbaru milik akun yang sedang login.
    - Sesuaikan tampilan Nomor Invoice (`INV/URB/...`), Kode Check-In (`URB-...`), identitas & kontak pemesan, nama meja/Meeting Room, lokasi zona lantai, rincian tarif & durasi, cashback poin, serta warna banner status (*Lunas*, *Menunggu Pembayaran/Verifikasi*, *Dibatalkan*).
  - [ ] **Tab Riwayat Booking & Statistik Pelanggan:**
    - Tampilkan daftar seluruh riwayat reservasi milik user yang sedang login lengkap dengan filter status (*Semua*, *Aktif*, *Menunggu Bayar*, *Dibatalkan*), kotak pencarian, tombol *"Lihat Invoice"*, dan tombol *"Cetak / PDF"*.
    - Hitung kartu statistik secara nyata dari database: *Total Booking (Sesi)*, *Total Jam Nugas* (dari transaksi terverifikasi), dan *Saldo Poin Aktif* milik akun user.
  - [ ] **Fitur Kirim Bukti Reservasi ke Email:**
    - Hubungkan alamat email pemesan dari data reservasi / akun user yang sedang login agar tombol *"Kirim ke Email"* aktif dan mengisi rincian tiket reservasi secara otomatis.
  - [ ] **Tab Notifikasi Konfirmasi Pemesanan:**
    - Tampilkan daftar notifikasi milik user dari tabel `booking_notifications` beserta indikator angka notifikasi yang belum dibaca (`is_read = false`).
    - Sambungkan tombol *"Tandai Semua Dibaca"* ke backend untuk memperbarui status baca seluruh notifikasi user di database.

---

## 6. Aturan Kerja Git Tim & Urutan Integrasi

1. **Setup Awal di Laptop Masing-Masing (Setelah Tahap 0 Di-push ke `develop`):**
   * Nyalakan MySQL di XAMPP / Laragon.
   * Atur `.env` menggunakan koneksi `mysql` dengan nama database `db_urban_space`.
   * Jalankan `composer install`, `npm.cmd install`, `php artisan migrate:fresh --seed`, dan `npm.cmd run build`.
2. **Gunakan Branch Terpisah Sesuai Nama & Modul:**
   * Yusril: `fitur-transaksi-yusril`
   * Jiwa: `fitur-katalog-admin-jiwa`
   * Edmund: `fitur-auth-beranda-edmund`
   * Irfan: `fitur-invoice-irfan`
3. **Cara Menghindari Konflik File Bersama:**
   * Pada **`AdminController.php`**: Jiwa mengerjakan method di bagian atas file, Yusril mengerjakan method di bagian bawah file.
   * Pada **`BookingController.php`**: Yusril mengerjakan method reservasi di bagian atas file, Irfan mengerjakan method konfirmasi/invoice/notifikasi di bagian bawah file.
   * Pada **`routes/web.php`**: Tambahkan route baru sesuai blok komentar modul masing-masing tanpa menghapus route milik anggota lain.
4. **Urutan Merge Pull Request yang Paling Aman:**
   1. Merge modul **Jiwa** (`SpaceSeeder` + Denah + Admin Dashboard) & **Edmund** (`UserSeeder` + Auth + Middleware) terlebih dahulu.
   2. Merge modul **Yusril** (Reservasi + Verifikasi Admin Transaksi).
   3. Merge modul **Irfan** (Invoice + Riwayat + Notifikasi) untuk pengujian alur penuh dari awal hingga akhir.
