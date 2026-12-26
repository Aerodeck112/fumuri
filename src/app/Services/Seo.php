<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Settings;

/**
 * SEO: meta taguri, canonical, hreflang, Open Graph, date structurate (JSON-LD),
 * sitemap XML si feed de produse pentru Google Merchant Center.
 */
final class Seo
{
    /** Roboti ai asistentilor AI care cauta si citesc pagini pentru a raspunde utilizatorilor. */
    public const AI_SEARCH_BOTS = ['OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'Perplexity-User', 'Claude-SearchBot', 'Claude-User', 'MistralAI-User', 'DuckAssistBot'];
    /** Roboti care colecteaza pagini pentru antrenarea modelelor AI. */
    public const AI_TRAINING_BOTS = ['GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'Amazonbot', 'meta-externalagent', 'CCBot'];
    /** Politica pentru robotii AI: toti, doar cei de cautare, niciunul. */
    public const AI_ACCESS = ['all' => 'Permite tuturor asistenților AI', 'search' => 'Doar căutare și răspunsuri (fără antrenare)', 'none' => 'Blochează roboții AI'];

    /** @var array<int,array> blocuri JSON-LD adunate pe parcursul cererii */
    private static array $schema = [];

    public static function addSchema(array $data): void
    {
        self::$schema[] = ['@context' => 'https://schema.org'] + $data;
    }

    public static function schemaBlocks(): array
    {
        return self::$schema;
    }

    /** Titlul complet al paginii, cu sufixul configurat. */
    public static function title(?string $title): string
    {
        // Sufixul are traducere (in maghiara orasul este "Marosvásárhely"), cat timp textul in romana este cel implicit.
        $suffix = trim(ts('seo.title_suffix', ' | FUMURI Târgu Mureș'));
        $suffix = $suffix !== '' ? ' ' . $suffix : '';
        $title = trim((string)$title);
        if ($title === '') {
            return ts('seo.home_title', 'FUMURI');
        }
        return mb_strlen($title . $suffix) <= 68 && !str_contains($title, 'FUMURI') ? $title . $suffix : $title;
    }

    /** URL-uri alternative pentru limbile activate: [hreflang => url]. */
    public static function alternates(string $path): array
    {
        $out = [];
        $enabled = I18n::enabled();
        if (count($enabled) < 2) {
            return $out;
        }
        foreach ($enabled as $loc) {
            $out[I18n::HREFLANG[$loc]] = abs_url($path, [], $loc);
        }
        $out['x-default'] = abs_url($path, [], I18n::DEFAULT);
        return $out;
    }

    public static function business(): array
    {
        $s = static fn(string $k) => (string)Settings::get('business.' . $k, '');
        return [
            'name' => $s('name') ?: 'FUMURI', 'phone' => $s('phone'), 'email' => $s('email'), 'address' => $s('address'),
            'city' => $s('city'), 'county' => $s('county'), 'postal_code' => $s('postal_code'), 'country' => $s('country') ?: 'RO',
            'lat' => $s('geo_lat'), 'lng' => $s('geo_lng'), 'maps_url' => $s('maps_url'), 'description' => ts('business.description'),
            'hours' => is_array(Settings::get('business.hours')) ? Settings::get('business.hours') : [],
            'social' => array_values(array_filter(array_map([self::class, 'cleanProfileUrl'], [$s('facebook'), $s('instagram'), $s('tiktok')]))),
        ];
    }

    /** Adresa unui profil social fara parametrii de urmarire lipiti din greseala (fbclid, utm_*, locale...). */
    public static function cleanProfileUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return $url;
        }
        $base = (string)preg_replace('/[?#].*$/s', '', $url);
        $query = (string)parse_url($url, PHP_URL_QUERY);
        if ($query === '') {
            return $base;
        }
        parse_str($query, $q);
        // Raman doar parametrii care identifica profilul (ex. profile.php?id=...).
        $keep = array_intersect_key($q, ['id' => 1]);
        return $base . ($keep ? '?' . http_build_query($keep) : '');
    }

