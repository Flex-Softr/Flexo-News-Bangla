<?php

/*
 * Bangla validation messages for the rules this project uses.
 * Any rule not listed here automatically falls back to the English text
 * shipped with Laravel (fallback locale = en), so nothing ever breaks.
 */
return [
    'required' => ':attribute ফিল্ডটি পূরণ করা আবশ্যক।',
    'string' => ':attribute অবশ্যই টেক্সট হতে হবে।',
    'email' => ':attribute একটি সঠিক ইমেইল ঠিকানা হতে হবে।',
    'unique' => 'এই :attribute আগেই ব্যবহার করা হয়েছে।',
    'exists' => 'নির্বাচিত :attribute সঠিক নয়।',
    'confirmed' => ':attribute নিশ্চিতকরণ মিলছে না।',
    'current_password' => 'বর্তমান পাসওয়ার্ড সঠিক নয়।',
    'date' => ':attribute একটি সঠিক তারিখ হতে হবে।',
    'image' => ':attribute অবশ্যই একটি ছবি হতে হবে।',
    'mimes' => ':attribute অবশ্যই :values ধরনের ফাইল হতে হবে।',
    'enum' => 'নির্বাচিত :attribute সঠিক নয়।',
    'integer' => ':attribute অবশ্যই সংখ্যা হতে হবে।',
    'uploaded' => ':attribute আপলোড করা যায়নি।',
    'max' => [
        'string' => ':attribute সর্বোচ্চ :max অক্ষরের হতে পারবে।',
        'file' => ':attribute সর্বোচ্চ :max কিলোবাইটের হতে পারবে।',
        'numeric' => ':attribute সর্বোচ্চ :max হতে পারবে।',
    ],
    'min' => [
        'string' => ':attribute কমপক্ষে :min অক্ষরের হতে হবে।',
        'numeric' => ':attribute কমপক্ষে :min হতে হবে।',
    ],
    'password' => [
        'letters' => ':attribute-এ কমপক্ষে একটি অক্ষর থাকতে হবে।',
        'mixed' => ':attribute-এ বড় ও ছোট হাতের অক্ষর থাকতে হবে।',
        'numbers' => ':attribute-এ কমপক্ষে একটি সংখ্যা থাকতে হবে।',
        'symbols' => ':attribute-এ কমপক্ষে একটি চিহ্ন থাকতে হবে।',
        'uncompromised' => ':attribute ডেটা লিকে পাওয়া গেছে। অন্য পাসওয়ার্ড দিন।',
    ],

    'attributes' => [],
];
