<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\I18n;

/**
 * Campanii sezoniere (Craciun, Revelion). Se activeaza / dezactiveaza din
 * administrare, fara modificari de cod.
 */
final class Campaigns
{
    private const FIELDS = ['name', 'hero_kicker', 'hero_title', 'hero_subtitle', 'intro_title', 'intro_text', 'notice', 'delivery_info', 'faq', 'seo_title', 'seo_description'];
    private static ?array $visible = null;

    private static function localize(array $c): array
    {
        return Catalog::localize($c, 'campaign', self::FIELDS);
    }

    /** Campaniile vizibile public acum (active si in fereastra de vizibilitate). */
    public static function visible(): array
    {
        if (self::$visible !== null) {
            return self::$visible;
        }
        $now = now();
        $rows = App::db()->all(
            'SELECT * FROM campaigns WHERE is_active = 1 AND (visible_from IS NULL OR visible_from <= ?) AND (visible_until IS NULL OR visible_until >= ?) ORDER BY sort, id',
            [$now, $now]
        );
        return self::$visible = array_map([self::class, 'localize'], $rows);
    }

    public static function flush(): void
    {
        self::$visible = null;
    }

    public static function findVisibleBySlug(string $slug): ?array
    {
        foreach (self::visible() as $c) {
            if ($c['slug'] === $slug) {
                return $c;
            }
        }
        return null;
    }

    public static function findVisible(int $id): ?array
    {
        foreach (self::visible() as $c) {
            if ((int)$c['id'] === $id) {
                return $c;
            }
        }
        return null;
    }

    public static function find(int $id): ?array
    {
        $c = App::db()->one('SELECT * FROM campaigns WHERE id = ?', [$id]);
        return $c ? self::localize($c) : null;
    }

    /** Campania accepta comenzi: vizibila, inainte de termenul-limita, cu zile de ridicare ramase. */
    public static function isOpen(array $c): bool
    {
        if ((int)$c['is_active'] !== 1) {
            return false;
        }
        if ($c['order_deadline'] && strtotime($c['order_deadline']) < time()) {
            return false;
        }
        if ($c['pickup_until'] && $c['pickup_until'] < date('Y-m-d')) {
            return false;
        }
        return true;
    }

    /** Campanii deschise in care se gaseste produsul. */
    public static function openForProduct(int $productId): array
    {
        $ids = App::db()->col('SELECT campaign_id FROM campaign_products WHERE product_id = ?', [$productId]);
        $out = [];
        foreach (self::visible() as $c) {
            if (in_array((int)$c['id'], array_map('intval', $ids), true) && self::isOpen($c)) {
                $out[] = $c;
            }
        }
        return $out;
    }

    public static function hasProduct(int $campaignId, int $productId): bool
    {
        return (bool)App::db()->val('SELECT 1 FROM campaign_products WHERE campaign_id = ? AND product_id = ?', [$campaignId, $productId]);
    }

    /** Produsele active ale campaniei, cu stocul ramas (null = nelimitat). */
    public static function products(int $campaignId): array
    {
        $rows = App::db()->all(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.is_orderable AS category_orderable, c.kind AS category_kind, c.sort AS category_sort,
                    cp.stock_limit, cp.stock_sold, cp.is_highlight, cp.sort AS campaign_sort
             FROM campaign_products cp
             JOIN products p ON p.id = cp.product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE cp.campaign_id = ? AND p.is_active = 1
             ORDER BY cp.sort, p.sort',
            [$campaignId]
        );
        return array_map(static function ($p) {
            $p = Catalog::product($p);
            $p['remaining'] = self::remaining($p);
            return $p;
        }, $rows);
    }

    /** Stoc ramas pentru un produs de campanie: min(stoc campanie, stoc produs). null = nelimitat. */
    public static function remaining(array $p): ?float
    {
        $left = null;
        if (($p['stock_limit'] ?? null) !== null) {
            $left = max(0.0, (float)$p['stock_limit'] - (float)$p['stock_sold']);
        }
        if (($p['stock_mode'] ?? 'none') === 'tracked') {
            $left = $left === null ? max(0.0, (float)$p['stock_qty']) : min($left, max(0.0, (float)$p['stock_qty']));
        }
        return $left;
    }

    /** @return string[] zilele de ridicare ale campaniei (Y-m-d), incepand de azi */
    public static function pickupDays(array $c): array
    {
        if (!$c['pickup_from'] || !$c['pickup_until']) {
            return [];
        }
        $out = [];
        $d = max(strtotime($c['pickup_from']), strtotime(date('Y-m-d')));
        $end = strtotime($c['pickup_until']);
        $guard = 0;
        while ($d <= $end && $guard++ < 62) {
            $out[] = date('Y-m-d', $d);
            $d = strtotime('+1 day', $d);
        }
        return $out;
    }

    public static function faq(array $c): array
    {
        $f = json_decode((string)($c['faq'] ?? ''), true);
        return is_array($f) ? array_values(array_filter($f, static fn($x) => !empty($x['q']) && !empty($x['a']))) : [];
    }

    public static function gallery(array $c): array
    {
        $g = json_decode((string)($c['gallery'] ?? ''), true);
        return is_array($g) ? array_values(array_filter($g, 'is_string')) : [];
    }

    public static function themeLabel(string $theme): string
    {
        return ['christmas' => 'Crăciun', 'newyear' => 'Revelion', 'easter' => 'Paște', 'generic' => 'General'][$theme] ?? $theme;
    }

    public static function flushLocale(): void
    {
        I18n::flush();
        self::$visible = null;
    }
}
