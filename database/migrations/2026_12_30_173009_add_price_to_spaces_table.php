<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('spaces', 'price')) {
            Schema::table('spaces', function (Blueprint $table) {
                $table->unsignedInteger('price')->default(15000);
            });

            DB::table('spaces')
                ->where('category', 'Individual Desk')
                ->update(['price' => 15000]);

            DB::table('spaces')
                ->where('category', 'Meeting Room')
                ->update(['price' => 40000]);
        }
    }

    public function down(): void
    {
        // Guard migration only: kolom price dimiliki oleh create_spaces_table.
    }
};
