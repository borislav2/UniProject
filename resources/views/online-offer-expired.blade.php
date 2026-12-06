@extends('layouts.public')

{{-- Изтекъл линк към онлайн офертата (след 60 дни), стар дизайн. --}}
@section('title', $text['expired_title'] ?? '')
@section('meta_description', '')

@section('content')
@include('partials/page-header', ['heading' => $text['expired_title'], 'sub' => $text['expired_text']])
<section class="py-16 md:py-24 bg-white dark:bg-ink-950">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        <a href="{{ lroute('contact') }}" class="btn-shine inline-flex items-center justify-center gap-2 bg-brand-950 text-white py-3.5 px-8 rounded-xl font-semibold hover:bg-brand-800 transition-colors dark:bg-white dark:text-brand-950 dark:hover:bg-brand-100">{{ $text['contact_button'] }}</a>
    </div>
</section>
@endsection
