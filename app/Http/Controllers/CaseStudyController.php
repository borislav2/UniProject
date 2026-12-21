<?php

namespace App\Http\Controllers;

use App\Support\CaseStudies;
use App\Support\ProjectShots;

class CaseStudyController extends Controller
{
    public function show(string $slug)
    {
        $study = CaseStudies::find($slug);
        abort_unless($study, 404);
        $project = CaseStudies::project($study);

        $services = collect($study['services'] ?? [])->map(fn ($key) => [
            'label' => site('service_pages')[$key]['menu'] ?? $key,
            'href' => PageController::serviceUrl($key),
        ])->all();
        if (app()->getLocale() === 'bg' && ! empty($study['industry_page'])) {
            $services[] = ['label' => config("creatium.industry_pages.{$study['industry_page']}.title"), 'href' => route('industry', $study['industry_page'])];
        }

        $alternates = ['bg' => CaseStudies::url($slug, 'bg'), 'en' => CaseStudies::url($slug, 'en')];

        return gview('case-study', [
            'slug' => $slug,
            'study' => $study,
            'project' => $project,
            'shots' => $project ? ProjectShots::for($project) : ['desktop' => null, 'mobile' => null],
            'services' => $services,
            'pageAlternates' => $alternates,
            'hreflangAlternates' => $alternates,
            'seo' => ['meta_title' => $study['seo_title'], 'meta_description' => $study['seo_description']],
        ]);
    }
}
