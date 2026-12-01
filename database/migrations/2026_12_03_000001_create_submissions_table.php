<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Messages from the public "যোগাযোগ" (contact) and "খবর পাঠান" (send news) forms. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);                    // contact | news
            $table->string('name', 120);
            $table->string('email', 150)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('subject', 200)->nullable();    // news: headline
            $table->string('location', 150)->nullable();   // news: where it happened
            $table->text('message');
            $table->json('photos')->nullable();            // news: stored image paths
            $table->string('ip', 45)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'created_at']);
            $table->index('read_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
