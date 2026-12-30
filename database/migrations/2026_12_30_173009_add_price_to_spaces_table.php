<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('spaces', 'price')) {
            Schema::table('spaces', function (Blueprint $table) {
                $table->unsignedInteger('price')->default(15000);
            });
        }

        DB::table('spaces')
            ->where('category', 'Individual Desk')
            ->update(['price' => 15000]);

        DB::table('spaces')
            ->where('category', 'Meeting Room')
            ->update(['price' => 40000]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('spaces', 'price')) {
            Schema::table('spaces', function (Blueprint $table) {
                $table->dropColumn('price');
            });
        }
    }
};
