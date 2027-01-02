@extends('layouts.public')

{{-- /kontakti in design G: the one contact form (third round, 16.11.2026) with the phones (call, Viber and WhatsApp) beside it. --}}
@section('title', __('Контакти и запитване за проект'))
@section('meta_description', __('Свържете се с Creatium Lab, за да обсъдим уебсайт, SEO, дигитален маркетинг или друг проект за развитието на бизнеса ви.'))
@section('g_lean', 'inner')

@section('content')
@include('partials.g.contact-section', ['anchor' => 'kontakt', 'asH1' => true, 'full' => true])
@endsection
