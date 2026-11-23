<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            // Slug is unicode (Bangla) - unique so /category/{slug} is unambiguous.
            $table->string('slug', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('show_in_menu')->default(true);
            $table->boolean('show_on_home')->default(true);
            $table->timestamps();

            $table->index(['show_in_menu', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
