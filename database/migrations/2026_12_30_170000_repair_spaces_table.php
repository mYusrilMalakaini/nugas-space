<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spaces', function (Blueprint $table) {
            if (!Schema::hasColumn('spaces', 'unit_id')) {
                $table->string('unit_id')->nullable()->unique();
            }

            if (!Schema::hasColumn('spaces', 'code')) {
                $table->string('code')->nullable()->unique();
            }

            if (!Schema::hasColumn('spaces', 'name')) {
                $table->string('name')->nullable();
            }

            if (!Schema::hasColumn('spaces', 'category')) {
                $table->string('category')->nullable();
            }

            if (!Schema::hasColumn('spaces', 'floor')) {
                $table->string('floor')->nullable();
            }

            if (!Schema::hasColumn('spaces', 'status')) {
                $table->string('status')->default('available');
            }

            if (!Schema::hasColumn('spaces', 'facilities')) {
                $table->text('facilities')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('spaces', function (Blueprint $table) {
            $columns = [
                'unit_id', 'code', 'name',
                'category', 'floor', 'status', 'facilities'
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('spaces', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
