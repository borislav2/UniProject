@extends('layouts.public')

{{-- „Какво открихме в проверените сайтове“ в сегашния дизайн. Числата идват от App\Support\Seo\SiteStudy, текстовете от site('site_study'). --}}
@section('title', $text['seo_title'] ?? '')
@section('meta_description', $text['seo_description'] ?? '')

@push('head')
    @include('partials.study-ld')
@endpush

@section('content')
@include('partials/page-header', ['heading' => $text['title'] ?? '', 'sub' => strtr($text['lead'] ?? '', [':n' => $study['sites'], ':period' => $period])])

<section class="py-12 bg-white dark:bg-ink-950">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        @include('partials.study-body', ['g' => false])
    </div>
</section>
@endsection
