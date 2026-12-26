<?php

namespace App\Support;

use App\Models\ContentBlock;

/**
 * Прегледът на собствениците по видео (26.12.2026): по-къси и по-естествени текстове на сайта. В редакциите от админа сменя само
 * цели низове и списъци, които още са точно старите по подразбиране; новата стойност се чете от config. Преди това копира записа в
 * `<ключ>:backup-2026-12-26` (никога не презаписва копие). Текст, който екипът е редактирал, не се пипа.
 */
class VideoReview2026
{
    public const BACKUP = 'backup-2026-12-26';

    /** Старите текстове по подразбиране: език => блок => поле (точка = вложено поле) => стойност. */
    public const OLD = [
        'bg' => [
            'home_hero' => [
                'title' => 'Изработваме сайтове, които помагат на бизнеса ви да печели клиенти.',
                'g_highlight' => 'Създаваме бързи уебсайтове, оптимизираме присъствието ви в Google и проследяваме откъде идват запитванията ви.',
            ],
            'home_trust' => [
                'g_projects_real_text' => 'Реални сайтове на наши клиенти, показани на компютър и на телефон.',
                'g_portfolio_title' => 'Реални проекти. Отворете ги и ги пробвайте.',
                'g_portfolio_lead' => 'Сайтове на фирми, за които работихме, и идеи как може да изглежда и да работи сайтът на бизнес като вашия.',
                'g_goal_text' => 'Искаме да подкрепим всеки малък, среден и голям бизнес в България и в чужбина и истински да помогнем на всеки, който има нужда от дигитално присъствие. Работим като агенция, която вниква в детайла, говори ясно и остава до вас.',
            ],
            'about' => [
                'g_intro_title' => 'Дигитална агенция за бизнеси',
                'g_intro' => [
                    'Създадохме Creatium Lab с мисията да подпомагаме компании в България и чужбина да изградят дигитално присъствие по съвременни стандарти, а не по остарели шаблони. Израснахме с технологиите и виждаме колко бързо се променя начинът, по който хората търсят и купуват. Затова свързваме бранда, модерния и бърз сайт, видимостта в Google и AI търсачките, рекламите и автоматизациите в един работещ механизъм.',
                    'Съчетаваме скоростта и глада за резултати на новото поколение с високи стандарти на работа. Получавате ясен план, редовни отчети и директна комуникация с нас на всеки етап от развитието на бизнеса ви.',
                ],
            ],
            'services_page' => [
                'g_title' => 'Спрете да купувате дигитални услуги. Време е да изградите дигитален актив.',
                'g_text' => 'Всеки бизнес заслужава дигиталните му инструменти да работят в негова полза. Затова обединяваме 7 ключови процеса в един общ механизъм, който движи бизнеса ви напред. Ето какво стои в основата на този механизъм.',
            ],
            'plans' => [
                'g_steps' => [
                    [
                        'title' => 'Първичен контакт и заявка',
                        'text' => 'Попълвате формата за контакт или се свързвате с нас директно по телефона. На този етап събираме първоначалната информация за вашия проект, настоящото онлайн присъствие и основните предизвикателства, пред които сте изправени.',
                    ],
                    [
                        'title' => 'Стратегически разговор и анализ',
                        'text' => 'В рамките на 24 часа провеждаме подробна консултация. Анализираме нишата, конкурентната среда, техническите изисквания и специфичните цели на бизнеса ви. Дефинираме точния обхват на нужните системи, от архитектурата на сайта до маркетинг каналите и софтуерните интеграции.',
                    ],
                    [
                        'title' => 'Концепция, демо и предложение',
                        'text' => 'Изготвяме индивидуално техническо и стратегическо предложение. Разработваме начално демо на концепцията, за да видите визуалната посока, структурата и функционалността на бъдещата платформа, съобразени с конкретните нужди и мащаб на вашия бизнес.',
                    ],
                    [
                        'title' => 'Разработка, софтуерни интеграции и одобрение',
                        'text' => 'След потвърждение на офертата преминаваме към същинското програмиране на чист код, изграждане на маркетинг фуниите, настройка на проследяващите системи и разработка на необходимите софтуерни модули. Стандартният срок за изпълнение е от 1 до 2 седмици, като през целия период поддържаме обратна връзка.',
                    ],
                    [
                        'title' => 'Финални тестове и официален старт',
                        'text' => 'Преминаваме през пълен одит на кода, сигурността, бързодействието на мобилни устройства и интеграциите с аналитичните платформи. Сайтът и рекламните системи тръгват официално онлайн едва след вашия финален преглед и окончателно потвърждение.',
                    ],
                ],
                'guarantee.note' => 'Посещенията се измерват с Google Analytics, който настройваме при старта, и ги виждате и вие.',
                'faq_title' => 'Въпроси за цената и плащането',
                'g_items.2.groups' => [
                    [
                        'title' => 'Маркетинг, технологии и скалиране',
                        'points' => [
                            [
                                'title' => 'Синхронизиран рекламен микс',
                                'text' => 'Meta намира новия трафик, Google хваща готовото намерение, а новите AI търсачки препоръчват вашия бранд.',
                            ],
                            [
                                'title' => 'Икономика на поръчката и скалиране',
                                'text' => 'Работим по цената за нов клиент (CAC), средната поръчка (AOV), повторните покупки и реалния марж след рекламата.',
                            ],
                            [
                                'title' => 'Автоматизирани имейл фунии и CRM',
                                'text' => 'Свързваме сайта с търговския ви екип и връщаме вече спечеления клиент за 2-ра и 3-та покупка без нов рекламен разход.',
                            ],
                            [
                                'title' => 'Персонален маркетинг стратег',
                                'text' => 'Следим числата и съпоставяме рекламните отчети с банковата сметка, за да растете без загуба.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'en' => [
            'home_hero' => [
                'title' => 'We build websites that help your business win customers.',
                'g_highlight' => 'We build fast websites, improve your presence on Google and track where your inquiries come from.',
            ],
            'home_trust' => [
                'g_projects_real_text' => 'Real websites of our clients, shown on a computer and on a phone.',
                'g_portfolio_title' => 'Real projects. Open them and try them.',
                'g_portfolio_lead' => 'Websites of companies we worked for, and ideas for how the website of a business like yours can look and work.',
                'g_goal_text' => 'We want to support every small, medium and large business in Bulgaria and abroad, and to truly help everyone who needs a digital presence. We work as an agency that digs into the detail, speaks plainly and stays by your side.',
            ],
            'about' => [
                'g_intro_title' => 'A digital agency for businesses',
                'g_intro' => [
                    'We founded Creatium Lab with the mission to help companies in Bulgaria and abroad build a digital presence to modern standards, not from outdated templates. We grew up with technology and we see how fast the way people search and buy is changing. That is why we connect the brand, a modern and fast website, visibility in Google and AI search, ads and automations into one working mechanism.',
                    'We combine the speed and hunger for results of the new generation with high standards of work. You get a clear plan, regular reports and direct communication with us at every stage of your business growth.',
                ],
            ],
            'services_page' => [
                'g_title' => 'Stop buying digital services. It is time to build a digital asset.',
                'g_text' => 'Every business deserves digital tools that work in its favour. That is why we bring 7 key processes together into one mechanism that drives your business forward. Here is what stands at the core of that mechanism.',
            ],
            'plans' => [
                'g_steps' => [
                    [
                        'title' => 'First contact and request',
                        'text' => 'You fill in the contact form or call us directly. At this stage we collect the first information about your project, your current online presence and the main challenges you face.',
                    ],
                    [
                        'title' => 'Strategy call and analysis',
                        'text' => 'Within 24 hours we hold a detailed consultation. We analyse your niche, the competition, the technical requirements and the specific goals of your business. We define the exact scope of the systems you need, from the structure of the site to the marketing channels and software integrations.',
                    ],
                    [
                        'title' => 'Concept, demo and proposal',
                        'text' => 'We prepare an individual technical and strategic proposal. We build an initial demo of the concept, so you can see the visual direction, the structure and the functionality of the future platform, shaped around the needs and scale of your business.',
                    ],
                    [
                        'title' => 'Development, software integrations and approval',
                        'text' => 'Once you confirm the offer, we move on to the actual clean code programming, building the marketing funnels, setting up the tracking systems and developing the software modules you need. The standard delivery time is 1 to 2 weeks, and we stay in touch throughout.',
                    ],
                    [
                        'title' => 'Final tests and official launch',
                        'text' => 'We run a full audit of the code, security, mobile performance and the integrations with the analytics platforms. The site and the ad systems go live only after your final review and confirmation.',
                    ],
                ],
                'guarantee.note' => 'Visits are measured with Google Analytics, which we set up at the start, and you see them too.',
                'faq_title' => 'Questions about price and payment',
                'g_items.2.groups' => [
                    [
                        'title' => 'Marketing, technology and scaling',
                        'points' => [
                            [
                                'title' => 'A synchronised ad mix',
                                'text' => 'Meta finds the new traffic, Google catches ready intent, and the new AI search tools recommend your brand.',
                            ],
                            [
                                'title' => 'Order economics and scaling',
                                'text' => 'We work on the cost of a new customer (CAC), the average order (AOV), repeat purchases and the real margin after advertising.',
                            ],
                            [
                                'title' => 'Automated email funnels and CRM',
                                'text' => 'We connect the site to your sales team and bring the customer you already won back for a 2nd and 3rd purchase, with no new ad spend.',
                            ],
                            [
                                'title' => 'A personal marketing strategist',
                                'text' => 'We follow the numbers and compare the ad reports with your bank account, so you grow without losing money.',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    /** @return list<string> сменените записи като „блок/език“ */
    public static function apply(): array
    {
        $changed = [];

        foreach (self::OLD as $locale => $blocks) {
            foreach ($blocks as $key => $fields) {
                $block = ContentBlock::where(['key' => $key, 'locale' => $locale])->first();
                if (! $block) {
                    continue;
                }
                $value = (array) $block->value;
                $new = $value;
                $config = (array) config(($locale === 'en' ? 'creatium_en' : 'creatium') . '.' . $key);
                foreach ($fields as $field => $old) {
                    $fresh = data_get($config, $field);
                    if ($fresh !== null && data_get($value, $field) === $old) {
                        data_set($new, $field, $fresh);
                    }
                }
                if ($new === $value) {
                    continue;
                }
                ContentBlock::firstOrCreate(['key' => $key . ':' . self::BACKUP, 'locale' => $locale], ['value' => $block->value]);
                $block->update(['value' => $new]);
                $changed[] = "$key/$locale";
            }
        }

        if ($changed) {
            app(Content::class)->flush();
        }

        return $changed;
    }
}
