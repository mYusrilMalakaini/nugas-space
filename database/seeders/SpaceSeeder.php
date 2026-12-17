<?php

namespace Database\Seeders;

use App\Models\Space;
use Illuminate\Database\Seeder;

class SpaceSeeder extends Seeder
{
    public function run(): void
    {
        $spaces = [];

        // 1. Lantai 1 - Non-Smoking (Meja 1 - 39)
        for ($i = 1; $i <= 39; $i++) {
            $code = sprintf('M-%02d', $i);
            $spaces[] = [
                'unit_id'    => (string) $i,
                'code'       => $code,
                'name'       => "Meja {$i}",
                'category'   => 'Individual Desk',
                'floor'      => 'Lantai 1 - Non-Smoking',
                'price'      => 15000, // Sesuaikan jika tarif dasar frontend berbeda
                'status'     => 'available',
                'facilities' => 'Wi-Fi Cepat, Stop Kontak, AC, Lampu Baca',
            ];
        }

        // 2. Lantai 1 - Non-Smoking (Meeting Room MR-1 s/d MR-3)
        for ($i = 1; $i <= 3; $i++) {
            $code = "MR-{$i}";
            $spaces[] = [
                'unit_id'    => $code,
                'code'       => $code,
                'name'       => "Meeting Room {$i}",
                'category'   => 'Meeting Room',
                'floor'      => 'Lantai 1 - Non-Smoking',
                'price'      => 40000, // Sesuaikan jika tarif dasar frontend berbeda
                'status'     => 'available',
                'facilities' => 'Wi-Fi Cepat, Smart TV/Proyektor, Whiteboard, Stop Kontak, AC, Kapasitas 6-8 Orang',
            ];
        }

        // 3. Lantai 2 - Non-Smoking (Meja 40 - 62)
        for ($i = 40; $i <= 62; $i++) {
            $code = sprintf('M-%02d', $i);
            $spaces[] = [
                'unit_id'    => (string) $i,
                'code'       => $code,
                'name'       => "Meja {$i}",
                'category'   => 'Individual Desk',
                'floor'      => 'Lantai 2 - Non-Smoking',
                'price'      => 15000,
                'status'     => 'available',
                'facilities' => 'Wi-Fi Cepat, Stop Kontak, AC, Quiet Zone',
            ];
        }

        // 4. Lantai 2 - Smoking Indoor (Meja 63 - 85)
        for ($i = 63; $i <= 85; $i++) {
            $code = sprintf('M-%02d', $i);
            $spaces[] = [
                'unit_id'    => (string) $i,
                'code'       => $code,
                'name'       => "Meja {$i}",
                'category'   => 'Individual Desk',
                'floor'      => 'Lantai 2 - Smoking Indoor',
                'price'      => 15000,
                'status'     => 'available',
                'facilities' => 'Wi-Fi Cepat, Stop Kontak, AC, Exhaust Fan, Area Merokok Indoor',
            ];
        }

        foreach ($spaces as $space) {
            Space::updateOrCreate(
                ['unit_id' => $space['unit_id']],
                $space
            );
        }
    }
}