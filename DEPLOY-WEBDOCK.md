# Деплой на Webdock (AlmaLinux 9)

Скриптовете в `deploy/` са писани за AlmaLinux 9 и **не са изпробвани на жив Webdock сървър** (нямах достъп до такъв). Преди първото пускане направете **snapshot** от празния сървър в панела на Webdock, за да можете да започнете отначало при проблем.

Резултат: Nginx + PHP-FPM 8.3 + MariaDB, HTTPS с Let's Encrypt, SELinux включен, ежедневен бекъп.

## 1. Създаване на сървъра

1. В панела на Webdock: нов сървър, локация в Европа, профил по ваш бюджет (1 vCPU и 1-2 GB RAM стигат за този сайт), образ **AlmaLinux 9**.
2. Добавете вашия **SSH публичен ключ** (`ssh-keygen -t ed25519`, после съдържанието на `~/.ssh/id_ed25519.pub`).
3. Запишете IP адреса на сървъра и потребителя за вход, който Webdock показва (често не е `root`, а потребител със `sudo`).
4. Във firewall настройките на Webdock разрешете портове 22, 80 и 443.

## 2. DNS

При регистратора на домейна добавете:

| Тип | Име | Стойност |
|---|---|---|
| A | `@` | IP на сървъра |
| A | `www` | IP на сървъра |
| AAAA | `@` и `www` | IPv6 на сървъра (ако Webdock ви е дал такъв) |

Разпространението отнема от минути до няколко часа. Проверка: `dig +short creatiumlab.com`.

## 3. Подготовка на сървъра (еднократно)

```bash
ssh <потребител>@<IP>
sudo dnf -y install git
sudo git clone -b main https://github.com/borislav2/UniProject.git /var/www/creatiumlab
sudo bash /var/www/creatiumlab/deploy/almalinux-setup.sh creatiumlab.com
```

- Кодът трябва да е в `main`. Докато работата е на branch `ccr-77a66b3d-7rahdq`, или направете merge преди това, или сменете `-b main` с името на branch-а.
- Ако хранилището е частно, добавете *deploy key* (`ssh-keygen` на сървъра, публичният ключ в GitHub → Settings → Deploy keys) и клонирайте по SSH адреса.
- Скриптът инсталира пакетите, създава потребител `deploy`, база данни и Nginx конфигурация, настройва SELinux и firewalld. Паролата на базата се записва в `/root/creatium-db.txt` (само за root).

## 4. Настройка на приложението

```bash
sudo -iu deploy
cd /var/www/creatiumlab && git pull        # взима последните скриптове
exit                                       # обратно към вашия потребител
sudo bash /var/www/creatiumlab/deploy/configure-env.sh creatiumlab.com   # създава .env с данните за базата
sudo -iu deploy
cd /var/www/creatiumlab
bash deploy/deploy.sh
php artisan creatium:make-admin you@creatiumlab.com --name="Вашето име"
```

`configure-env.sh` чете паролата на базата от `/root/creatium-db.txt` и сам попълва `.env`, така че не се налага да я преписвате. Имейлите засега се записват в лога (`MAIL_MAILER=log`); SMTP настройките се добавят по-късно (вижте раздел 6).

До издаването на HTTPS сертификата (следващата стъпка) сайтът може да се зарежда без стилове, защото в production адресите са с `https://`.

## 5. HTTPS

След като DNS сочи към сървъра:

```bash
sudo certbot --nginx -d creatiumlab.com -d www.creatiumlab.com
sudo systemctl enable --now certbot-renew.timer
sudo certbot renew --dry-run
```

Проверка: отворете `https://creatiumlab.com`, влезте в `/login`, изпратете тестово запитване от `/kontakti` и проверете, че се появява в админ панела и пристига на имейла.

### Кеширане и заглавки за сигурност

На сървър, пуснат преди този скрипт да съществува (или преди да се появи `deploy/nginx-security.conf`), добавете кеширането на логото, favicon-а и картинките и заглавките за сигурност (HSTS, Content-Security-Policy, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) за страниците и статичните файлове. Еднократно, безопасно е и повторно; прави резервно копие и връща старата конфигурация, ако `nginx -t` не мине:

