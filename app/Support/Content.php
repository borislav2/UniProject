<?php

namespace App\Support;

use App\Models\ContentBlock;
use Illuminate\Support\Facades\Cache;

/**
 * Site content: defaults come from config/creatium.php (Bulgarian) and config/creatium_en.php (English),
 * and anything edited in the admin panel (content_blocks table) replaces the default for that key and language.
 * Bound as a singleton, so the table is read at most once per request (and cached between requests).
 */
class Content
{
    /** Content keys editable in the admin panel, in menu order. */
    public const BLOCKS = [
        'home_hero' => 'Начална страница: горна част',
        'home_problem' => 'Начална страница: „Проблемът vs. Синергията“',
        'home_engine' => 'Начална страница: „Двигателят“',
        'home_trust' => 'Начална страница: доказателства, „С кого работим“, принципи, браншове, блог',
        'home_process' => 'Начална страница: работен процес',
        'home_contact' => 'Начална страница: контакти',
        'services_page' => 'Услуги',
        'plans' => 'Пакети и цени',
        'questions' => 'Често задавани въпроси (страница „Въпроси“)',
        'about' => 'За нас: текст',
        'team' => 'За нас: екипът',
    ];

    /** Pages with their own SEO settings (route names without the "en." prefix). */
    public const SEO_PAGES = [
        'home' => 'Начало',
        'services' => 'Услуги',
        'site-check' => 'Проверка на сайт',
        'packages' => 'Пакети',
        'faq' => 'Често задавани въпроси',
        'portfolio' => 'Проекти',
        'blog.index' => 'Новини',
        'about' => 'За нас',
        'contact' => 'Контакти',
        'privacy' => 'Политика за поверителност',
        'terms' => 'Общи условия',
        'cookies' => 'Политика за бисквитките',
    ];

