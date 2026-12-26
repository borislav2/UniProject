<?php

namespace App\Support\Outreach;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Търси бизнеси по град и вид. С SERPER_API_KEY: в Google Maps през serper.dev (почти всички бизнеси, повечето със сайт).
 * Без ключ: в OpenStreetMap (Overpass API, безплатно, но малко бизнеси имат записан сайт).
 * И от двата източника се взимат само бизнеси със сайт.
 */
class BusinessSearch
{
    /**
     * Център и радиус в км: всички 28 областни центъра и по-малките градове в цяла България (17.12.2026, режим „без сайт“).
     * Радиусът на Русе е малък, за да не хваща Гюргево. Единственият източник: Markets и автопилотът го ползват оттук.
     */
    public const CITIES = [
        'София' => [42.6977, 23.3219, 12],
        'Пловдив' => [42.1354, 24.7453, 8],
        'Варна' => [43.2141, 27.9147, 9],
        'Бургас' => [42.5048, 27.4626, 8],
        'Велико Търново' => [43.0757, 25.6172, 6],
        'Русе' => [43.8356, 25.9657, 5],
        'Стара Загора' => [42.4258, 25.6345, 6],
        'Плевен' => [43.4170, 24.6067, 6],
        'Благоевград' => [42.0209, 23.0943, 5],
        'Шумен' => [43.2706, 26.9361, 5],
        // Останалите областни центрове.
        'Видин' => [43.9900, 22.8725, 5],
        'Враца' => [43.2100, 23.5528, 5],
        'Габрово' => [42.8742, 25.3187, 5],
        'Добрич' => [43.5726, 27.8273, 6],
        'Кърджали' => [41.6500, 25.3667, 5],
        'Кюстендил' => [42.2839, 22.6911, 5],
        'Ловеч' => [43.1370, 24.7139, 5],
        'Монтана' => [43.4085, 23.2257, 5],
        'Пазарджик' => [42.1928, 24.3336, 6],
        'Перник' => [42.6052, 23.0378, 5],
        'Разград' => [43.5333, 26.5167, 5],
        'Силистра' => [44.1167, 27.2667, 5],
        'Сливен' => [42.6817, 26.3229, 6],
        'Смолян' => [41.5774, 24.7011, 5],
        'Търговище' => [43.2500, 26.5667, 5],
        'Хасково' => [41.9344, 25.5556, 6],
        'Ямбол' => [42.4842, 26.5035, 6],
        // По-малки градове (радиус 4 до 6 км, за да не се хващат съседни градове).
        'Казанлък' => [42.6194, 25.3930, 5],
        'Сандански' => [41.5667, 23.2833, 5],
        'Асеновград' => [42.0083, 24.8750, 5],
        'Троян' => [42.8886, 24.7181, 5],
        'Самоков' => [42.3371, 23.5546, 5],
        'Карлово' => [42.6364, 24.8083, 5],
        'Несебър' => [42.6594, 27.7355, 5],
        'Свищов' => [43.6186, 25.3500, 5],
        'Петрич' => [41.3972, 23.2108, 5],
        'Гоце Делчев' => [41.5711, 23.7242, 5],
        'Велинград' => [42.0275, 23.9917, 5],
        'Пещера' => [42.0289, 24.2903, 4],
        'Панагюрище' => [42.5000, 24.1833, 4],
        'Ботевград' => [42.9053, 23.7889, 4],
        'Дупница' => [42.2667, 23.1167, 5],
        'Горна Оряховица' => [43.1267, 25.6989, 4],
        'Севлиево' => [43.0233, 25.1083, 4],
        'Нова Загора' => [42.4833, 25.8000, 5],
        'Раднево' => [42.2833, 25.9333, 4],
        'Харманли' => [41.9333, 25.9000, 4],
        'Свиленград' => [41.7667, 26.2000, 4],
        'Попово' => [43.3500, 26.2333, 4],
        'Нови пазар' => [43.3500, 27.2000, 4],
        'Балчик' => [43.4083, 28.1633, 4],
        'Каварна' => [43.4358, 28.3358, 4],
        'Поморие' => [42.5539, 27.6244, 4],
        'Созопол' => [42.4180, 27.6958, 4],
        'Приморско' => [42.2667, 27.7500, 4],
        'Червен бряг' => [43.2750, 24.0917, 4],
        'Лом' => [43.8167, 23.2333, 4],
        'Козлодуй' => [43.7833, 23.7333, 4],
        'Мездра' => [43.1500, 23.7167, 4],
        'Луковит' => [43.2000, 24.1667, 4],
        'Елена' => [42.9333, 25.8750, 4],
        'Трявна' => [42.8667, 25.4833, 4],
        'Банско' => [41.8383, 23.4889, 4],
        'Разлог' => [41.8833, 23.4667, 4],
        'Чепеларе' => [41.7167, 24.6833, 4],
        'Димитровград' => [42.0500, 25.6000, 5],
        'Айтос' => [42.7000, 27.2500, 4],
        'Етрополе' => [42.8217, 24.0083, 4],
        'Бяла Слатина' => [43.4667, 23.9333, 4],
        'Тетевен' => [42.9167, 24.2667, 4],
        'Девин' => [41.7439, 24.4005, 4],
        'Златоград' => [41.3833, 25.1000, 4],
        'Тутракан' => [44.0500, 26.6167, 4],
        'Провадия' => [43.1833, 27.4333, 4],
        'Хисаря' => [42.5000, 24.7167, 4],
        'Първомай' => [42.1000, 25.2333, 4],
        'Омуртаг' => [43.1000, 26.4167, 4],
    ];

