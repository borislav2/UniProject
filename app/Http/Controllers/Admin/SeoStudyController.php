<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Seo\SiteStudy;

/** „SEO“ → „Изследване на сайтове“: същите числа като публичната страница и колко сайта още трябват, за да се появи тя. */
class SeoStudyController extends Controller
{
    public function index()
    {
        return view('admin.seo.study', ['study' => SiteStudy::get()]);
    }

    /** Смята наново (числата иначе се обновяват веднъж на 24 часа). */
    public function refresh()
    {
        SiteStudy::flush();

        return redirect()->route('admin.seo.study')->with('success', 'Числата са преизчислени.');
    }
}
