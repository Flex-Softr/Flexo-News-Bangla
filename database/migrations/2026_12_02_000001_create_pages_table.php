<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Static pages (About, Privacy policy, Terms ...) edited from the admin panel. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 120)->unique();
            $table->longText('body');
            $table->boolean('is_published')->default(true);
            $table->boolean('show_in_footer')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // Starter pages (generic text; the owner edits them in Admin -> পেজ)
        $now = now();
        $rows = [
            ['আমাদের সম্পর্কে', 'about', '<p>এই পেজটি আপনার প্রতিষ্ঠান সম্পর্কে। অ্যাডমিন প্যানেলের "পেজ" মেনু থেকে এই লেখা বদলে নিন: আপনারা কারা, কবে শুরু, কী উদ্দেশ্য এবং কীভাবে যোগাযোগ করবেন।</p>'],
            ['গোপনীয়তা নীতি', 'privacy-policy', '<p>আমরা পাঠকের ব্যক্তিগত তথ্যের গোপনীয়তাকে গুরুত্ব দিই। এই ওয়েবসাইট ভিজিটরের তথ্য শুধু সাইট ভালোভাবে চালাতে ও পাঠক-পরিসংখ্যান বুঝতে ব্যবহার করে। আপনার অনুমতি ছাড়া কোনো ব্যক্তিগত তথ্য তৃতীয় পক্ষের কাছে বিক্রি বা হস্তান্তর করা হয় না।</p><p>এই নীতি প্রয়োজনে হালনাগাদ করা হতে পারে। প্রশ্ন থাকলে আমাদের সাথে যোগাযোগ করুন।</p>'],
            ['শর্তাবলি', 'terms', '<p>এই ওয়েবসাইটের সংবাদ, ছবি ও ভিডিও কর্তৃপক্ষের অনুমতি ছাড়া অন্যত্র প্রকাশ করা যাবে না। পাঠকের মন্তব্য বা পাঠানো তথ্যের দায় প্রেরকের। আইনবিরোধী বা আপত্তিকর কনটেন্ট কর্তৃপক্ষ যেকোনো সময় সরিয়ে ফেলার অধিকার রাখে।</p>'],
        ];
        foreach ($rows as $i => [$title, $slug, $body]) {
            DB::table('pages')->insert([
                'title' => $title, 'slug' => $slug, 'body' => $body, 'is_published' => true,
                'show_in_footer' => true, 'position' => $i + 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
