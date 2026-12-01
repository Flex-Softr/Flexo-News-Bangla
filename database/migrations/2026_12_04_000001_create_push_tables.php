<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Own Web Push (VAPID): browsers that said "allow", and the queue of notifications to send them. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('endpoint_hash', 64)->unique();
            $table->text('endpoint');
            $table->string('p256dh', 200);
            $table->string('auth', 100);
            $table->boolean('is_staff')->default(false);
            $table->string('agent', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('push_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 150);
            $table->string('body', 300)->nullable();
            $table->string('url', 500);
            $table->string('image', 500)->nullable();
            $table->boolean('is_test')->default(false);
            $table->string('status', 10)->default('queued');   // queued | sending | done
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('sent')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->unsignedBigInteger('cursor')->default(0);  // last subscription id handled
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->boolean('push_pending')->default(false)->after('push_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('articles', fn (Blueprint $t) => $t->dropColumn('push_pending'));
        Schema::dropIfExists('push_campaigns');
        Schema::dropIfExists('push_subscriptions');
    }
};