    /** Programul pe intervale de zile, in limba curenta: ["Luni–Duminică: 10:00–22:00"]. */
    public static function hoursLines(): array
    {
        $hours = self::business()['hours'];
        $days = I18n::list('days');
        $groups = [];
        foreach ([1, 2, 3, 4, 5, 6, 0] as $wd) {
            $h = $hours[$wd] ?? null;
            if (!$h) {
                continue;
            }
            $val = !empty($h['closed']) || empty($h['open']) || empty($h['close']) ? t('footer.closed') : $h['open'] . '–' . $h['close'];
            $last = count($groups) - 1;
            if ($last >= 0 && $groups[$last]['val'] === $val && $groups[$last]['prev'] === ($wd === 0 ? 6 : $wd - 1)) {
                $groups[$last]['to'] = $wd;
                $groups[$last]['prev'] = $wd;
            } else {
                $groups[] = ['from' => $wd, 'to' => $wd, 'prev' => $wd, 'val' => $val];
            }
        }
        $cap = static fn(string $d): string => mb_strtoupper(mb_substr($d, 0, 1)) . mb_substr($d, 1);
        return array_map(static fn($g) => $cap((string)($days[$g['from']] ?? '')) . ($g['to'] !== $g['from'] ? '–' . $cap((string)($days[$g['to']] ?? '')) : '') . ': ' . $g['val'], $groups);
    }

    /** Adresa pe un rand: "Piața Victoriei 36, 540052 Târgu Mureș". */
    public static function addressLine(): string
    {
        $b = self::business();
        return implode(', ', array_filter([$b['address'], trim($b['postal_code'] . ' ' . $b['city'])]));
    }

    /** JSON-LD Restaurant (LocalBusiness). Campurile necompletate nu sunt incluse. */
    public static function restaurantSchema(): array
    {
        $b = self::business();
        $data = [
            '@type' => 'Restaurant',
            '@id' => App::origin() . base_path() . '/#restaurant',
            'name' => $b['name'],
            'url' => abs_url('/'),
            'image' => App::origin() . upload_url((string)Settings::get('home.hero_image', 'site/smoker-pulpa.jpg')),
            'logo' => App::origin() . base_path() . '/assets/img/logo-light-bg.svg',
            'servesCuisine' => ['Barbecue', 'American', 'Smokehouse'],
            'priceRange' => '$$',
            'currenciesAccepted' => 'RON',
            'menu' => abs_url('/meniu'),
            'hasMenu' => abs_url('/meniu'),
            'acceptsReservations' => Reservations::enabled(),
        ];
        if ($b['city'] !== '') {
            $data['areaServed'] = ['@type' => 'City', 'name' => $b['city']];
        }
        $actions = [];
        if (Reservations::enabled()) {
            $actions[] = ['@type' => 'ReserveAction', 'target' => abs_url('/rezervari')];
        }
        if (Catalog::menuOrderingEnabled()) {
            $actions[] = ['@type' => 'OrderAction', 'target' => abs_url('/meniu')];
        } else {
            foreach (Campaigns::visible() as $c) {
                if (Campaigns::isOpen($c)) {
                    $actions[] = ['@type' => 'OrderAction', 'target' => abs_url('/' . $c['slug'] . '/')];
                    break;
                }
            }
        }
        if ($actions) {
            $data['potentialAction'] = $actions;
        }
        if ($b['description'] !== '') {
            $data['description'] = $b['description'];
        }
        if ($b['phone'] !== '') {
            $data['telephone'] = $b['phone'];
        }
        if ($b['email'] !== '') {
            $data['email'] = $b['email'];
        }
        $addr = array_filter([
            'streetAddress' => $b['address'], 'addressLocality' => $b['city'], 'addressRegion' => $b['county'],
            'postalCode' => $b['postal_code'], 'addressCountry' => $b['country'],
        ]);
        if ($addr) {
            $data['address'] = ['@type' => 'PostalAddress'] + $addr;
        }
        if (is_numeric($b['lat']) && is_numeric($b['lng'])) {
            $data['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$b['lat'], 'longitude' => (float)$b['lng']];
        }
        if ($b['maps_url'] !== '') {
            $data['hasMap'] = $b['maps_url'];
        }
        if ($b['social']) {
            $data['sameAs'] = $b['social'];
        }
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $spec = [];
        foreach ($b['hours'] as $wd => $h) {
            if (!empty($h['open']) && !empty($h['close']) && empty($h['closed']) && isset($days[(int)$wd])) {
                $spec[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $days[(int)$wd], 'opens' => $h['open'], 'closes' => $h['close']];
            }
        }
        if ($spec) {
            $data['openingHoursSpecification'] = $spec;
        }
        return $data;
    }

    public static function productSchema(array $p, string $url, bool $inStock): array
    {
        $data = [
            '@type' => 'Product',
            'name' => $p['name'],
            'url' => $url,
            'category' => $p['category_name'] ?? null,
            'brand' => ['@type' => 'Brand', 'name' => 'FUMURI'],
            'offers' => [
                '@type' => 'Offer',
                'url' => $url,
                'price' => number_format((int)$p['price_cents'] / 100, 2, '.', ''),
                'priceCurrency' => 'RON',
                'availability' => 'https://schema.org/' . ($inStock ? 'InStock' : 'OutOfStock'),
                'seller' => ['@id' => App::origin() . base_path() . '/#restaurant'],
            ],
        ];
        $desc = trim((string)($p['short_description'] ?: $p['ingredients']));
        if ($desc !== '') {
            $data['description'] = excerpt($desc, 300);
        }
        if (!empty($p['image'])) {
            $data['image'] = App::origin() . upload_url($p['image']);
        }
        if (!empty($p['sku'])) {
            $data['sku'] = $p['sku'];
        }
        if (!empty($p['weight_grams'])) {
            $data['weight'] = ['@type' => 'QuantitativeValue', 'value' => (int)$p['weight_grams'], 'unitCode' => 'GRM'];
        }
        return array_filter($data, static fn($v) => $v !== null);
    }

    /** @param array<int,array{0:string,1:string}> $items [nume, cale] */
    public static function breadcrumbs(array $items): array
    {
        $list = [];
        foreach ($items as $i => [$name, $path]) {
            $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => abs_url($path)];
        }
        return ['@type' => 'BreadcrumbList', 'itemListElement' => $list];
    }