    /** Labels for content fields in the admin form. Unknown keys are shown as they are. */
    public const FIELD_LABELS = [
        'title' => 'Заглавие', 'highlight' => 'Заглавие: втора част (в цвят)', 'subtitle' => 'Подзаглавие', 'text' => 'Текст',
        'intro' => 'Въведение', 'cards' => 'Карти', 'icon' => 'Икона', 'slug' => 'Котва в адреса (латиница)', 'tag' => 'Етикет под заглавието',
        'description' => 'Кратко описание', 'details' => 'Подробно (при „Вижте повече“)', 'includes' => 'Какво включва (по едно на ред)',
        'name' => 'Име', 'price_note' => 'Цена', 'features' => 'Какво включва (по едно на ред)', 'highlighted' => 'Препоръчан (тъмна карта)',
        'q' => 'Въпрос', 'a' => 'Отговор', 'role' => 'Роля', 'image' => 'Снимка', 'linkedin' => 'LinkedIn (адрес на профила)', 'link' => 'Връзка към страница от сайта (по желание, напр. /proverka-na-sait)', 'proof_label' => 'Надпис над доказателствата', 'fit_list_label' => 'Надпис над списъка', 'bio' => 'Разказ за човека (по един абзац на ред)', 'skills' => 'Умения (по едно на ред)', 'paragraphs' => 'Абзаци (по един на ред)',
        'button' => 'Текст на бутона', 'scenarios' => 'Сценарии', 'label' => 'Етикет',
        'tech_title' => 'Блок 1: заглавие', 'tech_tag' => 'Блок 1: етикет', 'tech_items' => 'Блок 1: елементи', 'growth_title' => 'Блок 2: заглавие', 'growth_tag' => 'Блок 2: етикет', 'growth_items' => 'Блок 2: елементи', 'steps' => 'Стъпки', 'cta_title' => 'Призив: заглавие', 'cta_button' => 'Призив: бутон',
        'accent' => 'Думи от заглавието в цвят (по една на ред)', 'eyebrow' => 'Надзаглавие', 'proof' => 'Доказателства под горната част', 'value' => 'Число или кратък факт',
        'engine_eyebrow' => 'Двигателят: надзаглавие', 'engine_center' => 'Двигателят: текст в центъра на схемата',
        'fit_eyebrow' => '„С кого работим“: надзаглавие', 'fit_title' => '„С кого работим“: заглавие', 'fit_text' => '„С кого работим“: текст', 'fit_items' => '„С кого работим“: подходящи бизнеси',
        'agency_title' => 'Агенцията: заглавие', 'agency_accent' => 'Агенцията: думи от заглавието в цвят (по една на ред)', 'agency_facts' => 'Агенцията: три факта (не се показват в новия дизайн)',
        'principles_eyebrow' => 'Принципи: надзаглавие', 'principles_title' => 'Принципи: заглавие', 'principles_text' => 'Принципи: текст', 'principle_items' => 'Принципи',
        'demos_eyebrow' => 'Браншове: надзаглавие', 'demos_title' => 'Браншове: заглавие', 'demos_text' => 'Браншове: текст',
        'proof_cards' => 'Четирите квадрата под началото', 'guide_label' => 'Принципите: надпис над картите', 'guide_items' => 'Принципите, по които ви напътстваме', 'system_steps' => 'Системата: стъпки (1–6)',
        'engine_title' => 'Двигателят: заглавие', 'engine_subtitle' => 'Двигателят: подзаглавие', 'engine_button' => 'Двигателят: текст на връзката към услугите', 'engine_text' => 'Двигателят: въвеждащ текст', 'funnel_levels' => 'Двигателят: седемте нива на фунията',
        'stage' => 'Име на нивото', 'works_title' => 'Когато работи: заглавие', 'works_text' => 'Когато работи: текст', 'lesson' => 'Урок за фунията', 'off_title' => 'Ако спре: заглавие', 'off_text' => 'Ако спре: текст', 'funnel_ok_title' => 'Фуния: заглавие, когато всичко работи', 'funnel_ok_text' => 'Фуния: текст, когато всичко работи',
        'values_title' => 'Ценности: заглавие', 'values_subtitle' => 'Ценности: подзаглавие', 'values_text' => 'Ценности: текст', 'value_items' => 'Ценности (4 принципа)',
        'demos_subtitle' => 'Браншове: подзаглавие', 'demos_count_label' => 'Браншове: етикет на първото число (концепции)', 'demos_count_text' => 'Браншове: текст под първото число', 'industries_count_label' => 'Браншове: етикет на второто число (бранша)', 'industries_count_text' => 'Браншове: текст под второто число',
        'blog_eyebrow' => 'Блог: надзаглавие', 'blog_title' => 'Блог: заглавие', 'blog_text' => 'Блог: текст', 'contact_eyebrow' => 'Контакти: надзаглавие',
        'items' => 'Пакети', 'badge' => 'Етикет (напр. „Препоръчваме“)', 'audience' => 'За кого е', 'prices' => 'Цена на месец (един ред, напр. „от €200 / месец“)', 'build_title' => 'Първа част: заглавие', 'build_items' => 'Първа част (по един на ред, „Заглавие: текст“)', 'monthly_title' => 'Месечна част: заглавие', 'monthly_items' => 'Месечна част (по един на ред, „Заглавие: текст“)',
        'trust' => 'Лента с доверие (под заглавието)', 'year_total' => 'Общо за първата година (празно = скрито)', 'upgrade_note' => 'Бележка за преминаване към по-голям пакет (празно = скрито)',
        'compare_title' => 'Сравнение: заглавие', 'compare_note' => 'Сравнение: бележка под таблицата', 'compare' => 'Сравнение (стойности по ред на пакетите: yes, no или кратък текст)', 'values' => 'Стойности',
        'steps_title' => 'Как започваме: заглавие', 'steps' => 'Как започваме (стъпки)', 'terms_title' => 'Условия: заглавие', 'terms' => 'Условия',
        'faq_title' => 'Въпроси: заглавие', 'faq_groups' => 'Въпроси: теми от „Често задавани въпроси“ (по една на ред)', 'faq_questions' => 'Въпроси: още въпроси по точния им текст (по един на ред)',
        'call_title' => 'Разговор: заглавие (не се показва в новия дизайн)', 'call_text' => 'Разговор: текст (не се показва в новия дизайн)',
        'g_team_line' => 'Ред „Колко сме“ на „За нас“ ({count} = броят като дума, {names} = имената, взети от екипа)',
        'service' => 'Ключ на услугата (website, seo, google, email, support; празно води към всички услуги)',
        'g_hero_points' => 'Трите точки под заглавието (по една на ред)', 'g_parts' => 'Основните направления под първия екран (заглавие, текст, ключ на услугата)', 'g_approach_title' => 'Подходът: заглавие над направленията', 'g_approach' => 'Подходът: текст (по един абзац на ред)', 'g_why_title' => 'Защо Creatium Lab: заглавие', 'g_why' => 'Защо Creatium Lab: причини (заглавие и текст)', 'g_team_text' => 'Екипът на началната: текст (по един абзац на ред)', 'g_more' => 'Още текст под заглавието (по един абзац на ред)', 'g_brand' => 'Услуга без отделна страница (заглавие, текст, какво правим)', 'includes' => 'Какво правим (по едно на ред)', 'g_projects_title' => 'Проекти, заглавие', 'g_projects_subtitle' => 'Проекти, подзаглавие (когато няма реални проекти)', 'g_projects_real_text' => 'Проекти, текст под заглавието при реални проекти',
        'g_title_accent' => 'Заглавие: думи в цвят (по една на ред)', 'g_cards_note' => 'Бележка под пакетите', 'g_guarantee_days' => 'Гаранция: голямото число', 'g_guarantee_unit' => 'Гаранция: думата до числото', 'g_title' => 'Заглавие на страницата', 'g_subtitle' => 'Подзаглавие на страницата', 'g_includes_label' => 'Надпис над групите „Какво включва“', 'g_yearly_note' => 'Бележка при годишно плащане', 'g_items' => 'Пакети (име, цени, „Подходящо за“, групи)', 'from' => 'Думата пред цената (напр. от)', 'monthly' => 'Цена на месец (число в евро)', 'yearly' => 'Цена на година (число в евро; празно = месечната × 10)', 'groups' => 'Групи „Какво включва“', 'points' => 'Точки в групата (заглавие и текст)', 'g_steps_title' => 'Стъпки, заглавие', 'g_steps' => 'Нашите стъпки',
        'g_role' => 'Роля (показва се на „За нас“)', 'g_description' => 'Кратко описание (показва се на „За нас“)', 'g_bio' => 'Подробен текст (по един абзац, на „За нас“)', 'g_skills' => 'Области (по една на ред, на „За нас“)',
        'g_text' => 'Текст под заглавието', 'g_panel' => 'Интерактивен панел', 'presets_label' => 'Надпис над бързите бутони', 'preset_start' => 'Бърз бутон 1', 'preset_ads' => 'Бърз бутон 2', 'preset_full' => 'Бърз бутон 3', 'switches' => 'Седемте превключвателя (по един на ред)', 'active_label' => 'Надпис „Активни елементи“', 'of' => 'Думата между числата (2 от 7)', 'msg_low' => 'Текст при 0 до 2 активни', 'msg_traffic' => 'Текст при трафик без основа', 'msg_base' => 'Текст при основа без трафик', 'msg_mixed' => 'Текст при 3 до 5 активни', 'msg_full' => 'Текст при 6 или 7 активни',
        'testimonials' => 'Отзиви от клиенти (празно = не се показват)', 'quote' => 'Цитат', 'business' => 'Фирма', 'results' => 'Резултати (празно = не се показват)',
        'g_highlight' => 'Текст под заглавието (по желание, празно = не се показва)',
        'solution_title' => 'Решението: заглавие', 'solution_text' => 'Решението: текст', 'stats' => 'Цифри от изследвания', 'meaning' => 'Какво означава', 'source' => 'Източник', 'url' => 'Адрес на източника',
        'system_title' => 'Системата: заглавие', 'system_text' => 'Системата: текст', 'system_result' => 'Системата: резултат (думата накрая)', 'system_trust' => 'Системата: точки за доверие',
        'network_nodes' => 'Мрежата в горната част (по една дума на ред)',
        'g_goal_title' => 'Целта ни: заглавие', 'g_goal_accent' => 'Целта ни: думи от заглавието в цвят (по една на ред)', 'g_goal_text' => 'Целта ни: текст',
        'g_contact_title' => 'Контакти: заглавие', 'g_contact_text' => 'Контакти: текст',
        'g_portfolio_title' => 'Страница „Проекти“: заглавие над реалните проекти', 'g_portfolio_lead' => 'Страница „Проекти“: текст под заглавието',
        'g_ideas_title' => 'Страница „Проекти“: заглавие над сайтовете по браншове', 'g_ideas_text' => 'Страница „Проекти“: текст над сайтовете по браншове',
        'button_full' => 'Бутон при пълна система (6 или 7 активни)',
        'billing' => 'Годишно плащане', 'yearly_months' => 'Колко месеца се плащат за година (10 = 2 безплатни)', 'yearly_label' => 'Надпис при годишно плащане', 'note' => 'Бележка',
        'deposit' => 'Капаро (не се ползва, оставете празно)', 'card_items' => 'Точки на картата (по една на ред)', 'guarantee' => 'Гаранция', 'group' => 'Тема',
        'g_intro_title' => 'Въведение: заглавие', 'g_intro' => 'Въведение (по един абзац на ред)', 'g_method_title' => 'Как работим: заглавие (не се показва на „За нас“)', 'g_method' => 'Как работим, стъпки (не се показва на „За нас“)',
        'g_standards_title' => 'Принципи: заглавие (не се показва на „За нас“)', 'g_standards' => 'Принципи (не се показва на „За нас“)', 'g_founders_title' => 'Екипът: заглавие',
        'story_title' => 'История: заглавие', 'story' => 'История (по един абзац на ред)',
    ];

