<?php

namespace App\Support;

use App\Models\ContentBlock;

/** Финалните текстове на собствениците (02.01.2027, BG и EN): сменя в редакциите от админа само полета, които са точно старият текст по подразбиране. */
class FinalCopy2027
{
    public const BACKUP = 'backup-2027-01-02';

    public const OLD = [
        'bg' => [
            'home_hero' => [
                'title' => 'Изработваме дигитални услуги, които помагат на бизнеса ви да печели клиенти.',
                'g_highlight' => '',
                'accent' => [
                    'клиенти',
                ],
            ],
            'home_trust' => [
                'g_parts' => [
                    [
                        'title' => 'Бранд идентичност и позициониране',
                        'text' => 'Изграждаме облик и тон на комуникация, които правят бранда ви разпознаваем и предпочитан от клиенти и бизнес партньори.',
                        'service' => '',
                    ],
                    [
                        'title' => 'Дигитални платформи & Сайтове',
                        'text' => 'Бързо, прегледно и удобно онлайн присъствие, което води посетителя стъпка по стъпка до бутона за контакт или покупка.',
                        'service' => 'website',
                    ],
                    [
                        'title' => 'Онлайн репутация & Локация',
                        'text' => 'Оптимизираме профила ви в Google Maps и търсачката, за да ви открива лесно всеки нов клиент и да вижда добрите ви отзиви.',
                        'service' => 'google',
                    ],
                    [
                        'title' => 'Кампании за запитвания & Продажби',
                        'text' => 'Показваме офертата ви само на хората, които търсят вашите решения в Google и AI, с пълна проследимост на запитванията.',
                        'service' => 'seo',
                    ],
                    [
                        'title' => 'Задържане & Връзка с клиентите',
                        'text' => 'Изпращаме автоматизирани и полезни имейли, които поддържат интереса на аудиторията и стимулират повторни поръчки и запитвания.',
                        'service' => 'email',
                    ],
                    [
                        'title' => 'Дигитална поддръжка & Защита',
                        'text' => 'Поемаме хостинга, сигурността и актуалността на сайта, за да работи безупречно, докато вие развивате бизнеса си.',
                        'service' => 'support',
                    ],
                ],
                'g_portfolio_lead' => 'Сайтове на фирми, за които работихме, и идеи как може да изглежда и да работи сайтът на бизнес като вашия.',
            ],
            'about' => [
                'g_intro' => [
                    'Creatium Lab е дигитална агенция за фирми в България и в чужбина.',
                    'Ясен план преди старта. Отчет всеки месец. Всичко изработено остава ваше.',
                ],
            ],
            'services_page' => [
                'g_title' => 'AI агенти, реклама, софтуер и сайтове, които работят заедно',
                'g_text' => 'Всичко, което ви носи клиенти, на едно място и от един екип. Изберете с какво да започнем, а останалото добавяме, когато ви потрябва.',
            ],
        ],
        'en' => [
            'home_hero' => [
                'title' => 'We create digital services that help your business win customers.',
                'g_highlight' => '',
                'accent' => [
                    'customers',
                ],
            ],
            'home_trust' => [
                'g_parts' => [
                    [
                        'title' => 'Brand identity and positioning',
                        'text' => 'We build a look and a tone of voice that make your brand recognisable and preferred by customers and business partners.',
                        'service' => '',
                    ],
                    [
                        'title' => 'Digital platforms and websites',
                        'text' => 'A fast, clear and easy online presence that leads the visitor step by step to the contact or buy button.',
                        'service' => 'website',
                    ],
                    [
                        'title' => 'Online reputation and location',
                        'text' => 'We optimise your Google Maps and search profile, so every new customer finds you easily and sees your good reviews.',
                        'service' => 'google',
                    ],
                    [
                        'title' => 'Campaigns for enquiries and sales',
                        'text' => 'We show your offer only to people who search for your solutions in Google and AI search, with full tracking of every enquiry.',
                        'service' => 'seo',
                    ],
                    [
                        'title' => 'Retention and customer contact',
                        'text' => 'We send automated, useful emails that keep your audience interested and encourage repeat orders and new enquiries.',
                        'service' => 'email',
                    ],
                    [
                        'title' => 'Digital support and protection',
                        'text' => 'We take over the hosting, security and updates of the site, so it works flawlessly every day while you grow your business.',
                        'service' => 'support',
                    ],
                ],
                'g_portfolio_lead' => 'Websites of companies we worked for, and ideas for how the website of a business like yours can look and work.',
            ],
            'about' => [
                'g_intro' => [
                    'Creatium Lab is a digital agency for companies in Bulgaria and abroad.',
                    'A clear plan before the start. A report every month. Everything we make stays yours.',
                ],
            ],
            'services_page' => [
                'g_title' => 'AI agents, ads, software and websites that work together',
                'g_text' => 'Everything that brings you customers, in one place and from one team. Choose where to start and we add the rest when you need it.',
            ],
        ],
    ];

