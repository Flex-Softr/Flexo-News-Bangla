@extends('layouts.admin')
@section('title', 'লোকেশন ইম্পোর্ট')

@section('content')
    <div class="page-head">
        <h1>লোকেশন ইম্পোর্ট / এক্সপোর্ট</h1>
        <a class="btn btn--ghost" href="{{ route('admin.locations.index') }}">← লোকেশন তালিকা</a>
    </div>

    <section class="box">
        <h2>কীভাবে কাজ করে (৩ ধাপ)</h2>
        <ol class="steps">
            <li><b>নমুনা ফাইল নামান:</b> <a href="{{ route('admin.locations.sample') }}">locations-sample.csv</a> — Excel বা Google Sheets-এ খোলে।</li>
            <li><b>এক সারিতে একটি জায়গা, পুরো ঠিকানাসহ,</b> প্রতি স্তরের জন্য একটি করে ঘর (কলাম)।
                যত স্তর দরকার তত কলাম; ডানের ঘর ফাঁকা রাখলে ওই সারির স্তর সেখানেই শেষ।</li>
            <li><b>ফাইল সেভ করুন CSV (UTF-8) হিসেবে</b> এবং নিচে আপলোড করুন। বাংলা ঠিক রাখতে অবশ্যই "CSV UTF-8" বেছে নিন।</li>
        </ol>
        <table class="table csv-demo">
            <thead><tr>@foreach (array_pad($levels, 5, '…') as $l)<th>কলাম {{ $loop->iteration }} ({{ $l }})</th>@endforeach</tr></thead>
            <tbody>
                <tr><td>খুলনা</td><td>খুলনা</td><td>দাকোপ</td><td>সুতারখালী</td><td>১ নং ওয়ার্ড</td></tr>
                <tr><td>খুলনা</td><td>খুলনা</td><td>ডুমুরিয়া</td><td></td><td></td></tr>
                <tr><td>খুলনা</td><td>বাগেরহাট</td><td></td><td></td><td></td></tr>
            </tbody>
        </table>
        <ul class="hint-list">
            <li>উপরের স্তর (খুলনা বিভাগ) প্রতি সারিতে লিখতে হবে; একই নাম বারবার থাকলে একবারই তৈরি হয়।</li>
            <li>শুধু বিভাগ ও জেলা চাইলে দুই কলামই যথেষ্ট। উপজেলা, ইউনিয়ন, ওয়ার্ড লাগলে কলাম বাড়ান। একেক জেলায় একেক রকম গভীরতাও চলে।</li>
            <li>একই ফাইল আবার ইম্পোর্ট করলে ডুপ্লিকেট হয় না; কিছু মোছাও হয় না। শুধু নতুনগুলো যোগ হয়।</li>
            <li>একসাথে ৩০,০০০ সারি এবং ৮ MB পর্যন্ত।</li>
        </ul>
    </section>

    <section class="box">
        <h2>ইম্পোর্ট করুন</h2>
        <form method="post" action="{{ route('admin.locations.import.store') }}" enctype="multipart/form-data" class="form">
            @csrf
            <label>CSV ফাইল <input type="file" name="file" accept=".csv,.txt,text/csv"></label>
            @error('file')<p class="error">{{ $message }}</p>@enderror
            <label>অথবা এখানে সরাসরি পেস্ট করুন (Excel থেকে কপি করলেও হয়)
                <textarea name="text" rows="6" placeholder="খুলনা,খুলনা,দাকোপ&#10;খুলনা,বাগেরহাট"></textarea>
            </label>
            <label class="check"><input type="checkbox" name="has_header" value="1"> প্রথম সারিটি শিরোনাম (এটা বাদ যাবে)</label>
            <button class="btn" type="submit">ইম্পোর্ট</button>
        </form>
    </section>

    <section class="box">
        <h2>তৈরি ডেটা ও ব্যাকআপ</h2>
        <form method="post" action="{{ route('admin.locations.import.defaults') }}" style="display:inline">
            @csrf
            <button class="btn btn--ghost" type="submit">বাংলাদেশের ৮ বিভাগ ও ৬৪ জেলা যোগ করুন</button>
        </form>
        <a class="btn btn--ghost" href="{{ route('admin.locations.export') }}">এখনকার সব লোকেশন CSV করে নামান ({{ bn_digits($total) }}টি)</a>
        <p class="hint">উপজেলা-ইউনিয়নের জন্য সরকারি/ওপেন ডেটা CSV আকারে সাজিয়ে এখানে ইম্পোর্ট করুন। ভুল হলে এক্সপোর্ট করে Excel-এ ঠিক করে আবার ইম্পোর্ট করা যায়।</p>
    </section>
@endsection
