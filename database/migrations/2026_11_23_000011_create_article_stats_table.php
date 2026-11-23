<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One small row per article per day (views, photo-card downloads, shares).
     * Powers Admin -> অ্যানালিটিক্স ("today / 7 days / 30 days"). The lifetime counter
     * articles.views_count stays as it was.
     */
    public function up(): void
    {
        Schema::create('article_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('card_downloads')->default(0);
            $table->unsignedInteger('shares')->default(0);

            $table->unique(['article_id', 'day']);
            $table->index('day');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->timestamp('push_sent_at')->nullable()->after('card_for');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn('push_sent_at');
        });
        Schema::dropIfExists('article_stats');
    }
};
