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
        $suffix = (string)Settings::get('seo.title_suffix', ' | FUMURI Târgu Mureș');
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
            'lat' => $s('geo_lat'), 'lng' => $s('geo_lng'), 'maps_url' => $s('maps_url'), 'description' => $s('description'),
            'hours' => is_array(Settings::get('business.hours')) ? Settings::get('business.hours') : [],
            'social' => array_values(array_filter([$s('facebook'), $s('instagram'), $s('tiktok')])),
        ];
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
            'acceptsReservations' => Reservations::enabled(),
        ];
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
        $e = [['/', date('Y-m-d'), '1.0'], ['/meniu', date('Y-m-d'), '0.9'], ['/contact', null, '0.5']];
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
            $e[] = ['/' . $c['slug'] . '/', substr((string)($c['updated_at'] ?: $c['created_at']), 0, 10), '0.9'];
        }
        foreach ($db->all("SELECT p.slug, COALESCE(p.updated_at, p.created_at) AS m FROM products p JOIN categories c ON c.id = p.category_id
                           WHERE p.is_active = 1 AND c.is_active = 1 AND c.kind = 'food' ORDER BY p.sort") as $p) {
            $e[] = ['/produs/' . $p['slug'], substr((string)$p['m'], 0, 10), '0.7'];
        }
        $seen = [];
        foreach (Campaigns::visible() as $c) {
            foreach (Campaigns::products((int)$c['id']) as $p) {
                if (Catalog::isSeasonal($p) && !isset($seen[$p['id']])) {
                    $seen[$p['id']] = true;
                    $e[] = ['/produs/' . $p['slug'], substr((string)($p['updated_at'] ?: $p['created_at']), 0, 10), '0.7'];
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
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach (self::sitemapEntries() as [$path, $mod, $prio]) {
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
}
