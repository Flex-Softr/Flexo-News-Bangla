<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Bangla slugs are percent-encoded in URLs and easily pass 500 characters. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('push_campaigns', function (Blueprint $table) {
            $table->text('url')->change();
            $table->text('image')->nullable()->change();
        });
    }

    public function down(): void {}
};
