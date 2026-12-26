<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'unit_price')) {
                $table->unsignedInteger('unit_price')->default(0)->after('duration');
            }
            if (!Schema::hasColumn('bookings', 'points_used')) {
                $table->unsignedInteger('points_used')->default(0)->after('total_price');
            }
            if (!Schema::hasColumn('bookings', 'points_refunded')) {
                $table->boolean('points_refunded')->default(false)->after('points_used');
            }
            if (!Schema::hasColumn('bookings', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('status');
            }
        });

        Schema::table('booking_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('booking_notifications', 'read_at')) {
                $table->timestamp('read_at')->nullable()->after('is_read');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $columns = array_filter(
                ['unit_price', 'points_used', 'points_refunded', 'expires_at'],
                fn (string $col) => Schema::hasColumn('bookings', $col)
            );
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('booking_notifications', function (Blueprint $table) {
            if (Schema::hasColumn('booking_notifications', 'read_at')) {
                $table->dropColumn('read_at');
            }
        });
    }
};
