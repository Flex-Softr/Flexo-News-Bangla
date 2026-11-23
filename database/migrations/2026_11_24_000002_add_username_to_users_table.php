<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('email');
        });

        // existing staff get a username made from the part of their email before the "@"
        $taken = [];
        foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $u) {
            $base = (string) Str::of(Str::before($u->email, '@'))->lower()->replaceMatches('/[^a-z0-9._-]/', '')->ltrim('._-')->limit(26, '');
            $base = strlen($base) >= 3 ? $base : 'user'.$u->id;
            $name = $base;
            for ($i = 2; isset($taken[$name]); $i++) {
                $name = $base.$i;
            }
            $taken[$name] = true;
            DB::table('users')->where('id', $u->id)->update(['username' => $name]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
