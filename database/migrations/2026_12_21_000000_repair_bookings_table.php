<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'booking_code')) {
                $table->string('booking_code')->nullable()->unique();
            }
            if (!Schema::hasColumn('bookings', 'user_id')) {
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('bookings', 'space_id')) {
                $table->foreignId('space_id')->nullable()->constrained('spaces')->nullOnDelete();
            }
            if (!Schema::hasColumn('bookings', 'customer_name')) {
                $table->string('customer_name')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'customer_phone')) {
                $table->string('customer_phone')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'customer_email')) {
                $table->string('customer_email')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'booking_date')) {
                $table->date('booking_date')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'start_time')) {
                $table->time('start_time')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'end_time')) {
                $table->time('end_time')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'duration')) {
                $table->unsignedInteger('duration')->default(0);
            }
            if (!Schema::hasColumn('bookings', 'unit_price')) {
                $table->unsignedInteger('unit_price')->default(0);
            }
            if (!Schema::hasColumn('bookings', 'total_price')) {
                $table->unsignedInteger('total_price')->default(0);
            }
            if (!Schema::hasColumn('bookings', 'points_used')) {
                $table->unsignedInteger('points_used')->default(0);
            }
            if (!Schema::hasColumn('bookings', 'points_refunded')) {
                $table->boolean('points_refunded')->default(false);
            }
            if (!Schema::hasColumn('bookings', 'points_earned')) {
                $table->unsignedInteger('points_earned')->default(0);
            }
            if (!Schema::hasColumn('bookings', 'payment_method')) {
                $table->string('payment_method')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'payment_provider')) {
                $table->string('payment_provider')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'status')) {
                $table->string('status')->default('pending_payment');
            }
            if (!Schema::hasColumn('bookings', 'expires_at')) {
                $table->timestamp('expires_at')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Guard migration only: kolom utama dimiliki oleh create_bookings_table & add_audit_columns.
    }
};
