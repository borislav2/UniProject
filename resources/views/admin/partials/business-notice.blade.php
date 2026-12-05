{{--
    „Вече е в Обаждания, Владимир, 02.12“: същият бизнес на друго място ($matches от App\Support\Admin\BusinessMatch).
    Червеникав, когато някой вече е говорил с него (обаждане с резултат, LinkedIn след „Намерен“, изпратено писмо, запитване).
--}}
@if(isset($matches) && $matches->isNotEmpty())
    <span class="adm-dup {{ $matches->contains('talked', true) ? 'talked' : '' }}" data-business-notice>
        Вече е в
        @foreach($matches->take(3) as $match)
            <a href="{{ $match['url'] }}" @if($match['detail'])title="{{ $match['detail'] }}"@endif>{{ \App\Support\Admin\BusinessMatch::line($match) }}</a>@unless($loop->last) · @endunless
        @endforeach
        @if($matches->count() > 3)и още {{ $matches->count() - 3 }}@endif
    </span>
@endif
