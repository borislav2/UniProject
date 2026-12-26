<?php

namespace App\Support\Admin;

/**
 * Профилите в админа: един източник за менюто, „Днес“ и долното меню на телефона.
 *
 * Менюто е едно и кратко за всички (SECTIONS), екраните са табове вътре в раздела. Профилът решава само какво показва „Днес“,
 * „+ Ново“ и долното меню на телефона. Правата остават по роля (потребители и финанси са само за роля admin).
 *
 * Елемент от менюто: ['route', 'match' => [маски за routeIs], 'icon', 'label', 'badge' => ключ от Badges или null].
 */
class Profiles
{
    public const DEFAULT = 'all';

    public const PROFILES = [
        'all' => [
            'label' => 'Админ',
            'description' => 'Общият акаунт: вижда всичко, всички раздели в менюто и целия екип в „Днес“.',
        ],
        'dev' => [
            'label' => 'Сайтове и техника',
            'description' => 'Проекти, абонаменти и наблюдение на сайтовете на клиентите, проверки на сайт и здраве на системата.',
        ],
        'sales' => [
            'label' => 'Маркетинг и продажби',
            'description' => 'Запитвания, възможности (поръчки и партньори), потенциални клиенти и обаждания, чат разговори, статистика и SEO (страници, статии, здраве на сайта, ключови думи).',
        ],
        'brand' => [
            'label' => 'Бранд и съдържание',
            'description' => 'Блог, имейли до клиенти, LinkedIn, отговори на отзиви и текстовете по страниците.',
        ],
    ];

    /** Всички раздели на админа по групи; профилите избират от тях. Ключът е името на маршрута. */
    private static function catalog(): array
    {
        $item = fn (string $route, $match, string $icon, string $label, ?string $badge = null) => [
            'route' => $route, 'match' => (array) $match, 'icon' => $icon, 'label' => $label, 'badge' => $badge,
        ];

        return [
            'today' => $item('admin.today', 'admin.today', 'calendar', 'Днес', 'today'),
            'dashboard' => $item('admin.dashboard', 'admin.dashboard', 'tachometer-alt', 'Табло'),
            'inquiries' => $item('admin.inquiries.index', 'admin.inquiries.*', 'envelope', 'Запитвания', 'inquiries'),
            'site-checks' => $item('admin.site-checks.index', 'admin.site-checks.*', 'globe', 'Проверки на сайт', 'site_checks'),
            'projects' => $item('admin.projects.index', ['admin.projects.index', 'admin.projects.create', 'admin.projects.show', 'admin.projects.edit', 'admin.projects.brief'], 'project-diagram', 'Проекти'),
            'clients' => $item('admin.clients.index', 'admin.clients.*', 'users', 'Абонаменти', 'late_payments'),
            'client-emails' => $item('admin.client-emails.index', 'admin.client-emails.*', 'paper-plane', 'Имейли до клиенти'),
            'chats' => $item('admin.chats.index', 'admin.chats.*', 'quote-left', 'Чат разговори'),
            // Търсене, одобрение, писма, обаждания, LinkedIn, съобщения и автопилот са табовете на самия раздел (admin/outreach/_tabs).
            'outreach' => $item('admin.outreach.index', ['admin.outreach.*', 'admin.linkedin.*', 'admin.messages.*', 'admin.scripts*'], 'magnifying-glass', 'Потенциални клиенти', 'queue'),
            'future' => $item('admin.projects.future', 'admin.projects.future', 'handshake', 'Бъдещи клиенти'),
            'calls-next' => $item('admin.outreach.calls.next', ['admin.outreach.calls.next', 'admin.outreach.calls.back', 'admin.outreach.calls.skip'], 'phone-volume', 'Следващо обаждане', 'callbacks'),
            'opportunities' => $item('admin.opportunities.index', 'admin.opportunities.*', 'file-contract', 'Възможности', 'opportunities'),
            'stats' => $item('admin.stats', 'admin.stats', 'chart-line', 'Статистика'),
            'reviews' => $item('admin.reviews.index', 'admin.reviews.*', 'reply', 'Отговори на отзиви'),
            'posts' => $item('admin.posts.index', ['admin.posts.index', 'admin.posts.create', 'admin.posts.store', 'admin.posts.edit', 'admin.posts.update', 'admin.posts.destroy', 'admin.posts.facebook', 'admin.posts.linkedin'], 'newspaper', 'Блог'),
            'post-calendar' => $item('admin.posts.calendar', 'admin.posts.calendar*', 'calendar', 'Календар на блога'),
            'post-categories' => $item('admin.post-categories.index', 'admin.post-categories.*', 'tags', 'Категории на блога'),
            'content' => $item('admin.content.index', 'admin.content.*', 'pen-to-square', 'Текстове по страниците'),
            'seo' => $item('admin.seo.index', 'admin.seo.*', 'magnifying-glass', 'SEO'),
            'categories' => $item('admin.categories.index', 'admin.categories.*', 'tags', 'Категории на проекти'),
            'technologies' => $item('admin.technologies.index', 'admin.technologies.*', 'cogs', 'Технологии'),
            'users' => $item('admin.users.index', 'admin.users.*', 'users', 'Потребители'),
            'finance' => $item('admin.finance.index', 'admin.finance.*', 'chart-line', 'Финанси'),
            'first-ten' => $item('admin.first-ten', 'admin.first-ten', 'chart-line', 'Първите 10'),
            'plans' => $item('admin.plans.index', 'admin.plans.*', 'file-contract', 'Абонаментни планове'),
            'company' => $item('admin.company.edit', 'admin.company.*', 'user-gear', 'Фирмени данни'),
            'health' => $item('admin.health', 'admin.health', 'heart-pulse', 'Здраве на системата'),
            'profile' => $item('admin.profile.edit', 'admin.profile.*', 'user-gear', 'Моят профил'),
        ];
    }

