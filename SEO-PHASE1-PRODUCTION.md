# SEO фаза 1: списък за production (21.12.2026)

Вътрешен документ. Всичко се пуска по ред, като след всяка стъпка има проверка. Команди с `sudo -u deploy` или като потребител `deploy` в `/var/www/creatiumlab`.

## 0. Преди merge
1. Тестовият пакет е зелен: `php vendor/bin/phpunit` (1230 теста) и `npm run build`.
2. Резервно копие на базата (включва `content_blocks` и копията на статиите в `outreach_settings`):
   `sudo bash /var/www/creatiumlab/deploy/backup.sh` и проверка `ls -lh /var/backups/creatium | tail -2`.
3. Запишете сегашните стойности за сравнение:
   `for u in / /paketi /proverka-na-sait /blog/kolko-struva-sait; do curl -s https://creatiumlab.com$u | grep -oE '<title>[^<]*</title>'; done`

## 1. Merge и деплой
1. Review и merge на клона `seo-phase-1` в `main`. Merge задейства деплоя (след зелени тестове), който пуска миграциите.
2. Проверка като `deploy`: `cd /var/www/creatiumlab && git log -1 --oneline && php artisan migrate:status | grep 2026_12_21_000010` (трябва `Ran`).
3. Миграцията `HomeHero2026` е сменила само точни стари текстове в `home_hero` и `seo:home` и е пазила копия `home_hero:backup-2026-12-21`, `seo:home:backup-2026-12-21`. Проверка:
   `php artisan tinker --execute="echo App\Models\ContentBlock::where('key','like','%backup-2026-12-21')->count();"`
4. Ако в админа „SEO“ за Начало има свой Meta Title или Description, те остават. Очистете ги, за да се покажат новите.

## 2. Статията за цената (първо преглед)
1. `php artisan creatium:update-price-article` само показва. Прочетете `storage/app/seo-previews/kolko-struva-sait.bg.md` и `.en.md` (и `.html`).
2. Запис: `php artisan creatium:update-price-article --apply`. Командата пази копие и отказва втори запис без `--force`.
3. Проверка: `curl -s https://creatiumlab.com/blog/kolko-struva-sait | grep -oE '<h1[^>]*>[^<]*|€[0-9 ]+' | head`, цените трябва да са 200, 400, 600 (от `plans`), в таблицата. `curl -s https://creatiumlab.com/blog/kolko-struva-sait.md | head -20`. Същото за `/en/blog/how-much-does-a-website-cost`.

## 3. Връзки в шест статии
1. `php artisan creatium:weave-article-links` (преглед, статус `add`, `present` или `no-heading` за всеки).
2. `php artisan creatium:weave-article-links --apply`. Повторно пускане не добавя нищо.
3. Проверка: `curl -s https://creatiumlab.com/blog/otzivi-v-google.md | grep -c "izrabotka-na-sait-za"`.

## 4. Проверки в сайта
```bash
for u in / /en /proekti/pokrivi-burgas /proekti/lasepro /en/projects/pokrivi-burgas /en/projects/lasepro /izrabotka-na-sait-za-stroitelna-firma /proverka-na-sait /en/website-check; do
  echo "== $u"; curl -s -o /dev/null -w "%{http_code}\n" https://creatiumlab.com$u
  curl -s https://creatiumlab.com$u | grep -oE '<title>[^<]*</title>|rel="canonical" href="[^"]*"|name="description" content="[^"]{0,120}|og:image" content="[^"]*"'
done
curl -s https://creatiumlab.com/sitemap.xml | grep -c "proekti/\|projects/"      # 4
curl -sI https://creatiumlab.com/images/og-g-v2.png | head -1                      # 200
curl -sI https://creatiumlab.com/images/og-g-en-v2.png | head -1                   # 200
```
Очаквано: заглавието на началната е „Изработка на сайтове и маркетинг | Creatium Lab“ (една марка), `og:image` е `og-g-v2.png` (BG) и `og-g-en-v2.png` (EN). Старите `og-g.png` и `og-g-en.png` остават на място за вече споделени връзки.

## 5. Търсачки и социални мрежи
1. IndexNow за новите адреси: `php artisan creatium:indexnow --all` (веднъж).
2. Search Console: „Проверка на URL“ и „Заявка за индексиране“ за `/`, `/proekti/pokrivi-burgas`, `/proekti/lasepro`, `/blog/kolko-struva-sait`, `/proverka-na-sait`, `/izrabotka-na-sait-za-stroitelna-firma`. Подайте пак sitemap.
3. Facebook Sharing Debugger и LinkedIn Post Inspector за `https://creatiumlab.com/` и `/en`, „Scrape again“.
4. Следете позициите на 14 и 28 дни по „изработка на сайт цена“, „изработка на сайт цени“ и „направа на сайт цена“.

## 6. Измерване (GTM и GA4)
Задайте тригери „Custom Event“ за `pricing_view`, `project_view`, `pricing_cta_click`, `phone_click`, `contact_click`, `form_start`, `audit_start`, `audit_complete` и таг GA4 Event за всеки. Ключови събития в GA4 само `generate_lead` и `audit_complete`; `phone_click` и `contact_click` са по желание. Проверка в GTM Preview и GA4 DebugView. Не добавяйте параметри с телефон, имейл, адрес на сайт или текст от форма.

## 7. Rollback
Редът е от най-малкия към най-големия.
1. **Статията за цената**: `php artisan creatium:update-price-article --restore` връща заглавие, описание, откъс, тяло и фокусна дума (и `updated_at`) на всички езици. Адрес, автор и дата на публикуване не се пипат. При няколко копия: `--revision=<номер>` (номерата са в `outreach_settings`, ключ `post_revisions:kolko-struva-sait`).
2. **Връзките в статии**: `php artisan creatium:weave-article-links --restore` връща всяка засегната статия до копието преди вмъкването. Ръчни редакции след вмъкването се губят заедно с абзаца, затова първо ги запишете.
3. **Началната страница (тестове и текстове от админа)**:
   ```sql
   UPDATE content_blocks a JOIN content_blocks b
     ON b.`key` = CONCAT(a.`key`, ':backup-2026-12-21') AND b.locale = a.locale
   SET a.value = b.value WHERE a.`key` IN ('home_hero', 'seo:home');
   ```
   после `php artisan cache:forget content_blocks` и `php artisan view:clear`.
4. **Целият код**: `git revert -m 1 <merge комит>` в `main`, push, деплоят се пуска сам. Миграцията няма `down` (копията са в базата), новите таблици няма. Новите файлове `og-g-v2.png` са безвредни.
5. Ако има грешка само в измерването: премахнете `@include('partials/track-events')` от `partials/gtm-head.blade.php` и деплойте.
6. Ако нещо в базата е счупено: `gunzip -c /var/backups/creatium/db-<дата>.sql.gz | mysql -u... -p <база>` (само като последна мярка, губи всичко от после).

## Не е част от този пуск
Мобилна снимка за двата проекта (качва се в админа като `screenshot_mobile`), измерени резултати за страниците на проектите (блок „Резултати“ се показва, когато има реални числа), PDF в `public/files`.