```bash
sudo bash /var/www/creatiumlab/deploy/update-nginx.sh
```

Проверка: `curl -sI https://creatiumlab.com/ | grep -i -E "strict|frame|nosniff|referrer|content-security"` трябва да покаже петте заглавки (същото и за адрес на картинка или файл от `/build/`).

Скриптът включва и HTTP/2 на HTTPS реда на certbot (`listen 443 ssl http2;`) и по-силна gzip компресия (`/etc/nginx/conf.d/00-creatium-gzip.conf`: ниво 5, `Vary`, и `text/javascript`, `text/plain`, `application/xml` в `gzip_types`). На 21.11.2026 сайтът вървеше само на HTTP/1.1 с gzip ниво 1 и сървърът отговаряше за 0,5 до 0,9 s; това е основната причина за бавния Speed Index на телефон. Накрая скриптът казва дали PHP OPcache е включен; ако не е: `sudo dnf install -y php-opcache && sudo systemctl restart php-fpm`.

Проверка: `curl -sI --http2 https://creatiumlab.com/ | head -1` трябва да покаже `HTTP/2 200`, а `curl -s -o /dev/null -w '%{time_starttransfer}\n' https://creatiumlab.com/` времето до първия байт.

## 6. Имейл от сървъра

Изходящият порт 25 често е блокиран при VPS доставчици. Ползвайте SMTP на порт **587** (Google Workspace, Brevo, Mailgun, Postmark, Resend) и добавете SPF/DKIM/DMARC записите му в DNS. След `configure-env.sh` имейлите само се записват в лога (`MAIL_MAILER=log`), затова настройте SMTP веднъж с `bash deploy/configure-mail.sh` (като `deploy`; подробности в DEPLOY.md, раздел „Имейл“) и проверете с `php artisan creatium:test-mail`.

### Няколко пощи за първи писма (Потенциални клиенти)

Първите писма до непознати бизнеси тръгват само от отделен домейн за пращане (не от creatiumlab.com), през няколко кутии, които се редуват. Приложението сметка квотата на всяка кутия, праща между писмата пауза и сама спира кутия, която почне да дава провали.

**1. Домейн и кутии.** Купете отделен домейн (например `creatium-mail.com`) и направете 3 кутии с имена на истински хора (`borislav@`, `vladimir@`, `maria@`) в Google Workspace или Zoho. За всяка включете двустепенна проверка и създайте парола на приложение (Google: Акаунт, Сигурност, Пароли на приложения; Zoho: Security, App passwords).

**2. DNS записи на домейна за пращане** (при регистратора на домейна):

| Запис | Стойност |
|---|---|
| MX | по доставчика (Google: `smtp.google.com` с приоритет 1; Zoho: `mx.zoho.eu`, `mx2.zoho.eu`, `mx3.zoho.eu`), за да идват отговорите |
| SPF (TXT на домейна) | `v=spf1 include:_spf.google.com ~all` (Zoho: `include:zoho.eu`). Само един SPF запис, ако има друг, обединете ги |
| DKIM (TXT) | генерира се в админа на доставчика (Google: Apps, Gmail, Authenticate email; Zoho: Mail Admin, Email Authentication). Копирайте името и стойността точно и пуснете „Start authentication“ |
| DMARC (TXT на `_dmarc`) | `v=DMARC1; p=none; rua=mailto:ваш@адрес.com` (отчетите идват на собствен адрес; `p=none` първите седмици, после `quarantine`) |
| Уеб | пренасочете самия домейн (и `www`) с 301 към `https://creatiumlab.com`, за да няма празен сайт. Проверете записите с mail-tester.com преди първото реално писмо |

**3. Добавяне на кутиите на сървъра** (като `deploy`, в папката на приложението):

```bash
bash deploy/configure-outreach-mailboxes.sh        # пита за 3 кутии; паролите се въвеждат скрито и отиват само в .env
php artisan creatium:test-mail ваш@адрес.com --mailer=outreach_1   # същото за outreach_2 и outreach_3, проверете и спама
```

