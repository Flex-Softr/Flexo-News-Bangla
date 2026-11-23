<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Categories become fully controllable from the dashboard:
     *  - parent_id      : sub-menus (shown in the slide-out menu)
     *  - home_position  : order of the block on the home page (menu order stays in "position")
     *  - home_layout    : which design the home block uses (see App\Enums\HomeLayout)
     *  - home_limit     : how many stories the home block shows
     *  - color          : accent colour of the block heading
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('categories')->nullOnDelete();
            $table->unsignedInteger('home_position')->default(0)->after('position');
            $table->string('home_layout', 20)->default('lead_side')->after('home_position');
            $table->unsignedTinyInteger('home_limit')->default(5)->after('home_layout');
            $table->string('color', 7)->nullable()->after('home_limit');
        });

        // Existing rows keep today's order on the home page too.
        DB::table('categories')->update(['home_position' => DB::raw('position')]);
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn(['home_position', 'home_layout', 'home_limit', 'color']);
        });
    }
};
