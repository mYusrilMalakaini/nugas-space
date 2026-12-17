<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('space_id')
                ->constrained('spaces')
                ->restrictOnDelete();

            $table->string('booking_code')->unique();
            $table->string('check_in_code')->unique();

            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');

            $table->unsignedInteger('duration');

            $table->decimal('total_price', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);

            $table->string('payment_method')->nullable();
            $table->string('payment_status')->default('pending');
            $table->string('booking_status')->default('pending');

            $table->decimal('cashback', 12, 2)->default(0);
            $table->unsignedInteger('points_used')->default(0);

            $table->timestamps();

            $table->index(['user_id', 'booking_status']);
            $table->index('booking_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