    /** Заглавия и описания за Google, видени на живия сайт (02.01.2027). Махат се само тези точни текстове, после важат новите от страниците. */
    public const OLD_SEO = [
        'bg' => [
            'home' => ['Изработка на сайтове и маркетинг | Creatium Lab', 'Създаваме бързи уебсайтове, оптимизираме присъствието ви в Google и проследяваме откъде идват запитванията ви.'],
            'about' => ['За Нас | Дигитална Агенция за Растеж | Creatium Lab', 'Запознайте се с Creatium Lab: Вашият надежден партньор в изработката на модерни сайтове и дигиталния маркетинг за малки и средни бизнеси. Прочетете повече!'],
            'contact' => ['Контакти | Връзка с Нас и Запитване | Creatium Lab'],
        ],
        'en' => [
            'home' => ['Web Design & Digital Marketing Agency | Creatium Lab', 'We build fast, modern websites and run digital marketing – SEO, paid ads and social media – for businesses in Bulgaria. Get a consultation.'],
            'about' => ['About Us | Web Development & Digital Partner | Creatium Lab', 'Discover Creatium Lab: Your trusted web development & digital marketing partner tailored for SMBs. Learn how we engineer scalable digital growth for businesses.'],
            'contact' => ['Contact Us | Get in Touch for a Quote | Creatium Lab'],
        ],
    ];

    public static function apply(): void
    {
        foreach (self::OLD_SEO as $locale => $pages) {
            foreach ($pages as $page => $olds) {
                $block = ContentBlock::where('key', "seo:$page")->where('locale', $locale)->first();
                $value = (array) $block?->value;
                $new = array_filter($value, fn ($text) => ! in_array($text, $olds, true));
                if ($new !== $value) {
                    ContentBlock::firstOrCreate(['key' => "seo:$page:" . self::BACKUP, 'locale' => $locale], ['value' => $value]);
                    $block->update(['value' => $new]);
                }
            }
        }

        foreach (self::OLD as $locale => $blocks) {
            foreach ($blocks as $key => $fields) {
                $block = ContentBlock::where('key', $key)->where('locale', $locale)->first();
                if (! $block) {
                    continue;
                }
                $value = (array) $block->value;
                $new = $value;
                // Ново заглавие от собствениците: редът под него и думите в цвят остават към него.
                if ($key === 'home_hero' && ($value['title'] ?? null) !== $fields['title']) {
                    continue;
                }
                foreach ($fields as $field => $old) {
                    if (array_key_exists($field, $value) && $value[$field] == $old) {
                        $new[$field] = config(($locale === 'en' ? 'creatium_en' : 'creatium') . ".$key.$field");
                    }
                }
                if ($new === $value) {
                    continue;
                }
                ContentBlock::firstOrCreate(['key' => $key . ':' . self::BACKUP, 'locale' => $locale], ['value' => $value]);
                $block->update(['value' => $new]);
            }
        }
        app(Content::class)->flush();
    }
}
