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
            $table->string('unit_id')->unique(); // '1'..'85', 'MR-1'..'MR-3'
            $table->string('code')->unique();    // 'M-01'..'M-85', 'MR-1'..'MR-3'
            $table->string('name');
            $table->string('category');          // 'Individual Desk' / 'Meeting Room'
            $table->string('floor');             // 'Lantai 1 - Non-Smoking', dll.
            $table->unsignedInteger('price');
            $table->string('status')->default('available'); // available / occupied / maintenance
            $table->text('facilities')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spaces');
    }
};