<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\TodayController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\ClientEmailController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\LinkedinController;
use App\Http\Controllers\Admin\OpportunityController;
use App\Http\Controllers\Admin\OutreachAutopilotController;
use App\Http\Controllers\Admin\OutreachCallController;
use App\Http\Controllers\Admin\OutreachQueueController;
use App\Http\Controllers\Admin\OutreachController;
use App\Http\Controllers\Admin\OutreachSearchController;
use App\Http\Controllers\Admin\ReviewReplyController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\UploadController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\TechnologyController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OutreachClickController;
use App\Http\Controllers\OutreachUnsubscribeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SiteCheckController;
use App\Http\Controllers\SiteCheckOfferController;
use App\Http\Controllers\SiteCheckUnsubscribeController;
use Illuminate\Support\Facades\Route;

// Public site: Bulgarian at the root, English under /en. Route names are the same with an "en." prefix (see lroute()).
$publicPages = [
    // name => [Bulgarian path, English path, action]
    'home' => ['/', '/', [HomeController::class, 'index']],
    'services' => ['/uslugi', '/services', [PageController::class, 'services']],
    'packages' => ['/paketi', '/packages', [PageController::class, 'packages']],
    'portfolio' => ['/proekti', '/projects', [PageController::class, 'portfolio']],
    'site-check' => ['/proverka-na-sait', '/website-check', [SiteCheckController::class, 'show']],
    'website-study' => ['/izsledvane-na-saitove', '/website-study', [\App\Http\Controllers\SiteStudyController::class, 'show']],
    'about' => ['/za-nas', '/about', [PageController::class, 'about']],
    'faq' => ['/vaprosi', '/faq', [PageController::class, 'faq']],
    'contact' => ['/kontakti', '/contact', [HomeController::class, 'contact']],
    'privacy' => ['/poveritelnost', '/privacy', [PageController::class, 'privacy']],
    'terms' => ['/usloviya', '/terms', [PageController::class, 'terms']],
    'cookies' => ['/biskvitki', '/cookies', [PageController::class, 'cookies']],
];