    public static function faqSchema(array $faq): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(static fn($f) => [
                '@type' => 'Question', 'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
            ], $faq),
        ];
    }

    /** Lista tuturor URL-urilor publice indexabile: [path, lastmod, priority]. */
    public static function sitemapEntries(): array
    {
        $db = App::db();
        // Data ultimei modificari reale a meniului (nu data zilei: un lastmod care se schimba zilnic este ignorat de Google).
        $menuMod = substr((string)$db->val("SELECT MAX(COALESCE(p.updated_at, p.created_at)) FROM products p WHERE p.is_active = 1"), 0, 10) ?: null;
        $homeMod = max((string)$menuMod, substr((string)$db->val('SELECT MAX(COALESCE(updated_at, created_at)) FROM campaigns WHERE is_active = 1'), 0, 10)) ?: null;
        $e = [['/', $homeMod, '1.0', (string)Settings::get('home.hero_image', 'site/smoker-pulpa.jpg')], ['/meniu', $menuMod, '0.9'], ['/contact', null, '0.5']];
        foreach (\Fumuri\Controllers\BrandController::PAGES as $bk => [$bpath]) {
            if (\Fumuri\Controllers\BrandController::on($bk)) {
                $e[] = [$bpath, null, '0.6'];
            }
        }
        if (Catering::enabled()) {
            $e[] = ['/catering', null, '0.8'];
        }
        if (Club::enabled()) {
            $e[] = ['/club', null, '0.6'];
        }
        if (GiftCards::enabled()) {
            $e[] = ['/card-cadou', null, '0.6'];
        }
        if (Reservations::enabled()) {
            $e[] = ['/rezervari', null, '0.8'];
        }
        foreach (Campaigns::visible() as $c) {
            $e[] = ['/' . $c['slug'] . '/', substr((string)($c['updated_at'] ?: $c['created_at']), 0, 10), '0.9', (string)($c['hero_image'] ?? '')];
        }
        foreach ($db->all("SELECT p.slug, p.image, COALESCE(p.updated_at, p.created_at) AS m FROM products p JOIN categories c ON c.id = p.category_id
                           WHERE p.is_active = 1 AND c.is_active = 1 AND c.kind = 'food' ORDER BY p.sort") as $p) {
            $e[] = ['/produs/' . $p['slug'], substr((string)$p['m'], 0, 10), '0.7', (string)($p['image'] ?? '')];
        }
        $seen = [];
        foreach (Campaigns::visible() as $c) {
            foreach (Campaigns::products((int)$c['id']) as $p) {
                if (Catalog::isSeasonal($p) && !isset($seen[$p['id']])) {
                    $seen[$p['id']] = true;
                    $e[] = ['/produs/' . $p['slug'], substr((string)($p['updated_at'] ?: $p['created_at']), 0, 10), '0.7', (string)($p['image'] ?? '')];
                }
            }
        }
        foreach ($db->all('SELECT slug, COALESCE(updated_at, created_at) AS m FROM pages WHERE is_published = 1 ORDER BY sort') as $p) {
            $e[] = ['/' . $p['slug'], substr((string)$p['m'], 0, 10), '0.3'];
        }
        return $e;
    }

    public static function sitemapXml(): string
    {
        $locales = I18n::enabled();
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach (self::sitemapEntries() as $entry) {
            [$path, $mod, $prio] = $entry;
            $image = (string)($entry[3] ?? '');
            foreach ($locales as $loc) {
                $x .= "  <url>\n    <loc>" . e(abs_url($path, [], $loc)) . "</loc>\n";
                if ($mod) {
                    $x .= "    <lastmod>" . e($mod) . "</lastmod>\n";
                }
                if (count($locales) > 1) {
                    foreach ($locales as $alt) {
                        $x .= '    <xhtml:link rel="alternate" hreflang="' . I18n::HREFLANG[$alt] . '" href="' . e(abs_url($path, [], $alt)) . '"/>' . "\n";
                    }
                }
                if ($image !== '') {
                    $x .= '    <image:image><image:loc>' . e(App::origin() . upload_url($image)) . "</image:loc></image:image>\n";
                }
                $x .= "    <priority>" . $prio . "</priority>\n  </url>\n";
            }
        }
        return $x . '</urlset>' . "\n";
    }

    /** Feed RSS 2.0 pentru Google Merchant Center (produse comandabile, cu imagine). */
    public static function merchantFeed(): string
    {
        $rows = App::db()->all(
            "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.is_orderable = 1 AND c.is_orderable = 1 AND c.kind = 'food' AND p.price_cents > 0 AND p.image IS NOT NULL
             ORDER BY p.sort"
        );
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel>' . "\n"
            . '<title>FUMURI</title><link>' . e(abs_url('/')) . '</link><description>' . e((string)Settings::get('business.description', 'FUMURI')) . "</description>\n";
        foreach ($rows as $p) {
            $desc = trim((string)($p['short_description'] ?: $p['ingredients'] ?: $p['name']));
            $orderable = Catalog::menuOrderingEnabled() || Campaigns::openForProduct((int)$p['id']);
            $x .= '<item><g:id>' . (int)$p['id'] . '</g:id><g:title>' . e($p['name']) . '</g:title><g:description>' . e($desc) . '</g:description>'
                . '<g:link>' . e(abs_url('/produs/' . $p['slug'])) . '</g:link><g:image_link>' . e(App::origin() . upload_url($p['image'])) . '</g:image_link>'
                . '<g:availability>' . ($orderable ? 'in_stock' : 'out_of_stock') . '</g:availability><g:price>' . number_format((int)$p['price_cents'] / 100, 2, '.', '') . ' RON</g:price>'
                . '<g:brand>FUMURI</g:brand><g:condition>new</g:condition><g:identifier_exists>no</g:identifier_exists>'
                . '<g:product_type>' . e($p['category_name']) . '</g:product_type></item>' . "\n";
        }
        return $x . '</channel></rss>' . "\n";
    }
    // ------------------------------------------------------------ Asistenti AI

    public static function aiAccess(): string
    {
        $v = (string)Settings::get('seo.ai_access', 'all');
        return isset(self::AI_ACCESS[$v]) ? $v : 'all';
    }

    /** robots.txt: reguli comune + politica explicita pentru robotii asistentilor AI. */
    public static function robotsTxt(): string
    {
        $base = base_path();
        $rules = [];
        foreach (['/control', '/cos', '/comanda', '/plata/', '/api/', '/cron/', '/install/'] as $path) {
            $rules[] = 'Disallow: ' . $base . $path;
        }
        $rules[] = 'Allow: ' . $base . '/';
        $group = static fn(array $bots, array $body): array => array_merge(array_map(static fn($b) => 'User-agent: ' . $b, $bots), $body, ['']);
        $lines = $group(['*'], $rules);
        $access = self::aiAccess();
        $allowed = match ($access) {
            'all' => array_merge(self::AI_SEARCH_BOTS, self::AI_TRAINING_BOTS),
            'search' => self::AI_SEARCH_BOTS,
            default => [],
        };
        $blocked = array_values(array_diff(array_merge(self::AI_SEARCH_BOTS, self::AI_TRAINING_BOTS), $allowed));
        if ($allowed) {
            $lines[] = '# Asistenti AI: pot citi paginile publice (date de contact, program, meniu). Rezumat: ' . abs_url('/llms.txt', [], I18n::DEFAULT);
            $lines = array_merge($lines, $group($allowed, $rules));
        }
        if ($blocked) {
            $lines = array_merge($lines, $group($blocked, ['Disallow: ' . $base . '/']));
        }
        $lines[] = 'Sitemap: ' . abs_url('/sitemap.xml', [], I18n::DEFAULT);
        return implode("\n", $lines) . "\n";
    }

    /**
     * Intrebari frecvente despre restaurant, construite doar din datele salvate in Control Center
     * (adresa, program, meniu, module active). O intrebare fara date nu apare.
     *
     * @return array<int,array{q:string,a:string,link:?array{0:string,1:string}}>
     */
    public static function siteFaq(): array
    {
        $b = self::business();
        $faq = [];
        $address = self::addressLine();
        if ($b['address'] !== '' && $b['city'] !== '') {
            $faq[] = ['q' => t('faq.where_q'), 'a' => t('faq.where_a', ['address' => $address]), 'link' => $b['maps_url'] !== '' ? [t('order.map'), $b['maps_url']] : null];
        }
        $hours = self::hoursLines();
        if ($hours) {
            $faq[] = ['q' => t('faq.hours_q'), 'a' => implode('; ', $hours) . '.', 'link' => null];
        }
        $cats = array_column(Catalog::categories('food'), 'name');
        if ($cats) {
            $faq[] = ['q' => t('faq.food_q'), 'a' => t('faq.food_a', ['categories' => implode(', ', $cats)]), 'link' => [t('faq.food_link'), '/meniu']];
        }
        if (Catalog::menuOrderingEnabled()) {
            $faq[] = ['q' => t('faq.order_q'), 'a' => t('faq.order_menu_a'), 'link' => [t('nav.menu'), '/meniu']];
        } else {
            foreach (Campaigns::visible() as $c) {
                if (Campaigns::isOpen($c)) {
                    $a = $c['order_deadline']
                        ? t('faq.order_campaign_a', ['name' => $c['name'], 'date' => date_ro($c['order_deadline'], false, true)])
                        : t('faq.order_campaign_open_a', ['name' => $c['name']]);
                    $faq[] = ['q' => t('faq.order_q'), 'a' => $a, 'link' => [$c['name'], '/' . $c['slug'] . '/']];
                    break;
                }
            }
        }
        if ($b['phone'] !== '') {
            $faq[] = Reservations::enabled()
                ? ['q' => t('faq.reserve_q'), 'a' => t('faq.reserve_online_a', ['phone' => $b['phone']]), 'link' => [t('nav.reservations'), '/rezervari']]
                : ['q' => t('faq.reserve_q'), 'a' => t('faq.reserve_phone_a', ['phone' => $b['phone']]), 'link' => [t('nav.contact'), '/contact']];
        }
        if (Catering::enabled()) {
            $faq[] = ['q' => t('faq.catering_q'), 'a' => t('faq.catering_a'), 'link' => [t('nav.catering'), '/catering']];
        }
        if (App::db()->val("SELECT 1 FROM pages WHERE slug = 'alergeni' AND is_published = 1")) {
            $faq[] = ['q' => t('faq.allergens_q'), 'a' => t('faq.allergens_a'), 'link' => [t('product.allergens'), '/alergeni']];
        }
        return $faq;
    }

    /** Intrebarile frecvente ca date structurate (raspunsul include adresa paginii la care trimite). */
    public static function siteFaqSchema(array $faq): array
    {
        return self::faqSchema(array_map(static fn($f) => [
            'q' => $f['q'],
            'a' => $f['a'] . ($f['link'] ? ' ' . (preg_match('#^https?://#', $f['link'][1]) ? $f['link'][1] : abs_url($f['link'][1])) : ''),
        ], $faq));
    }

    /**
     * Rezumatul site-ului in text simplu (Markdown), pentru asistentii AI: /llms.txt si /llms-full.txt.
     * Contine numai date din Control Center; varianta completa adauga meniul cu preturi si gramaje.
     */
    public static function llmsTxt(bool $full = false): string
    {
        $b = self::business();
        $link = static fn(string $label, string $path): string => '[' . $label . '](' . abs_url($path) . ')';
        $out = ['# ' . self::title(null), ''];
        $summary = trim(ts('seo.home_description') ?: $b['description']);
        if ($summary !== '') {
            $out[] = '> ' . $summary;
            $out[] = '';
        }
        $out[] = '## ' . t('llms.facts');
        $out[] = '- ' . t('llms.name') . ': ' . $b['name'];
        $out[] = '- ' . t('llms.type') . ': ' . t('llms.type_value');
        if (self::addressLine() !== '') {
            $out[] = '- ' . t('llms.address') . ': ' . self::addressLine() . ($b['county'] !== '' ? ', ' . $b['county'] : '') . ', ' . t('llms.country');
        }
        if ($b['maps_url'] !== '') {
            $out[] = '- ' . t('order.map') . ': ' . $b['maps_url'];
        }
        if ($b['phone'] !== '') {
            $out[] = '- ' . t('contact.phone') . ': ' . $b['phone'];
        }
        if ($b['email'] !== '') {
            $out[] = '- ' . t('contact.email') . ': ' . $b['email'];
        }
        foreach (self::hoursLines() as $i => $line) {
            $out[] = '- ' . ($i === 0 ? t('footer.hours') . ': ' : '  ') . $line;
        }
        $out[] = '- ' . t('llms.site') . ': ' . abs_url('/');
        foreach ($b['social'] as $profile) {
            $out[] = '- ' . $profile;
        }
        $out[] = '';

        $out[] = '## ' . t('llms.pages');
        $cats = array_column(Catalog::categories('food'), 'name');
        $out[] = '- ' . $link(t('nav.menu'), '/meniu') . ': ' . t('llms.menu_note') . ($cats ? ' ' . implode(', ', $cats) . '.' : '');
        foreach (Campaigns::visible() as $c) {
            $note = [];
            if (Campaigns::isOpen($c) && $c['order_deadline']) {
                $note[] = t('llms.campaign_deadline', ['date' => date_ro($c['order_deadline'], false, true)]);
            }
            $days = Campaigns::pickupDays($c);
            if ($days) {
                $note[] = t('llms.campaign_pickup', ['from' => date_ro(reset($days), false, true), 'to' => date_ro(end($days), false, true)]);
            }
            $out[] = '- ' . $link($c['name'], '/' . $c['slug'] . '/') . ($note ? ': ' . implode('; ', $note) . '.' : '');
        }
        if (Reservations::enabled()) {
            $out[] = '- ' . $link(t('nav.reservations'), '/rezervari');
        }
        if (Catering::enabled()) {
            $out[] = '- ' . $link(t('nav.catering'), '/catering');
        }
        foreach (\Fumuri\Controllers\BrandController::PAGES as $bk => [$bpath, $bname]) {
            if (\Fumuri\Controllers\BrandController::on($bk)) {
                $out[] = '- ' . $link($bname, $bpath);
            }
        }
        $out[] = '- ' . $link(t('nav.contact'), '/contact');
        foreach (App::db()->all("SELECT * FROM pages WHERE is_published = 1 AND slug IN ('alergeni', 'livrare-si-ridicare') ORDER BY sort") as $pg) {
            $pg = Catalog::localize($pg, 'page', ['title']);
            $out[] = '- ' . $link((string)$pg['title'], '/' . $pg['slug']);
        }
        $out[] = '';

        $faq = self::siteFaq();
        if ($faq) {
            $out[] = '## ' . t('faq.title');
            foreach ($faq as $f) {
                $out[] = '### ' . $f['q'];
                $out[] = $f['a'] . ($f['link'] ? ' ' . (preg_match('#^https?://#', $f['link'][1]) ? $f['link'][1] : abs_url($f['link'][1])) : '');
                $out[] = '';
            }
        }

        if (!$full) {
            $out[] = '## ' . t('llms.more');
            $out[] = '- ' . $link(t('llms.full_menu'), '/llms-full.txt');
            $langs = [];
            foreach (I18n::enabled() as $loc) {
                $langs[] = '[' . I18n::SUPPORTED[$loc] . '](' . abs_url('/llms.txt', [], $loc) . ')';
            }
            if (count($langs) > 1) {
                $out[] = '- ' . t('llms.languages') . ': ' . implode(', ', $langs);
            }
            return str_replace("\u{00A0}", ' ', implode("\n", $out)) . "\n";
        }

        $out[] = '## ' . t('llms.full_menu');
        $out[] = t('llms.menu_intro', ['date' => date_ro(date('Y-m-d'), false, true)]);
        $out[] = '';
        $byCat = Catalog::activeProductsByCategory();
        $seasonal = [];
        foreach (Campaigns::visible() as $c) {
            foreach (Campaigns::products((int)$c['id']) as $p) {
                if (Catalog::isSeasonal($p)) {
                    $seasonal[(int)$p['id']] = $c;
                }
            }
        }
        foreach (Catalog::categories() as $cat) {
            $rows = [];
            foreach ($byCat[(int)$cat['id']] ?? [] as $p) {
                if ((int)$p['price_cents'] <= 0 || ($cat['kind'] === Catalog::SEASONAL && !isset($seasonal[(int)$p['id']]))) {
                    continue;
                }
                $bits = array_filter([Catalog::sizeLabel($p), money((int)$p['price_cents']) . ($p['unit_type'] === 'kg' ? ' / ' . Catalog::unitLabel($p) : '')]);
                $line = '- **' . $p['name'] . '** – ' . implode(', ', $bits) . '.';
                $desc = trim((string)($p['short_description'] ?: $p['ingredients']));
                if ($desc !== '') {
                    $line .= ' ' . rtrim(excerpt($desc, 220), '.') . '.';
                }
                if ((int)$p['allergens_confirmed'] === 1 && ($al = array_column(Catalog::allergens((int)$p['id']), 'name'))) {
                    $line .= ' ' . t('product.allergens') . ': ' . implode(', ', $al) . '.';
                }
                if (in_array($cat['kind'], ['food', Catalog::SEASONAL], true)) {
                    $line .= ' ' . abs_url('/produs/' . $p['slug']);
                }
                $rows[] = $line;
            }
            if ($rows) {
                $out[] = '### ' . $cat['name'] . ($cat['kind'] === Catalog::SEASONAL ? ' (' . t('llms.seasonal') . ')' : '');
                $out = array_merge($out, $rows, ['']);
            }
        }
        // Text simplu: spatiile nedespartitoare din preturi devin spatii obisnuite.
        return str_replace("\u{00A0}", ' ', implode("\n", $out)) . "\n";
    }

    // ------------------------------------------------------------ IndexNow

    public static function indexNowKey(): string
    {
        $key = (string)Settings::get('seo.indexnow_key', '');
        return preg_match('/^[a-f0-9]{32}$/', $key) ? $key : '';
    }

    /**
     * Anunta motoarele de cautare care folosesc IndexNow (Bing, Yandex, Seznam, Naver) ca paginile s-au schimbat.
     * Trimite toate adresele din harta site-ului. Google nu foloseste IndexNow: pentru el ramane Search Console.
     *
     * @return array{ok:bool,count:int,status:int,error:string}
     */
    public static function indexNowSubmit(): array
    {
        $key = self::indexNowKey();
        $origin = App::origin();
        $host = (string)parse_url($origin, PHP_URL_HOST);
        if ($key === '' || $host === '' || !function_exists('curl_init')) {
            return ['ok' => false, 'count' => 0, 'status' => 0, 'error' => 'config'];
        }
        $urls = [];
        foreach (self::sitemapEntries() as $entry) {
            foreach (I18n::enabled() as $loc) {
                $urls[] = abs_url($entry[0], [], $loc);
            }
        }
        $urls = array_slice(array_values(array_unique($urls)), 0, 10000);
        $ch = curl_init((string)(App::config('indexnow_endpoint') ?: 'https://api.indexnow.org/indexnow'));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
            CURLOPT_POSTFIELDS => (string)json_encode([
                'host' => $host, 'key' => $key, 'keyLocation' => $origin . base_path() . '/indexnow-' . $key . '.txt', 'urlList' => $urls,
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
        curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        $ok = $status === 200 || $status === 202;
        Settings::set('seo.indexnow_last', ['at' => now(), 'status' => $status, 'count' => count($urls)]);
        if (!$ok) {
            App::log('warning', 'IndexNow: raspuns ' . $status, ['error' => $error]);
        }
        return ['ok' => $ok, 'count' => count($urls), 'status' => $status, 'error' => $error];
    }
}