    /** Вид бизнес => етикет, таговете в OpenStreetMap и думата за търсене в Google Maps. */
    public const CATEGORIES = [
        'restaurant' => ['label' => 'Ресторанти', 'tags' => ['amenity=restaurant'], 'query' => 'ресторант'],
        'cafe' => ['label' => 'Кафенета и барове', 'tags' => ['amenity=cafe', 'amenity=bar'], 'query' => 'кафе бар'],
        'hotel' => ['label' => 'Хотели и къщи за гости', 'tags' => ['tourism=hotel', 'tourism=guest_house'], 'query' => 'хотел'],
        'beauty' => ['label' => 'Козметични салони', 'tags' => ['shop=beauty'], 'query' => 'козметичен салон'],
        'hairdresser' => ['label' => 'Фризьори', 'tags' => ['shop=hairdresser'], 'query' => 'фризьорски салон'],
        'dentist' => ['label' => 'Зъболекари', 'tags' => ['amenity=dentist', 'healthcare=dentist'], 'query' => 'зъболекар'],
        'physiotherapy' => ['label' => 'Физиотерапия', 'tags' => ['healthcare=physiotherapist'], 'query' => 'физиотерапия'],
        'veterinary' => ['label' => 'Ветеринари', 'tags' => ['amenity=veterinary'], 'query' => 'ветеринарна клиника'],
        'car_repair' => ['label' => 'Автосервизи', 'tags' => ['shop=car_repair'], 'query' => 'автосервиз'],
        'fitness' => ['label' => 'Фитнес зали', 'tags' => ['leisure=fitness_centre'], 'query' => 'фитнес зала'],
        'builder' => ['label' => 'Строители и ремонти', 'tags' => ['craft=builder', 'office=construction_company', 'craft=roofer'], 'query' => 'строителна фирма'],
        'lawyer' => ['label' => 'Адвокати', 'tags' => ['office=lawyer'], 'query' => 'адвокат'],
        'accountant' => ['label' => 'Счетоводители', 'tags' => ['office=accountant'], 'query' => 'счетоводна кантора'],
        // Партньори, не клиенти: агенции, на които можем да работим под тяхното име (бял етикет). Стават възможности от вид „партньор“.
        'agency' => ['label' => 'Дигитални и маркетинг агенции', 'tags' => ['office=advertising_agency', 'office=marketing'], 'query' => 'дигитална маркетинг агенция', 'partner' => true],
        'web_agency' => ['label' => 'Уеб агенции', 'tags' => ['office=web_design'], 'query' => 'уеб агенция', 'partner' => true],
    ];

    /** Видовете, които са агенции партньори (не клиенти). @return list<string> */
    public static function partnerCategories(): array
    {
        return array_keys(array_filter(self::CATEGORIES, fn ($c) => ! empty($c['partner'])));
    }

    public const ENDPOINTS = [
        'https://overpass-api.de/api/interpreter',
        'https://overpass.kumi.systems/api/interpreter',
        'https://overpass.private.coffee/api/interpreter',
    ];

    private const LIMIT = 400;

    /** Страници от Google Maps на едно търсене (по около 20 бизнеса, всяка струва кредит в Serper). */
    private const SERPER_PAGES = 3;

    /** Колко страници от Google Maps (кредити в Serper) взе последното търсене от този обект. */
    public int $lastPages = 0;

    public static function usesGoogle(): bool
    {
        return filled(config('services.serper.key'));
    }

