<?php

/*
 * Библиотека от варианти за писмата до потенциални клиенти (App\Support\Outreach\LetterVariants). Без API и без разходи: писмото се сглобява от тези
 * части. Изборът е определен от номера на бизнеса (един бизнес получава винаги едно и също, различните бизнеси получават различни комбинации).
 *
 * Правилата на собствениците важат за всеки ред (LetterValidator и тестът LetterVariantsTest ги проверяват за всяка комбинация):
 * без тирета и двоеточия, без цифри, без цени, без обещания за позиции и резултати, без думата „консултация“, без връзки и думи за отписване.
 * Една находка е [заглавие, въздействие]: заглавието е ЕДНО изречение (пощата го прави получер), въздействието е останалото.
 * Заместители {business} {site} {city} {in_city} {sender}; {sender} се маха, ако няма име. Заместител, който не е известен, остава непопълнен
 * само в теста за грешка. Дължина на една комбинация 60 до 180 думи, тема до 60 знака.
 */
return [
    'bg' => [
        // Теми. Първата, която се побира в 60 знака, започвайки от избраната.
        'subjects' => [
            'Проверка на сайта на {business}',
            'Какво установихме за сайта на {business}',
            'Няколко неща на сайта на {business}',
            '{business} и сайтът ви в Google',
            'Бележки за сайта на {business}',
            'Какво вижда клиентът на сайта ви',
            'Резултат от проверката на {site}',
            'Сайтът на {business} през очите на клиента',
        ],
        'subjects_clean' => [
            'Сайтът на {business} е в добра форма',
            'Какво следва след добрия сайт на {business}',
            'Видимост на {business} в Google',
            'Проверка на {site}',
        ],
        'subject_fallback' => 'Резултати от проверка на сайта ви',

        // Първото изречение след поздрава. Тези с {in_city} се ползват само когато градът е известен.
        'openings' => [
            'Проверихме как изглежда {site} за човек, който за пръв път чува за {business} и иска бързо да разбере дали да ви се обади.',
            'Проверяваме сайтове на местни бизнеси {in_city} и сред тях беше и този на {business} ({site}). Гледахме го като клиент, който търси услугите ви от телефона си.',
            'Сайтът на {business} ({site}) често е първото, което нов клиент вижда, преди да реши дали да се свърже с вас. Затова проверихме какво го посреща там.',
            'Проверихме {site} с два въпроса. Ще ви намери ли човек, който търси услугите ви в Google, и ще успее ли лесно да се свърже с вас?',
            'Проверяваме сайтове на бизнеси {in_city}, защото често виждаме дреболии, които пречат на клиентите, а никой не е казал на собственика. Минахме и през {business} ({site}).',
            'Направихме техническа проверка на сайта на {business} ({site}). Тя показва какво вижда клиентът, когато ви намери, и какво може да му попречи да се обади.',
            'Когато човек намери {business} в Google и отвори {site}, всяка пречка може да го върне към следващия резултат. Затова проверихме точно това.',
            'Пишем ви след проверка на сайтове на бизнеси {in_city}. Сред тях беше {business} ({site}) и има неща, които си струва да знаете.',
        ],

        // Как се оправя: една практична стъпка към показаната в писмото находка (LetterVariants::fix).
        'fixes' => [
            'down' => 'Започнете от хостинга и домейна. Най-често причината е изтекъл срок или претоварен сървър и доставчикът ви ще го види веднага.',
            'https' => 'Нужен е SSL сертификат. При повечето хостинг компании той е безплатен и се включва от контролния панел.',
            'http_redirect' => 'Добавя се постоянно пренасочване от старата към защитената версия. Това е една настройка в хостинга.',
            'speed' => 'Започнете с най-големите снимки на началната страница. Често те са причината, а намаляването им не променя вида на сайта.',
            'title' => 'Напишете кратко заглавие с услугата, града и името на фирмата. В повечето системи полето се казва SEO заглавие.',
            'title_weak' => 'Сложете услугата и града в началото, а името на фирмата след тях. Така важното не се отрязва.',
            'description' => 'Напишете едно или две изречения какво предлагате, къде сте и защо да изберат вас. Полето се казва мета описание.',
            'description_weak' => 'Съберете в едно или две изречения какво предлагате и къде, така че да се чете докрай и на телефон.',
            'h1' => 'Всяка страница има нужда от едно основно заглавие, което казва какво предлагате и къде.',
            'viewport' => 'Понякога е достатъчна една настройка в шаблона. Ако сайтът е по-стар, шаблонът се сменя, а текстовете и снимките остават.',
            'indexing' => 'Проверете дали в сайта не е останала настройката „noindex“. Обикновено се слага, докато сайтът се прави, и после се забравя.',
            'ai' => 'Правилата са във файла robots.txt. Там се разрешава достъпът на AI асистентите, ако искате да ви препоръчват.',
            'sitemap' => 'Повечето системи я създават сами с безплатно SEO разширение. После се добавя в Google Search Console.',
            'schema' => 'Добавя се кратък код с адреса, телефона и работното време. Клиентите не го виждат, но Google го чете.',
            'og' => 'За основните страници се задават снимка и кратко описание за споделяне. Полетата обикновено са в SEO настройките.',
            'tel' => 'Номерът се прави на връзка за обаждане. Това е дребна промяна в кода и отнема минути.',
            'alt' => 'Към всяка важна снимка се добавя кратко описание какво показва. Полето се казва алтернативен текст.',
            'broken_pages' => 'Поправете адреса на връзката или пренасочете старата страница към най-близката, която работи.',
            'broken_resources' => 'Качете липсващите файлове отново или махнете връзките към тях.',
            'mixed_content' => 'Адресите на снимките и файловете в страницата се сменят със защитената им версия.',
            'images_heavy' => 'Намалете размера им и ги запазете във формат WebP. Изглеждат почти същите, а тежат много по-малко.',
            'thin_pages' => 'Допишете какво включва услугата, за кого е, как протича и какво ви питат най-често клиентите.',
            'local' => 'Сложете адреса, работното време и карта в долната част на всяка страница.',
            'contact' => 'Сложете телефона и имейла най-горе на сайта и на отделна страница за контакти.',
            'privacy' => 'Добавете страница, която казва какви данни събирате, защо и колко време ги пазите.',
        ],

        // Една находка има 2 до 3 формулировки. Ключът е видът проверка (виж LetterVariants::KEY_ALIASES за останалите).
        'findings' => [
            'down' => [
                ['Сайтът не се отваря.', 'Когато го проверихме, страницата не отговори, а всеки, който ви търси в този момент, вижда грешка вместо вашата страница.'],
                ['При опит да отворим сайта получихме грешка.', 'Клиентът, който ви търси точно тогава, не вижда нищо от това, което предлагате, и отива при следващия.'],
                ['Страницата на сайта не се зареди при проверката.', 'Ако това се случва често, хората решават, че бизнесът е затворен, и избират друг.'],
            ],
            'https' => [
                ['Браузърът отбелязва сайта като незащитен.', 'Част от посетителите си тръгват още при това предупреждение, преди да са видели каквото и да е.'],
                ['Пред адреса на сайта стои предупреждение, че връзката не е защитена.', 'Така клиентът се колебае дали да остави телефон или имейл, а мнозина просто затварят страницата.'],
                ['Сайтът няма защитена връзка и браузърът го отбелязва като незащитен.', 'Това подкопава доверието още преди клиентът да е прочел какво предлагате.'],
            ],
            'http_redirect' => [
                ['Старите връзки към сайта водят към незащитена версия.', 'Който дойде по такава връзка, например от визитка или стара публикация, вижда предупреждение в браузъра.'],
                ['Адресът без защитената част не пренасочва към правилната версия.', 'Част от хората стигат до сайта по стар адрес и първото, което виждат, е предупреждение.'],
                ['Има два входа към сайта и само единият от тях е защитен.', 'Нужно е едно пренасочване на сървъра, за да попадат всички посетители на сигурната версия.'],
            ],
            'speed' => [
                ['Сайтът се зарежда бавно.', 'Голяма част от посетителите не изчакват и се връщат към другите резултати в Google, преди да са видели нещо.'],
                ['При отваряне страницата се бави, особено от телефон.', 'Хората търсят бързо и ако нищо не се показва, преминават към следващия бизнес.'],
                ['Първият отговор на сайта идва със закъснение.', 'Всяка излишна секунда чакане означава по-малко обаждания и по-малко запитвания от хората, които ви търсят.'],
            ],
            'title' => [
                ['Сайтът няма заглавие за Google.', 'Така търсачката решава сама какво да покаже за вас, а това рядко е най-доброто представяне.'],
                ['Липсва заглавието, което Google показва в резултатите.', 'Синият ред над описанието е първото, което клиентът чете, и при вас той е празен.'],
                ['В резултатите на Google сайтът няма свое заглавие.', 'Клиентът не разбира с един поглед какво предлагате и къде, и по-често избира друг.'],
            ],
            'title_weak' => [
                ['Заглавието в Google не е добре подредено.', 'Част от него се отрязва или не казва ясно какво предлагате и къде.'],
                ['Заглавието на сайта в резултатите е твърде късо или твърде дълго.', 'Затова или не казва достатъчно, или се отрязва точно там, където е важно.'],
                ['Първият ред от вас в Google може да е много по-ясен.', 'Добре е да казва какво правите, къде и кои сте, а сега не го прави напълно.'],
            ],
            'description' => [
                ['Липсва описание в резултатите на Google.', 'Търсачката показва случаен откъс от страницата, който не дава на клиента причина да избере вас.'],
                ['Под името ви в Google няма описание.', 'Тези два реда са мястото, където убеждавате клиента да кликне, а сега са оставени на случайността.'],
                ['Сайтът няма кратко описание за търсачките.', 'Затова Google сглобява текста сам и често избира откъс, който не говори за вашите предимства.'],
            ],
            'description_weak' => [
                ['Описанието в Google не е добре написано.', 'Текстът под името ви е отрязан или твърде кратък, за да убеди клиента да кликне.'],
                ['Текстът под вашето име в резултатите е с неподходяща дължина.', 'Или се отрязва по средата на изречението, или казва твърде малко.'],
                ['Описанието на сайта в Google може да работи много по-добре.', 'Сега не казва ясно какво получава клиентът и какво да направи.'],
            ],
            'h1' => [
                ['Страницата няма ясно основно заглавие.', 'Това затруднява Google да разбере за какво е тя и по кои търсения да я показва.'],
                ['Структурата на заглавията на страницата е объркана.', 'Търсачката и посетителят трудно разбират кое е най-важното, което казвате на страницата.'],
                ['Липсва едно ясно главно заглавие или има няколко, които си пречат.', 'Затова страницата не е достатъчно ясна нито за Google, нито за хората.'],
            ],
            'viewport' => [
                ['Сайтът не е пригоден за телефон.', 'Повечето клиенти ви търсят от телефона, а там текстът се показва смален и се чете трудно.'],
                ['На телефон сайтът се показва като умалена настолна версия.', 'Клиентът трябва да увеличава с пръсти и често се отказва.'],
                ['Липсва настройката за мобилни екрани.', 'Затова сайтът не се приспособява към телефона, а точно оттам идват много от обажданията.'],
            ],
            'indexing' => [
                ['Сайтът е скрит от резултатите в Google.', 'Дори хората, които търсят бизнеса ви по име, не го намират, а обикновено това е забравена настройка.'],
                ['Сайтът казва на Google да не го показва.', 'Често това остава така по погрешка след изработката и клиентите просто не ви виждат.'],
                ['Търсачките са помолени да подминават сайта.', 'Това е забравена настройка, която лесно се сваля, но докато е включена, никой не ви намира.'],
            ],
            'ai' => [
                ['ChatGPT и другите AI асистенти нямат достъп до сайта.', 'Когато клиент ги помоли за препоръка, те не могат да предложат вас.'],
                ['AI асистентите са спрени от настройките на сайта.', 'Много хора вече питат ChatGPT за препоръки, а вашият сайт е недостъпен за него.'],
                ['Файлът за търсачките забранява на AI асистентите да четат сайта.', 'Така те не знаят какво предлагате и препоръчват други бизнеси.'],
            ],
            'sitemap' => [
                ['Липсва карта на сайта.', 'Google открива страниците ви по-бавно и може да пропусне част от тях, особено новите.'],
                ['Сайтът няма карта за търсачките.', 'Това е списък на страниците ви, който помага да бъдат намирани по-бързо и по-пълно.'],
                ['Търсачките нямат готов списък със страниците на сайта.', 'Затова нови услуги и промени се появяват в резултатите по-късно, отколкото биха могли.'],
            ],
            'schema' => [
                ['Google няма структурирани данни за бизнеса.', 'Адресът, работното време и услугите ви не се разпознават автоматично, а това намалява видимостта в местните резултати.'],
                ['Сайтът не казва на машините кои сте и къде се намирате.', 'Липсват данни за бизнеса, които Google и AI асистентите четат, за да ви показват в местните резултати.'],
                ['Липсва скритият код, който описва бизнеса за Google.', 'С него адресът, часовете и услугите ви излизат подредено в резултатите и в Google Maps.'],
            ],
            'og' => [
                ['Сайтът не се показва добре при споделяне.', 'Когато някой изпрати връзката във Facebook или Viber, тя излиза без снимка и описание.'],
                ['Връзката към сайта изглежда празна, когато се изпрати в чат.', 'Няма снимка и подбрано заглавие, а хората по-рядко отварят такива връзки.'],
                ['Не е настроено как изглежда сайтът при споделяне.', 'Препоръка от клиент във Facebook или Viber излиза без снимка и без думи за вас.'],
            ],
            'tel' => [
                ['Телефонът на сайта не се набира с едно докосване.', 'Посетителите от телефон трябва да преписват номера, а мнозина не го правят.'],
                ['Номерът на сайта е обикновен текст, а не връзка за обаждане.', 'Клиентът от телефон иска да докосне и да се обади, а не да запомня номера.'],
                ['От телефон не можете да се обадите с един допир на номера в сайта.', 'Всяка излишна стъпка е причина част от хората да се откажат.'],
            ],
            'alt' => [
                ['Снимките на сайта нямат описания.', 'Google не разбира какво показват, затова те не помагат в търсенето и не водят клиенти към вас.'],
                ['Част от снимките са без текстово описание.', 'Незрящите посетители и търсачките не знаят какво има на тях и вие губите допълнителна видимост.'],
                ['Липсват описанията на снимките.', 'Те са безплатна възможност снимките ви да водят клиенти от търсенето по картинки в Google.'],
            ],
            'broken_pages' => [
                ['В сайта има връзки, които водят към несъществуващи страници.', 'Клиентът стига до празна страница и често си тръгва, а Google намалява доверието в сайта.'],
                ['Някои вътрешни връзки са счупени.', 'Посетител, който кликне на услуга или контакт и види грешка, рядко опитва втори път.'],
                ['Намерихме страници, които не се отварят.', 'Всяка такава връзка е изпуснат клиент и минус за доверието на търсачката към целия сайт.'],
            ],
            'broken_resources' => [
                ['Част от снимките или стиловете на страниците не се зареждат.', 'Сайтът изглежда недовършен или счупен, а това не вдъхва доверие.'],
                ['Някои файлове на сайта липсват.', 'Затова на места липсват снимки или страницата изглежда накриво, а клиентът си прави извод за целия бизнес.'],
                ['При отваряне не всичко се зарежда както трябва.', 'Липсващите снимки и стилове оставят впечатление за занемарен бизнес и намаляват желанието да ви се обадят.'],
            ],
            'mixed_content' => [
                ['Защитената страница зарежда части по незащитена връзка.', 'Браузърът може да ги блокира или да покаже предупреждение пред клиента, а това плаши хората.'],
                ['Сайтът смесва защитени и незащитени елементи.', 'Затова катинарчето в браузъра изчезва, а с него и част от доверието на посетителя.'],
                ['Има снимки или скриптове, които идват по стара незащитена връзка.', 'Те развалят защитата на цялата страница и предизвикват предупреждения.'],
            ],
            'images_heavy' => [
                ['Някои снимки на сайта са прекалено тежки.', 'Те забавят страницата, особено на телефон с мобилен интернет, и хората си тръгват, преди да са я видели.'],
                ['Снимките на сайта не са смалени за интернет.', 'Затова страниците се зареждат бавно, а търпението на посетителя е кратко.'],
                ['Големите снимки натоварват сайта.', 'На телефон със слаб сигнал страницата се отваря мъчително и част от клиентите се отказват.'],
            ],
            'thin_pages' => [
                ['Някои страници имат много малко текст.', 'Google има малко причини да ги покаже, а клиентът има малко причини да ви повярва.'],
                ['Част от страниците са почти празни.', 'Кратките страници трудно отговарят на въпросите на клиентите и рядко излизат в търсенето.'],
                ['На няколко страници текстът е твърде оскъден.', 'Там, където клиентът търси отговор за услугата или за цената, той не го намира и си тръгва.'],
            ],
            'local' => [
                ['На сайта не личи ясно къде се намирате и кога работите.', 'Хората, които търсят наблизо, искат адрес, работно време и карта на едно място.'],
                ['Липсват адресът или работното време на видно място.', 'Местният клиент не иска да търси къде сте, а решава в рамките на секунди.'],
                ['Данните за местоположение и работно време са трудни за намиране.', 'А точно те определят дали човекът ще дойде при вас, или при съседа ви.'],
            ],
            'contact' => [
                ['Липсват ясни данни за връзка.', 'Клиентът, който е готов да се свърже, не намира веднага телефон или имейл и се отказва.'],
                ['Контактите на сайта са трудни за откриване.', 'Всяка секунда търсене на телефона е шанс клиентът да избере друг, който се свързва по-лесно.'],
                ['На сайта няма видим начин за връзка с вас.', 'Така запитванията се губят там, където иначе биха се случили.'],
            ],
            'privacy' => [
                ['Няма страница за поверителност.', 'Обикновено се очаква да я има, а липсата ѝ показва на клиента, че сайтът не е довършен.'],
                ['Липсва политика за поверителност.', 'Формулярите и бисквитките на сайта изглеждат несигурно без нея и посетителите го усещат още от началото.'],
                ['Страницата за поверителност липсва.', 'От сайтове, които събират контакти, се очаква да я имат, и липсата ѝ буди недоверие.'],
            ],
        ],

        // Подсказки по бранш: ключът е слугът на демо сайта (creatium.demos). Всяка е едно изречение.
        'hooks' => [
            'restorant' => [
                'При ресторантите гостът най-често търси менюто, адреса и телефона от телефона си, затова тези неща трябва да са на един поглед.',
                'Хората избират къде да вечерят за секунди, затова всяка пречка пред менюто или резервацията е изгубена маса.',
            ],
            'kashta-za-gosti' => [
                'За къщите за гости първото впечатление са снимките и ясният начин за резервация, а гостът често решава още от телефона си.',
                'Гостът сравнява няколко места наведнъж, затова при вас е важно да се виждат стаите и контактът, без да се ровят.',
            ],
            'salon' => [
                'При салоните клиентът иска бързо да види услугите, да се свърже и да запази час, а най-често го прави от телефона.',
                'За един салон снимките на работата и лесното записване на час са най-силното, което сайтът може да каже.',
            ],
            'fitnes' => [
                'При фитнес залите хората сравняват няколко места, затова графикът, адресът и ясният начин за връзка са решаващи.',
                'Човек, който търси зала близо до себе си, решава бързо, затова сайтът трябва веднага да показва къде сте и как да се запише.',
            ],
            'dentalen-centar' => [
                'При зъболекарите пациентът търси най-вече доверие и бърз начин да запази час, затова сайтът трябва да е ясен и защитен.',
                'Хората често търсят зъболекар спешно и от телефона си, затова номерът и адресът трябва да са на един допир разстояние.',
            ],
            'advokatska-kantora' => [
                'За адвокатската кантора сайтът е първата среща с клиента, затова доверието и ясните контакти са особено важни.',
                'Който търси адвокат, го прави по неприятен повод и иска ясно да види с какво се занимавате и как да се свърже с вас.',
            ],
            'avtoservis' => [
                'При автосервизите клиентът често търси спешно и от телефона, затова номерът и адресът трябва да са веднага видими.',
                'Човек със счупена кола няма време да рови в сайта, затова услугите и телефонът трябва да личат от първия екран.',
            ],
            'pokrivi' => [
                'При ремонтите на покриви клиентът търси доверие и бърза връзка, а снимките на свършена работа и ясният телефон решават много.',
                'Когато протече покривът, хората търсят в Google и звънят на първия сайт, който ги убеди, така че бързата връзка е ключова.',
            ],
            'nedvizhimi-imoti' => [
                'При имотите купувачът сравнява много обяви, затова сайтът трябва да се зарежда бързо и да показва ясно как да се свърже с вас.',
                'За агенцията по имоти снимките, бързото зареждане и видимият телефон са най-прекият път до оглед.',
            ],
            'onlain-magazin' => [
                'При онлайн магазините всяка секунда забавяне и всяка празна страница на продукт е изгубена поръчка.',
                'За онлайн магазина доверието при плащане и скоростта са това, което решава дали клиентът ще завърши поръчката.',
            ],
        ],

        // Затварящо изречение, което води към това, което следва в рамката на писмото.
        'closings_report' => [
            'Резултатът от проверката е подготвен на лична страница само за {business}, а връзката е малко по-долу. Там ще видите какво е наред и кои са най-важните неща за оправяне.',
            'Записахме всичко на лична страница, която виждате само вие. Връзката е по-долу, а отварянето ѝ не изисква регистрация и не отнема повече от минута.',
            'За да не гадаете, подготвихме пълния резултат на отделна страница с името на вашия бизнес. Прегледайте я спокойно чрез връзката по-долу.',
            'Цялата проверка е на лична страница по-долу, с обща оценка и кратко обяснение на всяка точка. Отнема няколко минути да я прочетете.',
            'Ако искате да видите всичко подредено по важност, отворете личната страница за вашия сайт чрез връзката по-долу. Не е нужна регистрация.',
        ],
        'closings_check' => [
            'Не е нужно да ни вярвате на думата, защото можете да го видите сами. Безплатната проверка на сайта ни е по-долу и отнема около минута.',
            'Колко сериозно е всяко от тези неща, най-добре се вижда в пълния доклад. Получавате го безплатно на имейла си чрез връзката по-долу.',
            'Ако искате да знаете повече, пуснете безплатната проверка на целия сайт. Връзката е по-долу, а докладът идва на имейла ви.',
            'Подробният технически доклад за сайта ви е безплатен и се изготвя за около минута. Можете да го поискате оттук по-долу, без регистрация.',
            'За да видите всичко подредено, използвайте безплатната ни проверка на сайта. Връзката е по-долу, а резултатът пристига на имейла ви.',
        ],

        // Кратко допълнение, което се слага само когато писмото иначе е под минимума (например при много къс списък находки и дълго име на бизнеса).
        'fillers' => [
            'Нищо от това не изисква нов сайт, а повечето неща се оправят бързо и без да спира работата на сегашния.',
            'Добрата новина е, че това са технически поправки и те не променят вида на сайта, който познавате.',
            'Повечето от тези неща се оправят по-лесно, отколкото изглежда, и не изискват нов сайт.',
        ],

        // Писмо, когато сайтът е в добро състояние: няма находки.
        'clean_openings' => [
            'Проверихме сайта на {business} ({site}) по технически показатели, които влияят на това дали клиентите ви намират. Той е в добро състояние, а това не е често срещано.',
            'Прегледахме {site} така, както го вижда нов клиент, и не намерихме технически проблеми, които да ви струват запитвания. Добра основа е.',
            'Сайтът на {business} ({site}) мина проверките ни без забележки. Това означава, че основата е наред и въпросът вече е друг.',
        ],
        'clean_bridges' => [
            'Следващият въпрос е дали клиентите стигат до сайта. Проста проверка е да {search} и да видите къде се появявате, защото първите резултати и картата получават по-голямата част от обажданията.',
            'Остава да разберем колко хора ви намират. Потърсете в Google {search_phrase} и вижте на кое място сте, а вие най-добре знаете дали това ви устройва.',
            'Добрият сайт е важен, но трябва някой да стигне до него. Пробвайте да {search} и обърнете внимание на първите резултати и на картата.',
        ],
        'search_with_city' => 'потърсите в Google „{query} {city}“',
        'search_without_city' => 'потърсите в Google услугата, която предлагате, заедно с града си',
        'search_phrase_with_city' => '„{query} {city}“',
        'search_phrase_without_city' => 'услугата, която предлагате, заедно с града си',

        // Напомняне след няколко дни. Реплики с {finding} се махат, когато няма находка. Без глаголи от първо лице в единствено число.
        'followups' => [
            [
                'Само кратко напомняне за писмото от {date} относно сайта на {business}.',
                'Най-важното от проверката беше „{finding}“. Обикновено се оправя за няколко дни, без нов сайт.',
                'Ако темата е актуална, изберете удобен час с бутона по-долу или просто отговорете на това писмо. Ако не е, няма да получавате повече напомняния.',
            ],
            [
                'Връщаме се към писмото от {date}, защото не искаме да остане неприметено.',
                '„{finding}“ е нещо, което клиентите ви усещат веднага, а поправката не е сложна.',
                'Отговорете с една дума или изберете час по-долу. Ако не е за вас, пренебрегнете писмото и повече няма да ви безпокоим.',
            ],
            [
                'Предишното ни писмо от {date} може да е затънало във входящата поща.',
                'Накратко, разгледахме сайта на {business} и намерихме неща, които си заслужава да се оправят.',
                'Ако искате да ги видите, отговорете на това писмо или изберете удобен час по-долу. Ако не, това е последното ни писмо по темата.',
            ],
            [
                'Надяваме се да не пречим с второто си писмо за сайта на {business}.',
                'Пишем отново, защото „{finding}“ е достатъчно съществено, за да не го оставим без последна дума.',
                'Ако искате повече подробности, просто отговорете. Ако не, няма да пишем повече.',
            ],
            [
                'Бърза бележка след писмото ни от {date}.',
                'Проверката на сайта на {business} показа „{finding}“ като първото нещо за оправяне.',
                'Една дума в отговор е достатъчна, за да ви покажем как. Ако предпочитате да не получавате повече писма, просто пренебрегнете това.',
            ],
        ],
    ],

    'en' => [
        'subjects' => [
            'A check of the {business} website',
            'What we found on the {business} website',
            'A few notes on the {business} website',
            '{business} and your website on Google',
            'Quick notes on the {business} website',
            'What a customer sees on your website',
            'Website check results for {site}',
            'The {business} website through a customer\'s eyes',
        ],
        'subjects_clean' => [
            'The {business} website is in good shape',
            'What comes after a good website for {business}',
            'How {business} appears on Google',
            'A check of {site}',
        ],
        'subject_fallback' => 'Findings from checking your website',

        'openings' => [
            'We checked how {site} looks to someone who has just heard of {business} and wants to decide quickly whether to call you.',
            'We have been checking the websites of local businesses {in_city}, and {business} ({site}) was one of them. We looked at it the way a customer does when searching from a phone.',
            'The {business} website ({site}) is often the first thing a new customer sees before deciding whether to get in touch. So we checked what greets them there.',
            'We checked {site} with two questions in mind. Will someone searching for your services on Google find you, and can they contact you easily?',
            'We check the websites of businesses {in_city} because we often see small things that get in the way of customers, and nobody has told the owner. We looked at {business} ({site}) too.',
            'We ran a technical check on the {business} website ({site}). It shows what customers see once they find you and what might stop them from calling.',
            'When someone finds {business} on Google and opens {site}, any obstacle can send them back to the next result. So that is exactly what we checked.',
            'We are writing after checking the websites of businesses {in_city}. {business} ({site}) was among them, and there are a few things worth knowing.',
        ],

        // Как се оправя: една практична стъпка към показаната в писмото находка (LetterVariants::fix).
        'fixes' => [
            'down' => 'Start with the hosting and the domain. The usual reason is an expired plan or an overloaded server, and your provider can see it right away.',
            'https' => 'You need an SSL certificate. Most hosting companies offer it for free and you switch it on from the control panel.',
            'http_redirect' => 'Add a permanent redirect from the old version to the secure one. It is a single setting in the hosting.',
            'speed' => 'Start with the largest images on the home page. They are often the reason, and making them smaller does not change how the site looks.',
            'title' => 'Write a short title with the service, the city and the business name. In most systems the field is called SEO title.',
            'title_weak' => 'Put the service and the city first and the business name after them. That way the important part is not cut off.',
            'description' => 'Write one or two sentences about what you offer, where you are and why people should choose you. The field is called meta description.',
            'description_weak' => 'Say what you offer and where in one or two sentences, so that it can be read in full on a phone too.',
            'h1' => 'Every page needs one main heading that says what you offer and where.',
            'viewport' => 'Sometimes one setting in the template is enough. On an older site the template is replaced, while the texts and photos stay.',
            'indexing' => 'Check whether the noindex setting was left on. It is usually switched on while a site is being built and then forgotten.',
            'ai' => 'The rules are in the robots.txt file. That is where you allow AI assistants in, if you want them to recommend you.',
            'sitemap' => 'Most systems create it on their own with a free SEO extension. Then you add it in Google Search Console.',
            'schema' => 'Add a short piece of code with your address, phone and opening hours. Customers do not see it, but Google reads it.',
            'og' => 'Set a picture and a short description for sharing on the main pages. The fields are usually in the SEO settings.',
            'tel' => 'Turn the number into a call link. It is a small change in the code and takes minutes.',
            'alt' => 'Add a short description of what each important image shows. The field is called alternative text.',
            'broken_pages' => 'Correct the address of the link or redirect the old page to the closest one that works.',
            'broken_resources' => 'Upload the missing files again or remove the links to them.',
            'mixed_content' => 'Change the addresses of the images and files on the page to their secure version.',
            'images_heavy' => 'Make them smaller and save them as WebP. They look almost the same and weigh far less.',
            'thin_pages' => 'Add what the service includes, who it is for, how it works and what customers ask you most often.',
            'local' => 'Put the address, the opening hours and a map at the bottom of every page.',
            'contact' => 'Put the phone and the email at the top of the site and on a separate contact page.',
            'privacy' => 'Add a page that says what data you collect, why and how long you keep it.',
        ],

        'findings' => [
            'down' => [
                ['The website did not open when we checked.', 'Anyone looking for you at that moment sees an error instead of your page and moves on to the next business.'],
                ['We got an error when we tried to open the website.', 'A customer searching for you right then sees nothing of what you offer, and goes elsewhere.'],
                ['The page did not load during our check.', 'If this happens often, people assume the business is closed and choose someone else.'],
            ],
            'https' => [
                ['Browsers flag the website as not secure.', 'Some visitors leave as soon as they see that warning, before they see anything else.'],
                ['A warning next to the address says the connection is not protected.', 'That makes customers hesitate to leave a phone number or email, and many simply close the page.'],
                ['The website has no secure connection, so the browser marks it as not secure.', 'It undermines trust before the customer has read what you offer.'],
            ],
            'http_redirect' => [
                ['Old links to the website lead to an unsecured version.', 'Anyone who arrives through one, for example from a business card, sees a warning in the browser.'],
                ['The old address does not redirect to the secure version.', 'Some people reach the website through an old address, and the first thing they see is a warning.'],
                ['There are two ways into the website and only one of them is secure.', 'A single redirect on the server would send every visitor to the safe version.'],
            ],
            'speed' => [
                ['The website loads slowly.', 'Many visitors do not wait for it and go back to the other Google results before seeing anything.'],
                ['The page takes a while to open, especially on a phone.', 'People search quickly, and if nothing appears they move on to the next business.'],
                ['The first response from the website comes late.', 'Every extra second of waiting means fewer calls and fewer enquiries from people who are looking for you.'],
            ],
            'title' => [
                ['The website has no page title for Google.', 'Google decides for itself what to show for you in the results, which is rarely the best way to present you.'],
                ['The title that Google shows in the results is missing.', 'The blue line above the description is the first thing a customer reads, and yours is empty.'],
                ['In the Google results the website has no title of its own.', 'A customer cannot tell at a glance what you offer and where, so may pick someone else.'],
            ],
            'title_weak' => [
                ['The title in Google is not set up well.', 'Part of it is cut off, or it does not say clearly what you offer and where.'],
                ['The title of the website in the results is too short or too long.', 'So it either says too little, or it is cut off exactly where it matters.'],
                ['Your first line in Google could be much clearer.', 'It works best when it says what you do, where and who you are, and right now it does not.'],
            ],
            'description' => [
                ['There is no description in the Google results.', 'Google shows a random snippet from the page, which gives a customer no reason to pick you.'],
                ['Nothing is written under your name in Google.', 'Those two lines are where you persuade a customer to click, and at the moment they are left to chance.'],
                ['The website has no short description for search engines.', 'So Google builds the text itself and often picks a snippet that says nothing about your strengths.'],
            ],
            'description_weak' => [
                ['The description in Google is not written well.', 'The text under your name is cut off or too short to persuade a customer to click.'],
                ['The text under your name in the results is the wrong length.', 'It is either cut off in the middle of a sentence or says too little.'],
                ['The description of the website in Google could work much harder.', 'Right now it does not say clearly what the customer gets or what to do next.'],
            ],
            'h1' => [
                ['The page has no clear main heading.', 'That makes it harder for Google to understand what the page is about and which searches to show it for.'],
                ['The heading structure of the page is confused.', 'Both the search engine and the visitor struggle to see what the most important message is.'],
                ['There is either no clear main heading or several that compete.', 'So the page is not clear enough for Google or for people.'],
            ],
            'viewport' => [
                ['The website is not set up for mobile phones.', 'Most customers look for you on a phone, where the text shows tiny and is hard to read.'],
                ['On a phone the website shows as a shrunken desktop version.', 'The customer has to pinch and zoom, and often gives up.'],
                ['The setting for mobile screens is missing.', 'So the website does not adapt to a phone, and that is where many of your calls come from.'],
            ],
            'indexing' => [
                ['The website is hidden from the Google results.', 'Even people who search for your business by name cannot find it, and it is usually a forgotten setting.'],
                ['The website tells Google not to show it.', 'This often stays that way by mistake after the site was built, and customers simply do not see you.'],
                ['Search engines have been asked to skip the website.', 'It is a forgotten setting that is easy to remove, but while it is on, nobody finds you.'],
            ],
            'ai' => [
                ['ChatGPT and other AI assistants cannot access the website.', 'When a customer asks them for a recommendation, they cannot suggest you.'],
                ['AI assistants are blocked by the settings of the website.', 'Many people now ask ChatGPT for recommendations, and your website is closed to it.'],
                ['The file for search engines forbids AI assistants from reading the website.', 'So they do not know what you offer and recommend other businesses instead.'],
            ],
            'sitemap' => [
                ['There is no sitemap.', 'Google finds your pages more slowly and may miss some of them, especially the new ones.'],
                ['The website has no map for search engines.', 'It is a list of your pages that helps them be found faster and more completely.'],
                ['Search engines have no ready list of the pages on the website.', 'So new services and changes show up in the results later than they could.'],
            ],
            'schema' => [
                ['Google has no structured data about the business.', 'Your address, hours and services are not recognised automatically, which lowers your visibility in local results.'],
                ['The website does not tell machines who you are and where you are.', 'The business data that Google and AI assistants read to show you in local results is missing.'],
                ['The hidden code that describes the business for Google is missing.', 'With it, your address, hours and services appear neatly in the results and on Google Maps.'],
            ],
            'og' => [
                ['The website does not look good when shared.', 'When someone sends the link on Facebook or WhatsApp, it appears without a picture or description.'],
                ['The link to the website looks empty when it is sent in a chat.', 'There is no picture and no chosen title, so people open such links less often.'],
                ['How the website looks when shared has not been set up.', 'A recommendation from a customer on Facebook or WhatsApp shows up with no picture and no words about you.'],
            ],
            'tel' => [
                ['The phone number on the website cannot be tapped to call.', 'Visitors on a phone have to copy the number, and many do not bother.'],
                ['The number on the website is plain text, not a call link.', 'A customer on a phone wants to tap and call, not to memorise a number.'],
                ['On a phone you cannot call the number on the website with one tap.', 'Every extra step is a reason for some people to give up.'],
            ],
            'alt' => [
                ['Images on the website have no descriptions.', 'Google cannot tell what they show, so they do not help in search.'],
                ['Some images have no text description.', 'Visually impaired visitors and search engines cannot tell what is on them, and you lose extra visibility.'],
                ['The descriptions of the images are missing.', 'They are a free way to let your pictures bring in customers from image search.'],
            ],
            'broken_pages' => [
                ['The website has links that lead to pages that do not exist.', 'A customer lands on an empty page and often leaves, and Google trusts the website less.'],
                ['Some internal links are broken.', 'A visitor who clicks on a service or a contact and sees an error rarely tries a second time.'],
                ['We found pages that do not open.', 'Every such link is a lost customer and a minus for the trust of the search engine.'],
            ],
            'broken_resources' => [
                ['Some images or styles on the pages do not load.', 'The website looks unfinished or broken, and that does not build trust.'],
                ['Some files of the website are missing.', 'So in places pictures are missing or the page looks crooked, and the customer judges the whole business by it.'],
                ['Not everything loads properly when the page opens.', 'Missing pictures and styles leave the impression of a neglected business.'],
            ],
            'mixed_content' => [
                ['The secure page loads some parts over an unsecured connection.', 'The browser may block them or show a warning to the customer.'],
                ['The website mixes secure and unsecured elements.', 'So the padlock in the browser disappears, and with it part of the visitor\'s trust.'],
                ['Some pictures or scripts arrive over an old unsecured link.', 'They weaken the protection of the whole page and trigger warnings.'],
            ],
            'images_heavy' => [
                ['Some images on the website are far too heavy.', 'They slow the page down, especially on a phone with mobile data, and people leave before seeing it.'],
                ['The images on the website have not been reduced for the web.', 'So pages load slowly, and the patience of a visitor is short.'],
                ['Large images weigh the website down.', 'On a phone with a weak signal the page opens painfully, and some customers give up.'],
            ],
            'thin_pages' => [
                ['Some pages have very little text.', 'Google has few reasons to show them, and a customer has few reasons to believe you.'],
                ['Some of the pages are almost empty.', 'Short pages struggle to answer customers\' questions and rarely show up in search.'],
                ['On a few pages the text is too thin.', 'Where a customer looks for an answer about the service, they do not find one.'],
            ],
            'local' => [
                ['The website does not make clear where you are and when you are open.', 'People searching nearby want an address, opening hours and a map in one place.'],
                ['The address or the opening hours are not easy to see.', 'A local customer does not want to hunt for where you are, and decides within seconds.'],
                ['The location and opening hours are hard to find.', 'They are exactly what decides whether a person comes to you or to the business next door.'],
            ],
            'contact' => [
                ['There are no clear contact details.', 'A customer who is ready to get in touch cannot find a phone number or email at once, and gives up.'],
                ['The contacts on the website are hard to find.', 'Every second spent looking for the phone number is a chance for the customer to choose someone else.'],
                ['There is no visible way to contact you on the website.', 'So enquiries are lost exactly where they would otherwise happen.'],
            ],
            'privacy' => [
                ['There is no privacy page.', 'People usually expect one, and its absence tells a customer that the website is not finished.'],
                ['A privacy policy is missing.', 'The forms and cookies on the website look unsafe without it, and visitors can feel that.'],
                ['The privacy page is missing.', 'Websites that collect contacts are expected to have one, and its absence raises doubts.'],
            ],
        ],

        'hooks' => [
            'restorant' => [
                'For restaurants, guests most often look for the menu, address and phone number on their phone, so these should show at a glance.',
                'People pick where to eat in seconds, so anything that gets in the way of the menu or a booking is a lost table.',
            ],
            'kashta-za-gosti' => [
                'For guest houses the first impression is the photos and a clear way to book, and guests often decide from their phone.',
                'Guests compare several places at once, so it matters that your rooms and contact details are easy to see without digging.',
            ],
            'salon' => [
                'For salons, a customer wants to see the services quickly, get in touch and book a time, and most do it from a phone.',
                'For a salon, photos of your work and easy booking are the strongest things a website can say.',
            ],
            'fitnes' => [
                'For gyms, people compare several places, so the timetable, the address and a clear way to get in touch decide a lot.',
                'Someone looking for a gym near them decides fast, so the website must show where you are and how to sign up straight away.',
            ],
            'dentalen-centar' => [
                'For dentists, patients look above all for trust and a quick way to book, so the website has to be clear and secure.',
                'People often look for a dentist urgently and from their phone, so the number and the address should be one tap away.',
            ],
            'advokatska-kantora' => [
                'For a law firm the website is the first meeting with a client, so trust and clear contact details matter even more.',
                'Whoever is looking for a lawyer usually has a stressful reason and wants to see clearly what you do and how to reach you.',
            ],
            'avtoservis' => [
                'For car repair shops, customers often search urgently and from a phone, so the number and the address must be visible at once.',
                'Someone with a broken down car has no time to dig through a website, so services and phone must show on the first screen.',
            ],
            'pokrivi' => [
                'For roofing work, customers look for trust and a quick way to reach you, so photos of jobs and a clear phone number matter.',
                'When a roof leaks, people search Google and call the first website that convinces them, so a quick way to reach you is key.',
            ],
            'nedvizhimi-imoti' => [
                'For real estate, buyers compare many listings, so the website must load fast and show clearly how to reach you.',
                'For an estate agency, photos, fast loading and a visible phone number are the shortest path to a viewing.',
            ],
            'onlain-magazin' => [
                'For online shops, every second of delay and every empty product page is a lost order.',
                'For an online shop, trust at checkout and speed are what decide whether the customer completes the order.',
            ],
        ],

        'closings_report' => [
            'The result of the check is on a personal page just for {business}, with the link a little further down. There you will see what is fine and what matters most to fix.',
            'We saved everything on a personal page that only you can see. The link is below, and opening it needs no registration.',
            'So that you do not have to guess, we prepared the full result on a separate page for your business. Read it at your own pace through the link below.',
            'The whole check is on a personal page below, with an overall score and a short explanation of every point. It takes a few minutes to read.',
            'If you would like to see everything in order of importance, open the personal page for your website through the link below.',
        ],
        'closings_check' => [
            'You do not have to take our word for it, because you can see it yourself. Our free website check is below.',
            'How serious each of these is shows best in the full report. You get it free by email through the link below.',
            'If you would like to know more, run the free check of the whole website. The link is below, and the report arrives in your inbox.',
            'The detailed technical report for your website is free and takes about a minute to prepare. You can request it below, with no registration.',
            'To see everything laid out, use our free website check. The link is below, and the result arrives by email.',
        ],

        'fillers' => [
            'None of this needs a new website, and most of it can be put right quickly without disturbing the one you have.',
            'The good news is that these are technical fixes, and they do not change how the website you know looks.',
            'Most of these things are easier to fix than they seem, and none of them needs a new website.',
        ],

        'clean_openings' => [
            'We checked the {business} website ({site}) against technical points that affect whether customers find a business, and it is in good shape. That is not common.',
            'We looked at {site} the way a new customer sees it and found no technical problems that would cost you enquiries. It is a good base.',
            'The {business} website ({site}) passed our checks without remarks. That means the base is sound, and the question is now a different one.',
        ],
        'clean_bridges' => [
            'The next question is whether customers actually reach it. A simple test is to {search} and see where you appear, because the top results and the map get most of the calls.',
            'What is left is finding out how many people find you. Search Google for {search_phrase} and see where you stand, and you will know best whether that suits you.',
            'A good website matters, but someone has to reach it. Try to {search} and look closely at the first results and the map.',
        ],
        'search_with_city' => 'search Google for "{query} {city}"',
        'search_without_city' => 'search Google for the service you offer together with your town',
        'search_phrase_with_city' => '"{query} {city}"',
        'search_phrase_without_city' => 'the service you offer together with your town',

        'followups' => [
            [
                'A short reminder about our email of {date} on the {business} website.',
                'The most important point from the check was "{finding}". It can usually be fixed within a few days, without a new website.',
                'If this is relevant for you, pick a time with the button below or simply reply to this email. If it is not, you will not get more reminders.',
            ],
            [
                'We are coming back to our email of {date}, because we would not like it to go unnoticed.',
                '"{finding}" is something your customers notice straight away, and the fix is not complicated.',
                'Reply with a single word or pick a time below. If it is not for you, ignore this email and we will not trouble you again.',
            ],
            [
                'Our previous email of {date} may have got buried in your inbox.',
                'In short, we looked at the {business} website and found things that are worth putting right.',
                'If you would like to see them, reply to this email or pick a time below. If not, this is our last email on the subject.',
            ],
            [
                'We hope this second email about the {business} website is not a bother.',
                'We are writing again because "{finding}" is significant enough that we did not want to leave it without a last word.',
                'If you would like more detail, just reply. If not, we will not write again.',
            ],
            [
                'A quick note following our email of {date}.',
                'The check of the {business} website showed "{finding}" as the first thing to put right.',
                'One word in reply is enough for us to show you how. If you would rather not get more emails, simply ignore this one.',
            ],
        ],
    ],

    // Колегиално писмо до българска агенция (LetterVariants::peerLetter): казваме какво видяхме и нищо не продаваме.
    'peer' => [
        'subject' => 'От колеги за сайта на {business}',
        'subject_short' => 'Бележка от колеги за сайта ви',
        'opening' => 'Пишем ви като колеги. Разглеждаме как изглеждат сайтовете на агенциите в България и минахме и през вашия ({site}). Самите ние сме малък екип и знаем, че собственият сайт винаги остава последен.',
        'closing' => 'Не ви продаваме нищо. Ако видите нещо и на нашия сайт, пишете ни, ще се радваме да научим.',
        'pass' => 'Не ви продаваме нищо, просто на нас би ни било приятно някой да ни каже.',
        'reply' => 'Ако видите нещо и на нашия сайт, отговорете на това писмо. Ще се радваме да се познаваме.',
    ],
];
