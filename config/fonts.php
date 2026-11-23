<?php

/*
|--------------------------------------------------------------------------
| Built-in (self-hosted) Bangla fonts
|--------------------------------------------------------------------------
| Every file lives in public/fonts, so visitors see the exact font even if it is
| not installed on their device, and no Google request is made.
| The matching @font-face rules are in public/css/fonts.css (the browser only
| downloads a font when a page really uses it).
|
| Adding one more font: put the .woff2 in public/fonts, add a line here and the
| @font-face rule in fonts.css. (Easier: upload it in Admin -> ফন্ট, no code.)
| 'kind' only groups the dropdown.
*/

return [
    'default' => 'noto-sans',

    'kinds' => ['sans' => 'সাধারণ (Sans)', 'serif' => 'সেরিফ', 'display' => 'ডিসপ্লে / হেডলাইন'],

    'families' => [
        'noto-sans' => ['label' => 'নোটো সান্স বাংলা', 'family' => 'Noto Sans Bengali', 'kind' => 'sans'],
        'hind-siliguri' => ['label' => 'হিন্দ শিলিগুড়ি', 'family' => 'Hind Siliguri', 'kind' => 'sans'],
        'anek-bangla' => ['label' => 'আনেক বাংলা', 'family' => 'Anek Bangla', 'kind' => 'sans'],
        'baloo-da-2' => ['label' => 'বালু দা ২', 'family' => 'Baloo Da 2', 'kind' => 'sans'],
        'solaiman-lipi' => ['label' => 'সোলাইমান লিপি', 'family' => 'SolaimanLipi', 'kind' => 'sans'],
        'kalpurush' => ['label' => 'কালপুরুষ', 'family' => 'Kalpurush', 'kind' => 'sans'],
        'nikosh' => ['label' => 'নিকষ', 'family' => 'Nikosh', 'kind' => 'sans'],
        'siyam-rupali' => ['label' => 'সিয়াম রূপালী', 'family' => 'Siyam Rupali', 'kind' => 'sans'],
        'noto-serif' => ['label' => 'নোটো সেরিফ বাংলা', 'family' => 'Noto Serif Bengali', 'kind' => 'serif'],
        'tiro-bangla' => ['label' => 'টিরো বাংলা', 'family' => 'Tiro Bangla', 'kind' => 'serif'],
        'li-badhon' => ['label' => 'লি বাঁধন বর্ণশৈলী', 'family' => 'Li Badhon Bornoshoily', 'kind' => 'display'],
        'li-subha' => ['label' => 'লি শুভ লেটারপ্রেস', 'family' => 'Li Subha Letterpress', 'kind' => 'display'],
        'atma' => ['label' => 'আত্মা', 'family' => 'Atma', 'kind' => 'display'],
        'mina' => ['label' => 'মীনা', 'family' => 'Mina', 'kind' => 'display'],
        'galada' => ['label' => 'গালাদা (হাতের লেখা)', 'family' => 'Galada', 'kind' => 'display'],
    ],
];