    /**
     * Полета, които чете само старият дизайн (CREATIUM_DESIGN=current), затова във формата са в сгъната група „Стар дизайн (резервен)“.
     * Само горното ниво на блока; полетата си остават в конфига и се запазват както преди (само подредбата във формата е различна).
     * Тук влизат само ключове, които никой друг не чете (нито G, нито презентацията, нито Kreo).
     */
    public const LEGACY_FIELDS = [
        'home_trust' => ['network_nodes', 'proof_cards', 'engine_button', 'funnel_ok_title', 'funnel_ok_text', 'demos_count_label', 'demos_count_text', 'industries_count_label', 'industries_count_text', 'blog_eyebrow'],
        'plans' => ['steps_title', 'terms_title'],
        'about' => ['story_title'],
    ];

    /** Страницата на сайта, която показва блока (име на маршрут), за връзката „Виж на сайта“. */
    public const BLOCK_PAGES = [
        'home_hero' => 'home', 'home_problem' => 'home', 'home_engine' => 'home', 'home_trust' => 'home', 'home_process' => 'home', 'home_contact' => 'home',
        'services_page' => 'services', 'plans' => 'packages', 'questions' => 'faq', 'about' => 'about', 'team' => 'about',
    ];

    /** Fields shown as a multi-line text box. */
    public const LONG_FIELDS = ['text', 'intro', 'description', 'details', 'a', 'subtitle', 'fit_text', 'principles_text', 'demos_text', 'blog_text', 'engine_text', 'values_text', 'works_text', 'off_text', 'lesson', 'funnel_ok_text', 'demos_count_text', 'industries_count_text'];

