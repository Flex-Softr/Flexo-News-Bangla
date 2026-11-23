<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The "news photo card" (1200x630 JPG) is drawn in the editor's browser and uploaded here,
     * because PHP's GD cannot shape Bangla conjuncts correctly on most hosts.
     *  card_path : file in public/uploads/cards
     *  card_for  : the article's updated_at when the card was made -> if the article is edited
     *              later the card is "stale" and gets regenerated automatically.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('card_path')->nullable()->after('image_caption');
            $table->timestamp('card_for')->nullable()->after('card_path');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['card_path', 'card_for']);
        });
    }
};
