@extends('layouts.public')

{{-- „Какво открихме в проверените сайтове“ в дизайн G. Числата идват от App\Support\Seo\SiteStudy, текстовете от site('site_study'). --}}
@section('title', $text['seo_title'] ?? '')
@section('meta_description', $text['seo_description'] ?? '')
@section('g_lean', 'inner')

@push('head')
    @include('partials.study-ld')
@endpush

@section('content')
@include('partials.g.page-head', ['heading' => $text['title'] ?? '', 'sub' => strtr($text['lead'] ?? '', [':n' => $study['sites'], ':period' => $period])])
<section class="g-s g-last">
    <div class="g-wrap g-narrow">
        @include('partials.study-body', ['g' => true])
    </div>
</section>
@endsection
