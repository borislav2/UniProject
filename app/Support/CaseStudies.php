<?php

namespace App\Support;

use App\Models\Project;

/**
 * Страниците за реални проекти /proekti/{slug} (`/en/projects/{slug}`), SEO фаза 1 (21.12.2026).
 * Фактите (домейн, адрес, снимка, свързани услуги) са в българската конфигурация `creatium.case_studies`, текстовете са
 * по език (английската конфигурация има само текстовете). Публичният проект (снимки, описание) се намира по домейна на сайта;
 * от него се четат само публичните полета, никога бележки, финанси или данни от CRM.
 */
class CaseStudies
{
    public static function slugs(): array
    {
        return array_keys((array) config('creatium.case_studies'));
    }

    public static function find(string $slug, ?string $locale = null): ?array
    {
        $locale ??= app()->getLocale();
        $base = config("creatium.case_studies.$slug");
        if (! $base) {
            return null;
        }

        return ($locale === 'en' ? (array) config("creatium_en.case_studies.$slug") : []) + $base + ['slug' => $slug];
    }

    public static function url(string $slug, ?string $locale = null): string
    {
        return lroute('case-study', ['slug' => $slug], $locale);
    }

    /** Адресът на страницата за проект, ако за него има такава (по домейна на сайта), иначе null. */
    public static function urlForProject(Project $project): ?string
    {
        $host = self::host((string) $project->website_url);
        foreach (self::slugs() as $slug) {
            if ($host !== '' && $host === (string) config("creatium.case_studies.$slug.match")) {
                return self::url($slug);
            }
        }

        return null;
    }

    /** Публичният завършен проект на този сайт, ако е записан в админа. */
    public static function project(array $study): ?Project
    {
        $match = (string) ($study['match'] ?? '');
        if ($match === '') {
            return null;
        }

        return Project::query()->where('is_public', true)->where('status', 'Completed')->get()
            ->first(fn (Project $p) => self::host((string) $p->website_url) === $match);
    }

    public static function host(string $url): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
    }
}
