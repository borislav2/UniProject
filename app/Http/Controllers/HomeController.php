<?php

namespace App\Http\Controllers;

use App\Mail\ConsultationBookedMail;
use App\Mail\NewLeadMail;
use App\Models\Category;
use App\Models\Post;
use App\Models\Project;
use App\Support\Booking;
use App\Support\LeadAttribution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class HomeController extends Controller
{
    public function index()
    {
        $content = app(\App\Support\Content::class);
        $data = [
            'hero' => $content->withDefaults('home_hero'),
            'problem' => $content->withDefaults('home_problem'),
            'process' => $content->withDefaults('home_process'),
            'contactBlock' => site('home_contact'),
            'trust' => $content->withDefaults('home_trust'),
            'demos' => site('demos') ?? [],
            'posts' => config('creatium.blog_enabled') ? Post::visible()->with('category')->latest('published_at')->take(3)->get() : collect(),
            'reviews' => config('creatium.google_reviews'),
            'contact' => config('creatium.contact'),
        ];

        // The redesign (concept G): the same data plus the packages for the price cards and the real projects.
        if (\App\Support\Design::is('g')) {
            $plans = $content->withDefaults('plans');

            // Real public projects come first in the projects grid, then every concept site.
            $projects = Project::with('category')->where('is_public', true)->where('status', 'Completed')->orderByDesc('end_date')->get();

            return view('g.home', $data + ['plans' => $plans, 'billing' => \App\Support\PlanBilling::config($plans), 'projects' => $projects]);
        }

        return view('home', $data);
    }

    public function contact()
    {
        return gview('contact', ['contact' => config('creatium.contact')]);
    }

    public function submitContact(Request $request)
    {
        // The one contact form of design G (third round, 16.11.2026) sends a hidden form=g and has its own fields.
        if ($request->input('form') === 'g') {
            return $this->submitGContact($request);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => ['required', 'string', 'max:25', 'regex:/^[0-9+()\-\s]{6,25}$/'],
            'email' => 'required|email|max:255',
            // Older pages sent the project status; the simple form (November 2026) sends interests instead.
            'service' => ['nullable', 'string', Rule::in(array_keys(config('creatium.contact_topics')))],
            'interests' => 'nullable|array',
            'interests.*' => ['string', Rule::in(array_keys(config('creatium.contact_interests')))],
            'message' => 'nullable|string|max:5000',
            // Design G only (fifth round): the optional monthly marketing budget.
            'budget' => ['nullable', 'string', Rule::in(array_keys((array) config('creatium.contact_budgets')))],
            'site_url' => 'nullable|string|max:255',
            'consultation' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if (! Booking::resolve($value)) {
                    $fail(__('Този час вече е зает. Моля, изберете друг.'));
                }
            }],
            'consent' => 'accepted',
            \App\Support\Turnstile::FIELD => \App\Support\Turnstile::rules(),
        ], \App\Support\Turnstile::messages() + [
            'name.required' => __('Моля, въведете вашето име.'),
            'phone.required' => __('Моля, въведете телефон, на който да ви се обадим.'),
            'phone.regex' => __('Моля, въведете валиден телефонен номер.'),
            'email.required' => __('Моля, въведете имейл.'),
            'email.email' => __('Моля, въведете валиден имейл.'),
            'service.in' => __('Моля, изберете статус от списъка.'),
            'interests.*.in' => __('Моля, изберете услуга от списъка.'),
            'budget.in' => __('Моля, изберете бюджет от списъка.'),
            'consent.accepted' => __('Моля, потвърдете, че сте запознати с Политиката за поверителност.'),
        ]);

        // Admin and the notification email are in Bulgarian, so the lead always stores the Bulgarian label.
        $service = self::serviceLabel($validated);

        return $this->storeLead($request, $validated, $service, self::leadDescription($validated, $service));
    }

    /**
     * The one contact form of design G: the business name or website and the email are required, everything else is optional (phone only when a call is booked).
     * Packages, directions and the budget are written in Bulgarian in the lead description for the admin and the team email.
     */
    private function submitGContact(Request $request)
    {
        $plans = \App\Support\GPlans::cards(app(\App\Support\Content::class)->withDefaults('plans', 'bg'));
        $subscription = \App\Support\Subscription\PlanCatalog::active();
        $subText = $subscription ? (array) site('subscription') : [];
        $validated = $request->validate(array_merge([
            'name' => 'nullable|string|max:255',
            'business_site' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => ['nullable', 'required_with:consultation', 'string', 'max:25', 'regex:/^[0-9+()\-\s]{6,25}$/'],
            'g_plans' => 'nullable|array',
            'g_plans.*' => ['string', Rule::in(array_map(fn ($card) => (string) $card['index'], $plans))],
            'g_directions' => 'nullable|array',
            'g_directions.*' => ['string', Rule::in(array_keys((array) config('creatium.contact_directions_g')))],
            'budget' => ['nullable', 'string', Rule::in(array_keys((array) config('creatium.contact_budgets_g')))],
            // The short form on the website service page (18.11.2026) adds an optional description of the project; the main G form has no message box.
            'message' => 'nullable|string|max:2000',
            'consultation' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if (! Booking::resolve($value)) {
                    $fail(__('Този час вече е зает. Моля, изберете друг.'));
                }
            }],
            'consent' => 'accepted',
            \App\Support\Turnstile::FIELD => \App\Support\Turnstile::rules(),
        ], $subscription ? [
            'email' => 'nullable|required_without:phone|email|max:255',
            'business_site' => 'nullable|string|max:255',
            'business_about' => 'required|string|max:200',
            'plan_slug' => ['nullable', 'string', Rule::in([...\App\Support\Subscription\PlanCatalog::plans()->pluck('slug')->all(), 'unsure'])],
            'billing_cycle' => 'nullable|in:monthly,yearly',
            'legacy_package' => ['nullable', Rule::in(['0', '1', '2'])],
        ] : []), \App\Support\Turnstile::messages() + [
            'business_site.required' => __('Моля, въведете името на бизнеса или уебсайта си.'),
            'phone.required_with' => __('Моля, въведете телефон, на който да ви се обадим в избрания час.'),
            'phone.regex' => __('Моля, въведете валиден телефонен номер.'),
            'email.required' => __('Моля, въведете имейл.'),
            'email.email' => __('Моля, въведете валиден имейл.'),
            'g_plans.*.in' => __('Моля, изберете пакет от списъка.'),
            'plan_slug.in' => __('Моля, изберете пакет от списъка.'),
            'email.required_without' => $subText['form_contact_error'] ?? '',
            'business_about.required' => $subText['form_about_error'] ?? '',
            'g_directions.*.in' => __('Моля, изберете направление от списъка.'),
            'budget.in' => __('Моля, изберете бюджет от списъка.'),
            'consent.accepted' => __('Моля, потвърдете, че сте запознати с Политиката за поверителност.'),
        ]);

        $chosenPlans = array_values(array_map(fn ($card) => \App\Support\GPlans::label($card), array_filter($plans, fn ($card) => in_array((string) $card['index'], $validated['g_plans'] ?? [], true))));
        $plan = null;
        if ($subscription) {
            $plan = \App\Support\Subscription\PlanCatalog::plans()->firstWhere('slug', $validated['plan_slug'] ?? null);
            $chosenPlans = $plan ? [$plan->name] : [];
        }
        $directionLabels = config('creatium.contact_directions_g');
        $directions = array_values(array_map(fn ($key) => $directionLabels[$key], array_intersect(array_keys($directionLabels), $validated['g_directions'] ?? [])));

        // A chosen package makes it an offer request like the quote form did, else the service is the chosen directions.
        $service = $chosenPlans ? 'Оферта за ' . implode(', ', $chosenPlans) : ($directions ? implode(', ', $directions) : 'Запитване от сайта');
        $business = trim((string) ($validated['business_site'] ?? ''));
        // Without a name the lead is called after the business.
        $validated['name'] = filled($validated['name'] ?? null) ? $validated['name'] : ($business !== '' ? $business : mb_substr((string) ($validated['business_about'] ?? ''), 0, 255));
        $lines = array_filter([
            $chosenPlans ? 'Интересува се от пакет ' . implode(', ', $chosenPlans) . '.' : '',
            $directions ? 'Интересува се от ' . implode(', ', $directions) . '.' : '',
            $business !== '' ? 'Бизнес или сайт ' . $business : '',
            ! empty($validated['budget']) ? 'Ориентировъчен месечен бюджет ' . config('creatium.contact_budgets_g')[$validated['budget']] : '',
        ], 'strlen');
        $message = trim((string) ($validated['message'] ?? ''));
        $description = $lines ? implode("\n", $lines) : 'Без съобщение. ' . $service . '.';
        if ($message !== '') {
            $description = $message . ($lines ? "\n\n" . implode("\n", $lines) : '');
        }

        if (! $subscription) {
            return $this->storeLead($request, $validated + ['site_url' => $business], mb_substr($service, 0, 255), $description);
        }

        $old = isset($validated['legacy_package']) ? collect(\App\Support\GPlans::cards(app(\App\Support\Content::class)->legacy('plans', 'bg')))->firstWhere('index', (int) $validated['legacy_package']) : null;
        $extra = array_filter([
            'С какво се занимава ' . $validated['business_about'],
            ($validated['plan_slug'] ?? '') === 'unsure' ? 'Не знае кой план да избере.' : '',
            $plan ? 'Плащане ' . (($validated['billing_cycle'] ?? 'monthly') === 'yearly' ? 'годишно' : 'месечно') : '',
            $old ? 'Дошъл от стара връзка за пакет ' . \App\Support\GPlans::label($old) : '',
        ]);

        return $this->storeLead($request, $validated + [
            'site_url' => $business,
            'success_text' => $subText['form_success'],
            'error_text' => $subText['form_error'],
            'columns' => [
                'plan_slug' => $plan?->slug,
                'billing_cycle' => $plan ? ($validated['billing_cycle'] ?? 'monthly') : null,
                'price_catalog' => '2027',
            ],
        ], mb_substr($service, 0, 255), implode("\n", $extra) . "\n" . $description);
    }

    /** The lead from a validated contact form: honeypot, the Project, the team email, Telegram and the booking confirmation. */
    private function storeLead(Request $request, array $validated, string $service, string $description)
    {
        $consultationAt = Booking::resolve($validated['consultation'] ?? null);
        $success = $consultationAt
            ? __('Получихме запитването ви. Ще ви се обадим на :time за разговора.', ['time' => Booking::label($consultationAt)])
            : (filled($validated['phone'] ?? null)
                ? __('Получихме запитването ви. Ще ви се обадим до един работен ден.')
                : __('Получихме запитването ви. Ще ви отговорим до един работен ден.'));

        $success = $validated['success_text'] ?? $success;

        // Honeypot: real visitors never fill this hidden field.
        if ($request->filled('website')) {
            return back()->with('success', $success);
        }

        $leadCategory = Category::firstOrCreate(
            ['name' => 'Ново запитване'],
            ['description' => 'Автоматично създадени запитвания от сайта, изчакващи категоризация']
        );

        $attribution = $request->session()->get(LeadAttribution::SESSION_KEY);

        $email = filled($validated['email'] ?? null) ? mb_strtolower($validated['email']) : null;
        // A second send of the same form within two minutes is the same enquiry (double click, resubmitted page).
        if (isset($validated['columns']) && Project::where('source', 'website')->where('description', $description)->where('client_email', $email)
            ->where('client_phone', filled($validated['phone'] ?? null) ? $validated['phone'] : null)->where('created_at', '>=', now()->subMinutes(2))->exists()) {
            return back()->with('success', $success);
        }

        $attributes = [
            'name' => 'Запитване от ' . $validated['name'],
            'description' => $description,
            'website_url' => self::siteUrl($validated['site_url'] ?? null),
            'start_date' => now()->toDateString(),
            'status' => 'Planning',
            'manager' => 'Неразпределен',
            'category_id' => $leadCategory->id,
            'client_phone' => filled($validated['phone'] ?? null) ? $validated['phone'] : null,
            'client_email' => $email,
            'service' => $service,
            'consultation_at' => $consultationAt,
            'locale' => app()->getLocale(),
            'source' => 'website',
            'lead_channel' => LeadAttribution::channel($attribution),
            'utm_source' => $attribution['utm_source'] ?? null,
            'utm_medium' => $attribution['utm_medium'] ?? null,
            'utm_campaign' => $attribution['utm_campaign'] ?? null,
            'utm_content' => $attribution['utm_content'] ?? null,
            'referrer' => $attribution['referrer'] ?? null,
        ] + ($validated['columns'] ?? []);

        try {
            $lead = Project::create($attributes);
        } catch (\Illuminate\Database\QueryException $e) {
            if (! isset($validated['error_text'])) {
                throw $e;
            }
            Log::error('Lead was not saved: ' . $e->getCode());

            return back()->withInput()->with('lead_error', $validated['error_text']);
        }

        try {
            Mail::to(config('creatium.notify_email'))->send(new NewLeadMail($lead));
            $lead->forceFill(['email_sent_at' => now()])->save();
        } catch (\Throwable $e) {
            Log::error('Lead notification email failed: ' . $e->getMessage(), ['project_id' => $lead->id]);
        }
        \App\Support\Notify\Telegram::newLead($lead);

        if ($consultationAt && $lead->client_email) {
            try {
                Mail::to($lead->client_email)->send(new ConsultationBookedMail($lead));
            } catch (\Throwable $e) {
                Log::error('Consultation confirmation email failed: ' . $e->getMessage(), ['project_id' => $lead->id]);
            }
        }

        return back()
            ->with('success', $success)
            ->with('lead_created', true)
            ->with('lead_service', $service)
            ->with('lead_plan', array_filter($validated['columns'] ?? []));
    }

    /**
     * The lead's service in Bulgarian and without colons: the chosen interests joined with commas,
     * else the project status an older page sent, else „Запитване от сайта“.
     */
    public static function serviceLabel(array $data): string
    {
        $interests = self::interestLabels($data);
        if ($interests) {
            return mb_substr(implode(', ', $interests), 0, 255);
        }

        return isset($data['service']) ? config('creatium.contact_topics')[$data['service']] : 'Запитване от сайта';
    }

    /** @return list<string> the Bulgarian labels of the chosen interests */
    private static function interestLabels(array $data): array
    {
        $labels = config('creatium.contact_interests');

        return array_values(array_map(fn ($key) => $labels[$key], array_unique($data['interests'] ?? [])));
    }

    /**
     * The message plus the answers in plain Bulgarian sentences for the admin and the team email.
     */
    private static function leadDescription(array $data, string $service): string
    {
        $interests = self::interestLabels($data);
        $site = trim((string) ($data['site_url'] ?? ''));
        $lines = array_filter([
            $interests ? 'Интересува се от ' . implode(', ', $interests) . '.' : '',
            $site !== '' ? 'Сегашен сайт ' . $site : '',
            ! empty($data['budget']) ? 'Месечен маркетингов бюджет: ' . config('creatium.contact_budgets')[$data['budget']] : '',
        ], 'strlen');
        $lines = implode("\n", $lines);
        $message = trim((string) ($data['message'] ?? ''));

        if ($message === '' && $lines === '') {
            return 'Без съобщение. ' . $service . '.';
        }

        return trim($message . ($message !== '' && $lines !== '' ? "\n\n" : '') . $lines);
    }

    /** „vashiyatsait.bg“ → https://vashiyatsait.bg; anything that is not a web address is left out. */
    public static function siteUrl(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (! preg_match('#^https?://#i', $value)) {
            $value = 'https://' . ltrim($value, '/');
        }

        return filter_var($value, FILTER_VALIDATE_URL) && str_contains((string) parse_url($value, PHP_URL_HOST), '.') ? mb_substr($value, 0, 255) : null;
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('admin.today'));
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => 'Грешен имейл или парола.',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
