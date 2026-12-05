@extends('layouts.public')

{{-- Изтекъл линк към онлайн офертата (след 60 дни), дизайн Г. --}}
@section('title', $text['expired_title'] ?? '')
@section('meta_description', '')
@section('g_lean', 'inner')

@section('content')
@include('partials.g.page-head', ['heading' => $text['expired_title'], 'sub' => $text['expired_text']])
<section class="g-s g-last">
    <div class="g-wrap g-narrow">
        <p><a class="g-btn g-big" href="{{ lroute('contact') }}">{{ $text['contact_button'] }}</a></p>
    </div>
</section>
@endsection
