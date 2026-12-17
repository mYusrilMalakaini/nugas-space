<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spaces', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->string('type');
            $table->string('floor')->nullable();

            $table->decimal('price_per_hour', 12, 2);
            $table->unsignedInteger('capacity')->default(1);

            $table->string('status')->default('available');
            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spaces');
    }
};
