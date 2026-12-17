<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PageController extends Controller
{
    public function beranda(): View
    {
        $features = [
            [
                'icon' => 'fa-regular fa-clock',
                'title' => '08.00 - 17.00',
                'desc' => 'Buka dari pagi hingga sore untuk menemani produktivitas dan tugasmu.',
                'badge' => null,
            ],
            [
                'icon' => 'fa-solid fa-bolt',
                'title' => 'High Speed Wi-Fi',
                'desc' => 'Koneksi stabil dan cepat tanpa hambatan saat render dan streaming.',
                'badge' => null,
            ],
            [
                'icon' => 'fa-solid fa-plug',
                'title' => 'Plug per Meja',
                'desc' => 'Stop kontak personal tersedia di setiap bangku dan meja belajar.',
                'badge' => null,
            ],
            [
                'icon' => 'fa-solid fa-mug-hot',
                'title' => 'Free Flow',
                'desc' => 'Gratis refill air mineral, teh, dan kopi sepuasnya.',
                'badge' => null,
            ],
            [
                'icon' => 'fa-solid fa-smoking',
                'title' => 'Smoking Room',
                'desc' => 'Area outdoor terpisah untuk bersantai tanpa mengganggu yang lain.',
                'badge' => 'OUTDOOR',
            ],
            [
                'icon' => 'fa-solid fa-square-parking',
                'title' => 'Free Parkir',
                'desc' => 'Area parkir motor dan mobil luas, aman, dan tanpa biaya.',
                'badge' => 'FREE',
            ],
            [
                'icon' => 'fa-solid fa-mosque',
                'title' => 'Musholla',
                'desc' => 'Tempat ibadah bersih, ber-AC, dan nyaman di dalam gedung.',
                'badge' => null,
            ],
            [
                'icon' => 'fa-regular fa-snowflake',
                'title' => 'Full AC',
                'desc' => 'Suhu ruangan yang selalu sejuk agar tetap fokus dan segar.',
                'badge' => null,
            ],
        ];

        // Harga default menjadi fallback sampai tabel spaces memiliki kolom kategori dan harga.
        $spaces = [
            [
                'title' => 'Individual Desk',
                'desc' => 'Meja kubikel tenang untuk skripsi atau ujian akhir.',
                'price' => 'IDR 15.000 / jam',
                'image' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=500&q=80',
            ],
            [
                'title' => 'Meeting Room',
                'desc' => 'Ruang rapat dengan TV untuk projector dan whiteboard.',
                'price' => 'IDR 40.000 / jam',
                'image' => 'https://images.unsplash.com/photo-1517502884422-41eaead166d4?auto=format&fit=crop&w=500&q=80',
            ],
        ];

        // Harga kategori diambil dari harga terendah yang tersimpan di database.
        if (
            Schema::hasTable('spaces')
            && Schema::hasColumn('spaces', 'category')
            && Schema::hasColumn('spaces', 'price')
        ) {
            $databasePrices = DB::table('spaces')
                ->select('category', DB::raw('MIN(price) as minimum_price'))
                ->groupBy('category')
                ->pluck('minimum_price', 'category');

            foreach ($spaces as &$space) {
                $category = $space['title'];

                if ($databasePrices->has($category)) {
                    $space['price'] = 'IDR ' . number_format(
                        (float) $databasePrices->get($category),
                        0,
                        ',',
                        '.'
                    ) . ' / jam';
                }
            }
            unset($space);
        }

        $faqs = [
            [
                'question' => 'Apakah perlu reservasi sebelumnya?',
                'answer' => 'Bisa langsung datang (walk-in), namun kami menyarankan reservasi terlebih dahulu saat jam sibuk atau weekend agar meja terjamin.',
            ],
            [
                'question' => 'Berapa minimal durasi sewa ruangan?',
                'answer' => 'Minimal sewa adalah 1 jam untuk individual desk dan meeting room.',
            ],
            [
                'question' => 'Apakah ada colokan di setiap meja?',
                'answer' => 'Ya, setiap kursi dilengkapi dengan stop kontak personal 2 lubang yang aman.',
            ],
            [
                'question' => 'Apakah ada promo bulanan untuk mahasiswa?',
                'answer' => 'Ada, kami menyediakan paket Monthly Membership khusus mahasiswa dengan diskon hingga 30%.',
            ],
            [
                'question' => 'Bolehkah membawa makanan dari luar?',
                'answer' => 'Makanan ringan diperbolehkan di area santai, namun makanan berat disarankan di area outdoor smoking room.',
            ],
            [
                'question' => 'Metode pembayaran apa saja yang diterima?',
                'answer' => 'Kami menerima QRIS, transfer bank, e-wallet (GoPay, OVO, ShopeePay), dan kartu debit atau kredit.',
            ],
            [
                'question' => 'Apakah tersedia ruang private meeting?',
                'answer' => 'Ya, Meeting Room kami dilengkapi dengan TV untuk projector dan whiteboard.',
            ],
            [
                'question' => 'Apakah parkir kendaraan berbayar?',
                'answer' => 'Tidak, fasilitas parkir motor dan mobil gratis untuk seluruh pengunjung.',
            ],
        ];

        return view('pages.beranda', compact('features', 'spaces', 'faqs'));
    }
}