Скриптът записва `OUTREACH_MAILBOXES=1,2,3` и за всяка кутия N: `OUTREACH_MAIL_N_HOST`, `_PORT`, `_USERNAME`, `_PASSWORD`, `_ENCRYPTION` (`tls` за 587, `ssl` за 465), `_FROM_ADDRESS`, `_FROM_NAME`, `_SIGNER` (името в подписа на писмото), `_DAILY_MAX` (100) и `_START_DATE` (начало на загряването). Докато има списък, старата единична поща (`OUTREACH_MAIL_*`) не се ползва. Без списък всичко работи както досега.

**4. Загряване.** Позволено за деня = най-много `_DAILY_MAX`, иначе 10 + 10 за всеки пълни 3 дни от `_START_DATE` (10, 10, 10, 20, 20, 20, ... до 100 на 28-ия ден). Стойностите са в `creatium.outreach.warmup`. Преди началната дата кутията не праща. Без `_START_DATE` дните се броят от първото писмо от кутията.

Общият таван на писмата на ден (`OUTREACH_DAILY_LIMIT`, 20) остава, докато не го вдигнете в админа: Потенциални клиенти, Автопилот, „Писма на ден, общо“ (най-много 500). Реалното число е по-малкото от тавана и сбора на оставащите квоти на кутиите. Препоръка: първата седмица оставете 20, после вдигайте на стъпки, докато гледате „Здраве на системата“ и отчетите за DMARC.

**5. Как се праща.** Първо писмо излиза от кутията с най-много оставаща квота днес (при равенство от тази, която е писала най-отдавна), напомнянето от същата кутия, от която е първото писмо. Подписът е `_SIGNER`. Между две писма от една кутия има най-малко 90 секунди (`OUTREACH_SPACING_SECONDS`). „Одобри и изпрати“ и „Одобри избраните“ не пращат наведнъж: писмата, които още не могат да излязат, остават одобрени на опашка и излизат от посещенията на сайта (на всеки 30 секунди) между 08:00 и 20:00 по София, пак през всички правила на канала. Ръчно: `php artisan creatium:outreach-queue [--ignore-hours]`.

**6. Здраве.** Ако за 3 дни неуспешните пращания на кутия минат 3% от опитите (поне 20 опита) или последните 5 са подред неуспешни, кутията спира за 48 часа, идва съобщение в Telegram и се вижда в „Здраве на системата“ и „Автопилот“. Отскоци от получателите не се следят отделно: следят се SMTP отказите, а за истинските отскоци гледайте входящата поща на кутията и отчетите за DMARC.

## 6а. Laravel Scheduler (по избор)

По подразбиране задачите се задействат от посещенията. За работа без трафик първо проверете дали вече има cron за `schedule:run` или процес `schedule:work`. Използвайте само един механизъм и постоянен кеш, общ за PHP-FPM и CLI. Проверете дали `APP_URL` сочи към публичния HTTPS адрес и дали часовата зона и настройките за изпращане са правилни. Включените автоматизации могат да изпращат истински писма и да публикуват статии още през първата минута.

1. С `sudo crontab -u deploy -e` добавете един ред (проверете пътя с `command -v php`).

   ```cron
   * * * * * cd /var/www/creatiumlab && /usr/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
   ```

2. Като потребител `deploy` в директорията на проекта задайте `CREATIUM_SCHEDULER=true` в `.env`. Изпълнете `php artisan config:cache` и `php artisan schedule:list`. Проверете за 14 задачи с префикс `creatium:`.
3. След две минути проверете `storage/logs/scheduler.log` и Laravel логовете за грешки. Настройте ротация на лога. Графикът проверява условията всяка минута, а при включена автоматична опашка за одобрени писма я проверява на 30 секунди. Запазват се паузите, работните часове и настройките на отделните услуги.
4. При спиране на cron няма автоматичен преход към посещения. За връщане премахнете реда от cron, изчакайте текущото изпълнение да приключи, задайте `CREATIUM_SCHEDULER=false` и изпълнете `php artisan config:cache`.

## 7. Бекъпи

```bash
sudo crontab -e
# добавете реда:
30 3 * * * /bin/bash /var/www/creatiumlab/deploy/backup.sh
```

