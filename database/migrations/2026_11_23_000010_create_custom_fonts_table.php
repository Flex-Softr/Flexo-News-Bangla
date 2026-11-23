<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fonts uploaded by the admin (Admin -> ফন্ট). One file = one family.
        Schema::create('custom_fonts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('path');
            $table->string('format', 12);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_fonts');
    }
};