    /**
     * Разделите в менюто (26.12.2026, видеото на собствениците: „много информация, да се махне от лявата страна“). Всеки раздел е един ред
     * в менюто, а екраните му са табове най-горе на страницата. Ключ => [група, икона, етикет, екрани [ключ от catalog() => етикет на таба]].
     */
    private const SECTIONS = [
        'today' => ['', 'calendar', 'Днес', ['today' => 'Днес']],
        'inquiries' => ['Клиенти', 'envelope', 'Запитвания', ['inquiries' => 'Запитвания', 'client-emails' => 'Имейли до клиенти', 'chats' => 'Чат разговори', 'site-checks' => 'Използване на тула']],
        'projects' => ['Клиенти', 'project-diagram', 'Проекти', ['projects' => 'Сегашни клиенти', 'future' => 'Бъдещи клиенти', 'outreach' => 'Потенциални клиенти']],
        'opportunities' => ['Продажби', 'file-contract', 'Възможности', ['opportunities' => 'Възможности']],
        'seo' => ['Продажби', 'magnifying-glass', 'SEO', ['seo' => 'SEO']],
        'stats' => ['Продажби', 'chart-line', 'Статистика', ['stats' => 'Статистика', 'dashboard' => 'Табло']],
        'reviews' => ['Продажби', 'reply', 'Отговори на отзиви', ['reviews' => 'Отговори на отзиви']],
        'posts' => ['Сайт', 'newspaper', 'Блог', ['posts' => 'Статии', 'post-calendar' => 'Календар', 'post-categories' => 'Категории']],
        'content' => ['Сайт', 'pen-to-square', 'Текстове по страниците', ['content' => 'Текстове по страниците']],
        'finance' => ['Управление', 'chart-line', 'Финанси', ['finance' => 'Финанси', 'clients' => 'Месечни клиенти', 'plans' => 'Планове и цени', 'first-ten' => 'Първите 10']],
        'settings' => ['Управление', 'cogs', 'Настройки', ['health' => 'Здраве на системата', 'users' => 'Потребители', 'company' => 'Фирмени данни', 'categories' => 'Категории на проекти', 'technologies' => 'Технологии', 'profile' => 'Моят профил']],
    ];

    private const ADMIN_ONLY = ['users', 'finance', 'first-ten', 'plans', 'company'];

    public static function normalize(?string $key): string
    {
        return isset(self::PROFILES[$key]) ? $key : self::DEFAULT;
    }

    public static function keys(): array
    {
        return array_keys(self::PROFILES);
    }

    public static function label(?string $key): string
    {
        return self::PROFILES[self::normalize($key)]['label'];
    }

    public static function description(?string $key): string
    {
        return self::PROFILES[self::normalize($key)]['description'];
    }

    /** Къде отива човекът след вход. */
    public static function landing(?string $key): string
    {
        return 'admin.today';
    }

