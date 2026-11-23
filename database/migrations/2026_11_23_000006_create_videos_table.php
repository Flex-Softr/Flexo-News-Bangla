<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('provider', 12)->default('youtube'); // youtube | facebook
            $table->string('video_url', 500);
            $table->string('video_id', 120)->nullable();         // YouTube id (null for Facebook)
            $table->string('thumbnail_path')->nullable();        // custom thumbnail, optional for YouTube
            $table->text('description')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('show_on_home')->default(true);
            $table->unsignedInteger('position')->default(0);     // manual order (drag & drop)
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'position']);
            $table->index(['is_published', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