foreach (['bg', 'en'] as $locale) {
    Route::prefix($locale === 'en' ? 'en' : '')->name($locale === 'en' ? 'en.' : '')->group(function () use ($publicPages, $locale) {
        foreach ($publicPages as $name => [$bgPath, $enPath, $action]) {
            Route::get($locale === 'en' ? $enPath : $bgPath, $action)->name($name);
        }

        Route::get($locale === 'en' ? '/services/{slug}' : '/uslugi/{slug}', [PageController::class, 'service'])->where('slug', '[a-z0-9-]+')->name('services.show');

        // Страница за реален проект (SEO фаза 1): само слугове от creatium.case_studies.
        Route::get($locale === 'en' ? '/projects/{slug}' : '/proekti/{slug}', [\App\Http\Controllers\CaseStudyController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('case-study');

        Route::get($locale === 'en' ? '/presentation' : '/prezentatsiya', [PageController::class, 'presentation'])->name('presentation');

        Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
        Route::get($locale === 'en' ? '/blog/category/{slug}' : '/blog/kategoriya/{slug}', [BlogController::class, 'category'])->name('blog.category');
        // The Markdown twin of a post is registered first so that „{slug}.md“ is never read as a slug.
        Route::get('/blog/{slug}.md', [BlogController::class, 'markdown'])->where('slug', '[A-Za-z0-9_-]+')->name('blog.markdown');
        Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

        Route::post($locale === 'en' ? '/contact' : '/kontakti', [HomeController::class, 'submitContact'])
            ->middleware('throttle:5,10')
            ->name('contact.submit');

        Route::post($locale === 'en' ? '/packages/quote' : '/paketi/oferta', [\App\Http\Controllers\QuoteController::class, 'store'])
            ->middleware('throttle:5,10')
            ->name('quote.submit');

        Route::post($locale === 'en' ? '/website-check' : '/proverka-na-sait', [SiteCheckController::class, 'submit'])
            ->middleware('throttle:5,10')
            ->name('site-check.submit');

        // Поръчка с един клик от писмата след проверката: подписан адрес (60 дни), GET показва потвърждение, POST записва интереса.
        Route::get(($locale === 'en' ? '/website-check' : '/proverka-na-sait') . '/{project}/{offer}', [SiteCheckOfferController::class, 'show'])
            ->whereNumber('project')->whereIn('offer', \App\Support\SiteCheck\Offers::KEYS)->middleware('signed')->name('site-check.offer');
        Route::post(($locale === 'en' ? '/website-check' : '/proverka-na-sait') . '/{project}/{offer}', [SiteCheckOfferController::class, 'confirm'])
            ->whereNumber('project')->whereIn('offer', \App\Support\SiteCheck\Offers::KEYS)->middleware(['signed', 'throttle:20,10'])->name('site-check.offer.confirm');

        // Личен доклад за сайта на потенциален клиент от писмото (ADMIN-PLAN 1.1): подписан адрес (60 дни), noindex, не е в sitemap.
        Route::get($locale === 'en' ? '/report/{prospect}' : '/doklad/{prospect}', [\App\Http\Controllers\OutreachReportController::class, 'show'])
            ->whereNumber('prospect')->middleware('signed')->name('outreach.report');
        Route::post($locale === 'en' ? '/report/{prospect}' : '/doklad/{prospect}', [\App\Http\Controllers\OutreachReportController::class, 'confirm'])
            ->whereNumber('prospect')->middleware(['signed', 'throttle:20,10'])->name('outreach.report.confirm');

        // Онлайн офертата от писмата offer-* (ADMIN-PLAN 2.1): случаен токен, noindex, без sitemap.
        $offerPath = ($locale === 'en' ? '/offer' : '/oferta') . '/{token}';
        Route::get($offerPath, [\App\Http\Controllers\OnlineOfferController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('online-offer');
        Route::post($offerPath . '/accept', [\App\Http\Controllers\OnlineOfferController::class, 'accept'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,10')->name('online-offer.accept');
        Route::post($offerPath . '/question', [\App\Http\Controllers\OnlineOfferController::class, 'question'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,10')->name('online-offer.question');
    });
}

// Чатът на сайта (partials/chat-widget)
Route::post('/chat', [ChatController::class, 'send'])->middleware('throttle:20,1')->name('chat.send');
Route::get('/chat/{conversation}', [ChatController::class, 'history'])->whereUuid('conversation')->middleware('throttle:60,1')->name('chat.history');

// „Изработка на сайт за ресторант“ и т.н.: страници за браншове, само на български (creatium.industry_pages)
Route::get('/izrabotka-na-sait-za-{slug}', [PageController::class, 'industry'])->where('slug', '[a-z-]+')->name('industry');

// Demo sites shown on the Projects page (Bulgarian only, not indexed)
Route::get('/demo/{slug}', [DemoController::class, 'show'])->where('slug', '[a-z-]+')->name('demo.show');

// Отписване от първите писма до бизнеси (линк в писмото + one-click от пощенския клиент)
Route::match(['get', 'post'], '/otpisvane/{prospect}', OutreachUnsubscribeController::class)->middleware('signed')->name('outreach.unsubscribe');
// Отписване от писмата след безплатната проверка на сайт (линк в писмото + one-click). Под otpisvane/, затова е без CSRF.
Route::match(['get', 'post'], '/otpisvane/proverka/{project}', SiteCheckUnsubscribeController::class)->whereNumber('project')->middleware('signed')->name('site-check.unsubscribe');
Route::get('/o/{prospect}/{link}', OutreachClickController::class)->middleware(['signed', 'throttle:60,1'])->name('outreach.click');

Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');
// Signed link from the admin header: shows design G (preview, noindex) to someone without an admin account for 30 days.
Route::get('/nov-dizain', function (\Illuminate\Http\Request $request) {
    $request->session()->put(\App\Support\Design::LINK_KEY, 'g');

    return redirect()->route('home');
})->middleware('signed')->name('design.link');
Route::get('/robots.txt', [PageController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [PageController::class, 'llms'])->name('llms');
Route::get('/llms-full.txt', [PageController::class, 'llmsFull'])->name('llms-full');
Route::get('/en/llms-full.txt', [PageController::class, 'llmsFull'])->name('en.llms-full');
// IndexNow: the key file that proves we own the site (public by design, the body is the key only).
Route::get('/{key}.txt', [PageController::class, 'indexNowKey'])->where('key', '[a-f0-9]{32}')->name('indexnow.key');

// Old URLs
Route::redirect('/about', '/za-nas', 301);
Route::redirect('/contact', '/kontakti', 301);

// Team login (no public registration: accounts are created with `php artisan creatium:make-admin` or by an admin)
Route::get('/login', [HomeController::class, 'showLoginForm'])->name('login');
Route::post('/login', [HomeController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::post('/logout', [HomeController::class, 'logout'])->name('logout');

// Admin panel
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('dnes', TodayController::class)->name('today');
    Route::get('dnes/tsel', [\App\Http\Controllers\Admin\FirstClientsController::class, 'edit'])->name('today.goal');
    Route::put('dnes/tsel', [\App\Http\Controllers\Admin\FirstClientsController::class, 'update'])->name('today.goal.update');
    Route::get('pomosht', \App\Http\Controllers\Admin\HelpController::class)->name('help');
    Route::get('tarsene', \App\Http\Controllers\Admin\SearchController::class)->name('search');
    Route::get('zdrave', \App\Http\Controllers\Admin\HealthController::class)->name('health');
    Route::get('statistika', \App\Http\Controllers\Admin\StatsController::class)->name('stats');
    Route::get('abonamenti', [\App\Http\Controllers\Admin\ClientController::class, 'index'])->name('clients.index');
    Route::post('abonamenti/{project}/paid', [\App\Http\Controllers\Admin\ClientController::class, 'paid'])->name('clients.paid');
    Route::post('abonamenti/{project}/check', [\App\Http\Controllers\Admin\ClientController::class, 'check'])->middleware('throttle:20,1')->name('clients.check');

    // Messages from the website contact form (stored as projects with source = website)
    Route::get('inquiries', [InquiryController::class, 'index'])->name('inquiries.index');
    Route::post('inquiries/read-all', [InquiryController::class, 'readAll'])->name('inquiries.read-all');
    Route::post('inquiries/{project}/read', [InquiryController::class, 'read'])->name('inquiries.read');
    Route::post('inquiries/{project}/unread', [InquiryController::class, 'unread'])->name('inquiries.unread');
    Route::post('inquiries/{project}/take', [InquiryController::class, 'take'])->name('inquiries.take');
    Route::get('proverki', [InquiryController::class, 'siteChecks'])->name('site-checks.index');

    // Emails to clients from templates (App\Support\ClientEmails)
    Route::get('emails', [ClientEmailController::class, 'index'])->name('client-emails.index');
    Route::get('emails/{template}', [ClientEmailController::class, 'create'])->name('client-emails.create');
    Route::post('emails/{template}/preview', [ClientEmailController::class, 'preview'])->name('client-emails.preview');
    Route::post('emails/{template}', [ClientEmailController::class, 'store'])->middleware('throttle:20,1')->name('client-emails.store');

    // Потенциални клиенти: бизнеси от Harvey и първо писмо до тях
    // Разговорите от чата на сайта
    Route::get('chats', [AdminChatController::class, 'index'])->name('chats.index');
    Route::get('chats/{chat}', [AdminChatController::class, 'show'])->name('chats.show');

    Route::get('reviews', [ReviewReplyController::class, 'index'])->name('reviews.index');
    Route::post('reviews', [ReviewReplyController::class, 'store'])->middleware('throttle:30,1')->name('reviews.store');
    Route::get('reviews/{reply}', [ReviewReplyController::class, 'show'])->name('reviews.show');
    Route::patch('reviews/{reply}', [ReviewReplyController::class, 'update'])->name('reviews.update');
    Route::get('outreach-search', [OutreachSearchController::class, 'index'])->name('outreach.search.index');
    Route::post('outreach-search', [OutreachSearchController::class, 'store'])->middleware('throttle:20,1')->name('outreach.search.store');
    Route::post('outreach-search/{search}/work', [OutreachSearchController::class, 'work'])->name('outreach.search.work');
    Route::post('outreach-search/reset', [OutreachSearchController::class, 'reset'])->name('outreach.search.reset');
    Route::get('outreach-security', [\App\Http\Controllers\Admin\OutreachSecurityController::class, 'index'])->name('outreach.security');
    Route::post('outreach-security/scan', [\App\Http\Controllers\Admin\OutreachSecurityController::class, 'scan'])->middleware('throttle:6,1')->name('outreach.security.scan');
    Route::get('outreach-queue', [OutreachQueueController::class, 'index'])->name('outreach.queue');
    Route::post('outreach-queue/approve-selected', [OutreachQueueController::class, 'approveSelected'])->middleware('throttle:10,1')->name('outreach.queue.approve-selected');
    Route::post('outreach-queue/{prospect}/draft', [OutreachQueueController::class, 'saveDraft'])->name('outreach.queue.draft');
    Route::post('outreach-queue/{prospect}/approve', [OutreachQueueController::class, 'approve'])->middleware('throttle:20,1')->name('outreach.queue.approve');
    Route::post('outreach-queue/{prospect}/skip', [OutreachQueueController::class, 'skip'])->name('outreach.queue.skip');
    Route::post('outreach-queue/{prospect}/route', [OutreachQueueController::class, 'reroute'])->name('outreach.queue.route');
    Route::get('outreach-messages', [\App\Http\Controllers\Admin\MessageTemplateController::class, 'index'])->name('messages.templates');
    Route::put('outreach-messages', [\App\Http\Controllers\Admin\MessageTemplateController::class, 'update'])->name('messages.templates.update');
    Route::get('outreach-messages/{type}/{id}', [\App\Http\Controllers\Admin\MessageTemplateController::class, 'panel'])->where('type', 'call|project')->whereNumber('id')->name('messages.panel');
    Route::post('outreach-messages/log', [\App\Http\Controllers\Admin\MessageTemplateController::class, 'log'])->middleware('throttle:60,1')->name('messages.log');
    // Сценарии и възражения (ADMIN-PLAN 2.4) и дежурство за новите запитвания (2.5)
    Route::get('scenarii', [\App\Http\Controllers\Admin\SalesScriptController::class, 'index'])->name('scripts');
    Route::put('scenarii', [\App\Http\Controllers\Admin\SalesScriptController::class, 'update'])->name('scripts.update');
    Route::put('scenarii/dezhurstvo', [\App\Http\Controllers\Admin\SalesScriptController::class, 'duty'])->name('scripts.duty');
    Route::get('outreach-autopilot', [OutreachAutopilotController::class, 'index'])->name('outreach.autopilot');
    Route::put('outreach-autopilot/cadence', [\App\Http\Controllers\Admin\OutreachCadenceController::class, 'settings'])->name('outreach.cadence.settings');
    Route::post('outreach/{prospect}/cadence/{step}', [\App\Http\Controllers\Admin\OutreachCadenceController::class, 'mark'])->whereIn('step', array_keys(\App\Support\Outreach\Cadence::STEPS))->name('outreach.cadence.mark');
    Route::post('outreach/{prospect}/cadence-call', [\App\Http\Controllers\Admin\OutreachCadenceController::class, 'call'])->name('outreach.cadence.call');
    Route::put('outreach-autopilot', [OutreachAutopilotController::class, 'update'])->name('outreach.autopilot.update');
    Route::post('outreach-autopilot/run', [OutreachAutopilotController::class, 'run'])->middleware('throttle:6,1')->name('outreach.autopilot.run');
    // Пълен автопилот за първите писма (по желание, FullAutopilot)
    Route::put('outreach-autopilot/pulen', [\App\Http\Controllers\Admin\OutreachFullAutopilotController::class, 'settings'])->name('outreach.autosend.settings');
    Route::post('outreach-autopilot/pulen/spri', [\App\Http\Controllers\Admin\OutreachFullAutopilotController::class, 'stop'])->middleware('throttle:10,1')->name('outreach.autosend.stop');
    Route::post('outreach-autopilot/pulen/vkluchi', [\App\Http\Controllers\Admin\OutreachFullAutopilotController::class, 'resume'])->middleware('throttle:10,1')->name('outreach.autosend.resume');
    Route::get('outreach-calls', [OutreachCallController::class, 'index'])->name('outreach.calls.index');
    Route::get('outreach-results', [\App\Http\Controllers\Admin\OutreachResultsController::class, 'index'])->name('outreach.results');
    Route::post('outreach-calls/import', [OutreachCallController::class, 'import'])->name('outreach.calls.import');
    Route::patch('outreach-calls/{call}', [OutreachCallController::class, 'update'])->name('outreach.calls.update');
    Route::post('outreach-calls/{call}/signal', [OutreachCallController::class, 'signal'])->middleware('throttle:60,1')->name('outreach.calls.signal');
    Route::get('outreach-calls/next', [OutreachCallController::class, 'next'])->name('outreach.calls.next');
    Route::get('outreach-calls/back', [OutreachCallController::class, 'back'])->name('outreach.calls.back');
    Route::post('outreach-calls/{call}/skip', [OutreachCallController::class, 'skip'])->name('outreach.calls.skip');
    Route::post('outreach-calls/{call}/lead', [OutreachCallController::class, 'toLead'])->name('outreach.calls.lead');
    Route::get('linkedin', [LinkedinController::class, 'index'])->name('linkedin.index');
    Route::post('linkedin', [LinkedinController::class, 'store'])->middleware('throttle:60,1')->name('linkedin.store');
    Route::post('linkedin/bulk', [LinkedinController::class, 'bulk'])->middleware('throttle:20,1')->name('linkedin.bulk');
    Route::patch('linkedin/{prospect}', [LinkedinController::class, 'update'])->name('linkedin.update');
    Route::delete('linkedin/{prospect}', [LinkedinController::class, 'destroy'])->name('linkedin.destroy');
    Route::post('linkedin/{prospect}/lead', [LinkedinController::class, 'toLead'])->name('linkedin.lead');
    // Възможности: обществени поръчки, партньори, свободна практика (нищо не се подава и праща автоматично)
    Route::get('opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
    Route::post('opportunities', [OpportunityController::class, 'store'])->middleware('throttle:60,1')->name('opportunities.store');
    Route::post('opportunities/refresh', [OpportunityController::class, 'refresh'])->middleware('throttle:3,1')->name('opportunities.refresh');
    Route::put('opportunities/links', [OpportunityController::class, 'links'])->name('opportunities.links');
    Route::get('opportunities/{opportunity}', [OpportunityController::class, 'show'])->name('opportunities.show');
    Route::patch('opportunities/{opportunity}', [OpportunityController::class, 'update'])->name('opportunities.update');
    Route::post('opportunities/{opportunity}/interesting', [OpportunityController::class, 'interesting'])->name('opportunities.interesting');
    Route::post('opportunities/{opportunity}/skip', [OpportunityController::class, 'skip'])->name('opportunities.skip');
    Route::post('opportunities/{opportunity}/take', [OpportunityController::class, 'take'])->name('opportunities.take');
    Route::post('opportunities/{opportunity}/note', [OpportunityController::class, 'note'])->name('opportunities.note');
    Route::post('opportunities/{opportunity}/project', [OpportunityController::class, 'toProject'])->name('opportunities.project');
    Route::get('outreach', [OutreachController::class, 'index'])->name('outreach.index');
    Route::post('outreach/import', [OutreachController::class, 'import'])->name('outreach.import');
    Route::post('outreach/import-server', [OutreachController::class, 'importServer'])->name('outreach.import-server');
    Route::post('outreach/check', [OutreachController::class, 'check'])->name('outreach.check');
    Route::post('outreach/send-selected', [OutreachController::class, 'sendSelected'])->middleware('throttle:10,1')->name('outreach.send-selected');
    Route::post('outreach/follow-up-all', [OutreachController::class, 'followUpAll'])->middleware('throttle:10,1')->name('outreach.follow-up-all');
    Route::post('outreach/{prospect}/follow-up', [OutreachController::class, 'followUp'])->middleware('throttle:20,1')->name('outreach.follow-up');
    Route::get('outreach/{prospect}', [OutreachController::class, 'compose'])->name('outreach.compose');
    Route::post('outreach/{prospect}/report', [OutreachController::class, 'report'])->middleware('throttle:10,1')->name('outreach.report.make');
    Route::post('outreach/{prospect}/preview', [OutreachController::class, 'preview'])->name('outreach.preview');
    Route::post('outreach/{prospect}/send', [OutreachController::class, 'send'])->middleware('throttle:20,1')->name('outreach.send');
    Route::patch('outreach/{prospect}', [OutreachController::class, 'update'])->name('outreach.update');
    Route::post('outreach/{prospect}/lead', [OutreachController::class, 'toLead'])->name('outreach.lead');

    Route::get('projects/badeshti', [ProjectController::class, 'future'])->name('projects.future');
    Route::get('projects/search', [ProjectController::class, 'search'])->name('projects.search');
    Route::get('projects/{project}/brif', [ProjectController::class, 'brief'])->whereNumber('project')->name('projects.brief');
    Route::patch('projects/{project}/pipeline', [ProjectController::class, 'pipeline'])->name('projects.pipeline');
    Route::post('projects/{project}/notes', [ProjectController::class, 'note'])->name('projects.notes');
    Route::post('projects/{project}/followup-stop', [ProjectController::class, 'stopFollowUps'])->name('projects.followup-stop');
    Route::resource('projects', ProjectController::class);
    Route::resource('categories', CategoryController::class);
    Route::resource('technologies', TechnologyController::class);

    // Site content: blog, page texts, SEO
    Route::get('blog/kalendar', [\App\Http\Controllers\Admin\PostCalendarController::class, 'index'])->name('posts.calendar');
    Route::patch('blog/kalendar/{post}', [\App\Http\Controllers\Admin\PostCalendarController::class, 'move'])->middleware('throttle:60,1')->name('posts.calendar.move');
    Route::post('posts/{post}/facebook', [PostController::class, 'facebook'])->middleware('throttle:10,1')->name('posts.facebook');
    Route::post('posts/{post}/linkedin', [PostController::class, 'linkedin'])->middleware('throttle:10,1')->name('posts.linkedin');
    Route::resource('posts', PostController::class)->except('show');
    Route::resource('post-categories', PostCategoryController::class)->except(['show', 'create']);
    Route::get('content', [ContentController::class, 'index'])->name('content.index');
    Route::get('content/{key}', [ContentController::class, 'edit'])->name('content.edit');
    Route::put('content/{key}', [ContentController::class, 'update'])->name('content.update');
    Route::delete('content/{key}', [ContentController::class, 'reset'])->name('content.reset');
    Route::get('seo', [SeoController::class, 'index'])->name('seo.index');
    // SEO инструменти: фиксираните адреси са преди seo/{page}, за да не се вземат за име на страница.
    Route::get('seo/statii', [\App\Http\Controllers\Admin\SeoPostsController::class, 'index'])->name('seo.posts');
    Route::get('seo/zdrave', [\App\Http\Controllers\Admin\SeoHealthController::class, 'index'])->name('seo.health');
    Route::post('seo/zdrave/proveri', [\App\Http\Controllers\Admin\SeoHealthController::class, 'run'])->middleware('throttle:3,10')->name('seo.health.run');
    Route::get('seo/klyuchovi-dumi', [\App\Http\Controllers\Admin\SeoKeywordController::class, 'index'])->name('seo.keywords');
    Route::post('seo/klyuchovi-dumi', [\App\Http\Controllers\Admin\SeoKeywordController::class, 'store'])->name('seo.keywords.store');
    Route::post('seo/klyuchovi-dumi/vnasyane', [\App\Http\Controllers\Admin\SeoKeywordController::class, 'import'])->middleware('throttle:20,1')->name('seo.keywords.import');
    Route::put('seo/klyuchovi-dumi/{keyword}', [\App\Http\Controllers\Admin\SeoKeywordController::class, 'update'])->name('seo.keywords.update');
    Route::delete('seo/klyuchovi-dumi/{keyword}', [\App\Http\Controllers\Admin\SeoKeywordController::class, 'destroy'])->name('seo.keywords.destroy');
    Route::post('seo/klyuchovi-dumi/{keyword}/pozitsii', [\App\Http\Controllers\Admin\SeoKeywordController::class, 'position'])->name('seo.keywords.position');
    Route::delete('seo/klyuchovi-dumi/{keyword}/pozitsii/{position}', [\App\Http\Controllers\Admin\SeoKeywordController::class, 'destroyPosition'])->name('seo.keywords.position.destroy');
    Route::get('seo/izsledvane', [\App\Http\Controllers\Admin\SeoStudyController::class, 'index'])->name('seo.study');
    Route::post('seo/izsledvane/obnovi', [\App\Http\Controllers\Admin\SeoStudyController::class, 'refresh'])->middleware('throttle:6,10')->name('seo.study.refresh');
    Route::get('seo/ai', [\App\Http\Controllers\Admin\SeoAiController::class, 'index'])->name('seo.ai');
    Route::post('seo/ai', [\App\Http\Controllers\Admin\SeoAiController::class, 'store'])->name('seo.ai.store');
    Route::delete('seo/ai/{check}', [\App\Http\Controllers\Admin\SeoAiController::class, 'destroy'])->name('seo.ai.destroy');
    Route::get('seo/{page}', [SeoController::class, 'edit'])->name('seo.edit');
    Route::put('seo/{page}', [SeoController::class, 'update'])->name('seo.update');
    Route::post('uploads/image', [UploadController::class, 'image'])->name('uploads.image');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class);
        Route::get('plans', [\App\Http\Controllers\Admin\PlanController::class, 'index'])->name('plans.index');
        Route::get('plans/{plan}/edit', [\App\Http\Controllers\Admin\PlanController::class, 'edit'])->name('plans.edit');
        Route::put('plans/{plan}', [\App\Http\Controllers\Admin\PlanController::class, 'update'])->name('plans.update');
        Route::controller(\App\Http\Controllers\Admin\FinanceController::class)->group(function () {
            Route::get('finance', 'index')->name('finance.index');
            Route::get('finance/clients', 'clients')->name('finance.clients');
            Route::post('finance/clients', 'storeClient')->name('finance.clients.store');
            Route::post('finance/clients/{client}/project', 'linkProject')->name('finance.clients.project');
            Route::post('finance/clients/{client}/subscriptions', 'storeSubscription')->name('finance.subscriptions.store');
            Route::post('finance/clients/{client}/payments', 'storePayment')->name('finance.payments.store');
            Route::post('finance/clients/{client}/bonus', 'bonus')->name('finance.bonus');
            Route::post('finance/subscriptions/{subscription}/end', 'endSubscription')->name('finance.subscriptions.end');
            Route::post('finance/payments/{payment}/receive', 'receive')->name('finance.payments.receive');
            Route::post('finance/payments/{payment}/refund', 'refund')->name('finance.payments.refund');
            Route::post('finance/expenses', 'storeExpense')->name('finance.expenses');
            Route::post('finance/funds', 'moveFund')->name('finance.funds');
            Route::post('finance/goals', 'goals')->name('finance.goals');
        });
        Route::get('first-ten', \App\Http\Controllers\Admin\FirstTenController::class)->name('first-ten');
        Route::get('company', [\App\Http\Controllers\Admin\CompanyController::class, 'edit'])->name('company.edit');
        Route::put('company', [\App\Http\Controllers\Admin\CompanyController::class, 'update'])->name('company.update');
    });
});