Освен това `deploy.sh` прави копие на базата преди всяко качване с нови миграции в `storage/app/private/db-backups` (последните 5) и спира, ако копието не успее.

Скриптът пази последните 14 дни в `/var/backups/creatium`. Това е на същия сървър, затова включете и бекъпите/снапшотите на Webdock в панела и периодично копирайте архива извън сървъра.

## 8. Нови версии

След като е настроен автоматичният деплой (по-долу), всеки merge в `main` се качва сам, щом тестовете минат. Ръчно:

```bash
sudo -iu deploy
cd /var/www/creatiumlab
bash deploy/deploy.sh
```

След първия деплой на GEO промените пуснете веднъж `php artisan creatium:indexnow --all`: подава всички адреси от sitemap към IndexNow (Bing, а през него ChatGPT търсене и Copilot). Новите статии оттук нататък се подават сами.

### Автоматичен деплой (GitHub Actions)

`.github/workflows/deploy.yml` пуска `deploy/deploy.sh` на сървъра по SSH след всеки push в `main`, но само ако workflow-ът **Tests** е минал. Нощното пускане на тестовете не деплойва. Докато тайните по-долу липсват, workflow-ът само пише предупреждение и не прави нищо.

1. На сървъра, като `deploy` (еднократно, безопасно е и повторно):

   ```bash
   sudo -iu deploy
   bash /var/www/creatiumlab/deploy/setup-auto-deploy.sh
   ```

   Скриптът създава отделен SSH ключ само за GitHub. В `~/.ssh/authorized_keys` той е ограничен (`restrict,command=...`): с него може да се пусне единствено `deploy/deploy.sh`, без shell и без пренасочване на портове. Ако `git pull` иска парола, скриптът предупреждава.
2. В GitHub: хранилището → **Settings → Secrets and variables → Actions → New repository secret**. Добавете стойностите, които скриптът показва:
   - `DEPLOY_HOST`: IP адресът на сървъра (или домейнът, ако DNS сочи директно към сървъра, а не през прокси като Cloudflare);
   - `DEPLOY_HOST_KEY`: ключът на сървъра (`ssh-ed25519 AAAA...`); връзка към сървър с друг ключ се отказва;
   - `DEPLOY_SSH_KEY`: частният ключ, целият, с редовете `BEGIN`/`END`;
   - по желание `DEPLOY_PORT` (ако SSH не е на 22) и `DEPLOY_USER` (по подразбиране `deploy`).
3. Проверка: **Actions → Deploy → Run workflow**. Логът показва изхода на `deploy.sh` и завършва с „Деплоят завърши.“

Ако деплоят се провали (напр. composer или миграция), workflow-ът е червен и GitHub праща имейл. Поправете проблема и пуснете отново (Run workflow или ръчно с `deploy.sh`), защото сайтът може да е останал между двете версии. `update-nginx.sh` (root) остава ръчен.

За да спрете автоматичния деплой: изтрийте тайната `DEPLOY_SSH_KEY` или реда `github-actions-deploy` от `/home/deploy/.ssh/authorized_keys`.

Обновявайте системата редовно: `sudo dnf -y update` (веднъж месечно, при нужда `sudo reboot`).

## Ако нещо не работи

| Симптом | Къде да погледнете |
|---|---|
| 502 Bad Gateway | `sudo systemctl status php-fpm`, `sudo tail /var/log/nginx/error.log` |
| 500 след деплой | `tail storage/logs/laravel.log`; проверете правата на `storage/` и `bootstrap/cache/` |
| 500/403 без запис в лога | SELinux: `sudo ausearch -m avc -ts recent`; след смяна на файлове пуснете `sudo restorecon -R /var/www/creatiumlab` |
| `npm run build` пада (няма памет) | билдвайте на компютъра си и качете `public/build` (`rsync -av public/build/ deploy@IP:/var/www/creatiumlab/public/build/`), или добавете swap |
| Формата не праща имейл | `MAIL_*` в `.env`; грешките се пишат в `storage/logs/laravel.log`, а запитването така или иначе се записва в `/admin` |
| Промени в `.env` не се виждат | `php artisan config:cache` |
