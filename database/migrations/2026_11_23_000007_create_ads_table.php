<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ads', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);                    // internal name, e.g. "Brac Bank - Dec campaign"
            $table->string('slot', 30);                      // see App\Enums\AdSlot
            $table->string('type', 10)->default('image');    // image | code
            $table->string('image_path')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->boolean('new_tab')->default(true);
            $table->text('code')->nullable();                // raw HTML / AdSense (admin only)
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['slot', 'is_active', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ads');
    }
};