    /**
     * Менюто: групи → раздели. Еднакво е за всички профили (профилът решава само „Днес“, „+ Ново“ и долното меню на телефона).
     * Всеки раздел води към първия екран, който човекът може да отвори, и носи табовете си в 'tabs'. Екраните от ADMIN_ONLY са само за роля admin.
     *
     * @return array<string, list<array>>
     */
    public static function menu(?string $key = null, bool $canManageUsers = false): array
    {
        $catalog = self::catalog();
        $menu = [];
        foreach (self::SECTIONS as [$group, $icon, $label, $screens]) {
            $tabs = [];
            foreach ($screens as $screen => $tabLabel) {
                if ($canManageUsers || ! in_array($screen, self::ADMIN_ONLY, true)) {
                    $tabs[] = ['label' => $tabLabel] + $catalog[$screen];
                }
            }
            if ($tabs) {
                $menu[$group][] = [
                    'route' => $tabs[0]['route'], 'icon' => $icon, 'label' => $label, 'tabs' => $tabs,
                    'match' => array_values(array_unique(array_merge(...array_column($tabs, 'match')))),
                    'badges' => array_values(array_unique(array_filter(array_merge(array_column($tabs, 'badge'), $label === 'Проекти' ? ['callbacks', 'linkedin_due'] : [])))),
                ];
            }
        }

        return $menu;
    }

    /** Долното меню на телефона: четири бързи връзки (петата е „Меню“). */
    public static function phoneNav(?string $key): array
    {
        $c = self::catalog();
        $search = ['route' => 'admin.search', 'match' => ['admin.search'], 'icon' => 'search', 'label' => 'Търсене', 'badge' => null];
        $calls = ['label' => 'Обаждания'] + $c['calls-next'];

        return match (self::normalize($key)) {
            'dev' => [$c['today'], $c['projects'], ['label' => 'Абонаменти'] + $c['clients'], $search],
            'sales' => [$c['today'], $c['inquiries'], $calls, $search],
            'brand' => [$c['today'], $c['posts'], ['label' => 'Имейли'] + $c['client-emails'], $search],
            default => [$c['today'], $c['inquiries'], $calls, $search],
        };
    }

    /** „+ Ново“ в заглавната лента: бързите действия на профила [маршрут, текст]. */
    public static function quickActions(?string $key): array
    {
        $project = ['admin.projects.create', 'Проект'];
        $post = ['admin.posts.create', 'Статия в блога'];
        $email = ['admin.client-emails.index', 'Имейл до клиент'];
        $linkedin = ['admin.linkedin.index', 'Контакт в LinkedIn'];
        $opportunity = ['admin.opportunities.index', 'Възможност'];
        $review = ['admin.reviews.index', 'Отговор на отзив'];

        return match (self::normalize($key)) {
            'dev' => [$project],
            'sales' => [$project, ['admin.outreach.search.index', 'Търсене на бизнеси'], $linkedin, $opportunity],
            'brand' => [$post, $email, $linkedin, $review],
            default => [$project, $post, $email, $linkedin, $review, $opportunity],
        };
    }

    /**
     * Блоковете на „Днес“ по секции [заглавие => ключове] (вижте Admin\TodayBlocks). Профилът all показва и трите
     * профила накратко, всеки от другите само своя.
     */
    public static function todaySections(?string $key): array
    {
        $sales = ['sales-queue', 'sales-opportunities', 'sales-deadlines', 'sales-consultations', 'sales-offers', 'sales-online-offers', 'sales-unread', 'sales-due', 'sales-calls', 'sales-no-site', 'sales-reports', 'sales-replies', 'sales-hot', 'sales-cadence', 'sales-followups', 'sales-nostep', 'sales-seo'];
        $dev = ['dev-projects', 'dev-clients', 'dev-reviews', 'dev-site-checks', 'dev-leads', 'dev-health'];
        $brand = ['brand-posts', 'brand-autopost', 'brand-linkedin', 'brand-reviews', 'brand-reports', 'brand-emails'];

        return match (self::normalize($key)) {
            'dev' => ['' => $dev],
            'sales' => ['' => $sales],
            'brand' => ['' => $brand],
            default => ['Продажби' => $sales, 'Клиенти и сайтове' => array_values(array_diff($dev, ['dev-leads'])), 'Бранд и съдържание' => $brand],
        };
    }
}
