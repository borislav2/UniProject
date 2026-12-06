<?php

namespace App\Http\Controllers;

use App\Support\Seo\SiteStudy;

/** /izsledvane-na-saitove: общи числа от проверените сайтове. Под минималната извадка страницата не съществува (404). */
class SiteStudyController extends Controller
{
    public function show()
    {
        abort_unless(SiteStudy::available(), 404);

        $study = SiteStudy::get();
        $text = (array) site('site_study');
        $period = SiteStudy::period($study, $text);
        $date = \Illuminate\Support\Carbon::parse($study['computed_at'])->format('d.m.Y');

        return gview('site-study', compact('study', 'text', 'period', 'date'));
    }
}
