<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The media library: one row per image file under public/uploads. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();            // e.g. articles/2026/11/ab12.webp  (relative to public/uploads)
            $table->string('thumb_path')->nullable();    // small version, when one exists
            $table->string('original_name', 200)->nullable();
            $table->string('mime', 40)->nullable();
            $table->unsignedInteger('size')->default(0);  // bytes of the stored file
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('alt', 200)->nullable();
            $table->string('caption', 300)->nullable();
            $table->unsignedTinyInteger('optimized_q')->nullable();   // quality it was last compressed at
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