    /** An empty copy of a config structure, used for "add item" in the admin form. */
    public static function blank(mixed $template): mixed
    {
        if (is_bool($template)) {
            return false;
        }
        if (is_array($template)) {
            return array_is_list($template) ? [] : array_map([self::class, 'blank'], $template);
        }

        return null;
    }

    private const CACHE_KEY = 'content_blocks';

    private ?array $overrides = null;

    /** Content for the current language, e.g. get('services') or get('hero.title'). */
    public function get(string $key, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        [$top, $path] = array_pad(explode('.', $key, 2), 2, null);

        $value = $this->override($top, $locale) ?? $this->default($top, $locale);
        if (\App\Support\Subscription\PlanCatalog::active()) {
            $value = \App\Support\Subscription\ContentOverlay::apply($top, $locale, $value);
        }

        return $path === null ? $value : data_get($value, $path);
    }

    /**
     * Like get(), but keys added to the config after the admin last saved the block still come through
     * (the admin's values win for every key it has).
     */
    public function withDefaults(string $key, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return (array) $this->get($key, $locale) + (array) $this->default($key, $locale);
    }

    /** Като withDefaults(), но без абонаментния модел: за админа, вече изпратените оферти и старите пакети. */
    public function legacy(string $key, ?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        [$top, $path] = array_pad(explode('.', $key, 2), 2, null);
        $value = $this->override($top, $locale) ?? $this->default($top, $locale);

        return (array) ($path === null ? $value : data_get($value, $path)) + (array) $this->default($key, $locale);
    }

    /** The value from the config files, ignoring admin edits. */
    public function default(string $key, string $locale): mixed
    {
        return ($locale === 'en' ? config("creatium_en.$key") : null) ?? config("creatium.$key");
    }

    public function override(string $key, string $locale): mixed
    {
        $this->overrides ??= $this->load();

        return $this->overrides[$locale][$key] ?? null;
    }

    /** SEO overrides for a page ("home", "blog.index", ...), only the filled-in fields. */
    public function seo(string $page, ?string $locale = null): array
    {
        $seo = array_filter((array) $this->override("seo:$page", $locale ?? app()->getLocale()), 'filled');
        // При новия модел: пакетите имат ново заглавие и описание; другаде пада само поле със стара цена или име. Записът остава.
        if (\App\Support\Subscription\PlanCatalog::active()) {
            $seo = $page === 'packages' ? [] : array_filter($seo, fn ($v) => ! is_string($v) || ! preg_match(\App\Support\Subscription\ContentOverlay::STALE, $v));
        }

        return $seo;
    }

    public function save(string $key, string $locale, mixed $value, ?int $userId = null): void
    {
        ContentBlock::updateOrCreate(['key' => $key, 'locale' => $locale], ['value' => $value, 'updated_by' => $userId]);
        $this->flush();
    }

    public function reset(string $key, string $locale): void
    {
        ContentBlock::where(['key' => $key, 'locale' => $locale])->delete();
        $this->flush();
    }

    public function flush(): void
    {
        $this->overrides = null;
        Cache::forget(self::CACHE_KEY);
    }

    private function load(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => ContentBlock::all()
                ->groupBy('locale')
                ->map(fn ($rows) => $rows->pluck('value', 'key')->all())
                ->all());
        } catch (\Throwable) {
            // Before the first migration there is no table: just use the config defaults.
            return [];
        }
    }
}