    /**
     * @return list<array{external_id: string, name: string, website: ?string, phone: ?string, email: ?string, city: ?string}>
     */
    public function find(string $city, string $category, string $market = Markets::DEFAULT, bool $withoutSite = false): array
    {
        $this->lastPages = 0;
        if (self::usesGoogle()) {
            return $this->findOnGoogle($city, $category, $market, $withoutSite);
        }

        [$lat, $lng, $km] = Markets::cities($market)[$city] ?? throw new RuntimeException("Непознат град: $city");
        $tags = self::CATEGORIES[$category]['tags'] ?? throw new RuntimeException("Непознат вид бизнес: $category");

        $around = 'around:' . ($km * 1000) . ",$lat,$lng";
        $clauses = implode('', array_map(function ($tag) use ($around, $withoutSite) {
            [$key, $value] = explode('=', $tag);

            // Обикновено само бизнеси със записан сайт: без сайт няма откъде да се намери имейл.
            // Режим „без сайт“: сайтът не се изисква, но се иска телефон (за обаждане).
            $need = $withoutSite ? '[~"^(phone|contact:phone|contact:mobile)$"~"."]' : '[~"^(website|contact:website|url)$"~"."]';

            return "nwr[\"$key\"=\"$value\"]{$need}($around);";
        }, $tags));
        $query = "[out:json][timeout:50];($clauses);out center tags " . self::LIMIT . ';';

        $elements = $this->query($query);

        $businesses = [];
        foreach ($elements as $element) {
            $t = $element['tags'] ?? [];
            $name = trim((string) ($t['name'] ?? $t['name:bg'] ?? $t['name:en'] ?? ''));
            $website = self::website($t['website'] ?? $t['contact:website'] ?? $t['url'] ?? null);
            if ($name === '' || (! $website && ! $withoutSite) || ! isset($element['type'], $element['id'])) {
                continue;
            }
            $businesses[] = [
                'external_id' => 'osm:' . $element['type'] . '/' . $element['id'],
                'name' => mb_substr($name, 0, 255),
                'website' => $website,
                'phone' => self::first($t['phone'] ?? $t['contact:phone'] ?? $t['contact:mobile'] ?? null, 100),
                'email' => self::first($t['email'] ?? $t['contact:email'] ?? null, 255),
                'city' => self::first($t['addr:city'] ?? null, 255) ?: $city,
            ] + BusinessEnrichment::fromOsmTags($t);
        }

        return $businesses;
    }

    /**
     * Google Maps през serper.dev: „ресторант Пловдив“ (за други пазари на езика им: „dentist Manchester“, „tandarts Utrecht“),
     * с gl и hl на пазара, до три страници резултати.
     */
    private function findOnGoogle(string $city, string $category, string $market, bool $withoutSite = false): array
    {
        $query = (Markets::query($market, $category) ?? throw new RuntimeException("Непознат вид бизнес: $category")) . ' ' . $city;
        isset(Markets::cities($market)[$city]) || throw new RuntimeException("Непознат град: $city");
        $locale = Markets::serper($market);

        $businesses = [];
        for ($page = 1; $page <= self::SERPER_PAGES; $page++) {
            try {
                $this->lastPages++;
                $response = Http::withHeaders(['X-API-KEY' => config('services.serper.key')])
                    ->acceptJson()
                    ->connectTimeout(10)
                    ->timeout(30)
                    ->post('https://google.serper.dev/places', ['q' => $query, 'gl' => $locale['gl'], 'hl' => $locale['hl'], 'page' => $page]);
            } catch (ConnectionException) {
                throw new RuntimeException('Google Maps (Serper) не отговаря в момента. Опитайте пак след малко.');
            }
            if (in_array($response->status(), [401, 403], true)) {
                throw new RuntimeException('Ключът за Serper (SERPER_API_KEY) не е валиден или кредитите са свършили.');
            }
            if (! $response->successful()) {
                throw new RuntimeException('Google Maps (Serper) върна грешка (код ' . $response->status() . ').');
            }

            $places = $response->json('places');
            if (! is_array($places) || $places === []) {
                break;
            }
            foreach ($places as $place) {
                $name = trim((string) ($place['title'] ?? ''));
                $id = $place['cid'] ?? $place['placeId'] ?? null;
                $website = self::website($place['website'] ?? null);
                if ($name === '' || ! $id || (! $website && ! $withoutSite)) {
                    continue;
                }
                $businesses['g:' . $id] = [
                    'external_id' => 'g:' . $id,
                    'name' => mb_substr($name, 0, 255),
                    'website' => $website,
                    'phone' => self::first($place['phoneNumber'] ?? null, 100),
                    'email' => null,
                    'city' => $city,
                ] + BusinessEnrichment::fromPlace($place);
            }
            if (count($places) < 10) {
                break;
            }
        }

        return array_values($businesses);
    }

    /** Пита публичните Overpass сървъри един след друг, защото често са претоварени. */
    private function query(string $query): array
    {
        $last = 'няма отговор';
        foreach (self::ENDPOINTS as $endpoint) {
            try {
                $response = Http::asForm()
                    ->withUserAgent('CreatiumLab/1.0 (+https://creatiumlab.com)')
                    ->connectTimeout(10)
                    ->timeout(55)
                    ->post($endpoint, ['data' => $query]);
            } catch (ConnectionException $e) {
                $last = 'няма връзка';
                continue;
            }
            if ($response->successful() && is_array($response->json('elements'))) {
                return $response->json('elements');
            }
            $last = 'код ' . $response->status();
        }

        throw new RuntimeException("Картата (OpenStreetMap) не отговаря в момента ($last). Опитайте пак след няколко минути.");
    }

    private static function website(?string $value): ?string
    {
        $value = self::first($value, 255);
        if (! $value) {
            return null;
        }
        if (! preg_match('#^https?://#i', $value)) {
            $value = 'https://' . ltrim($value, '/');
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    /** Първата стойност от „a; b“ (в картата понякога има няколко). */
    private static function first(?string $value, int $max): ?string
    {
        $value = trim(explode(';', (string) $value)[0]);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
