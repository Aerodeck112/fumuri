<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Settings;

/**
 * Catalog: categorii, produse, optiuni, alergeni + reguli de comandare.
 */
final class Catalog
{
    /** Tipul categoriilor cu preparate vandute doar in campanii (Craciun, Revelion, Paste). */
    public const SEASONAL = 'seasonal';

    public const UNITS = [
        'bucata' => ['buc.', 'bucată'],
        'platou' => ['platou', 'platou'],
        'portie' => ['porție', 'porție'],
        'kg' => ['kg', 'kilogram'],
        'set' => ['set', 'set'],
    ];

    /** Aplica traducerile de continut pe un rand de produs/categorie. */
    public static function localize(array $row, string $entity, array $fields): array
    {
        if (I18n::locale() !== I18n::DEFAULT) {
            foreach ($fields as $f) {
                $row[$f] = I18n::content($entity, (int)$row['id'], $f, $row[$f] ?? null);
            }
        }
        return $row;
    }

    public static function product(array $p): array
    {
        if (!empty($p['category_id']) && isset($p['category_name'])) {
            $p['category_name'] = I18n::content('category', (int)$p['category_id'], 'name', (string)$p['category_name']);
        }
        return self::localize($p, 'product', ['name', 'short_description', 'description', 'ingredients', 'allergens_note', 'unit_label', 'seo_title', 'seo_description']);
    }

    public static function category(array $c): array
    {
        return self::localize($c, 'category', ['name', 'description', 'note']);
    }

    public static function categories(?string $kind = null): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS product_count
                FROM categories c WHERE c.is_active = 1' . ($kind ? ' AND c.kind = ?' : '') . ' ORDER BY c.sort, c.id';
        $rows = App::db()->all($sql, $kind ? [$kind] : []);
        return array_map([self::class, 'category'], array_values(array_filter($rows, static fn($c) => (int)$c['product_count'] > 0)));
    }

    public static function findCategory(string $slug): ?array
    {
        $c = App::db()->one('SELECT * FROM categories WHERE slug = ? AND is_active = 1', [$slug]);
        return $c ? self::category($c) : null;
    }

    /** Produse active, grupate pe categorie: [category_id => [products]] */
    public static function activeProductsByCategory(): array
    {
        $out = [];
        foreach (App::db()->all('SELECT * FROM products WHERE is_active = 1 ORDER BY sort, id') as $p) {
            $out[(int)$p['category_id']][] = self::product($p);
        }
        return $out;
    }

    public static function findBySlug(string $slug): ?array
    {
        $p = App::db()->one('SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.is_orderable AS category_orderable, c.kind AS category_kind
            FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1', [$slug]);
        return $p ? self::product($p) : null;
    }

    public static function find(int $id): ?array
    {
        $p = App::db()->one('SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.is_orderable AS category_orderable, c.kind AS category_kind
            FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id = ?', [$id]);
        return $p ? self::product($p) : null;
    }

    /** @return array<int,array> produse dupa ID (pentru cos) */
    public static function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $out = [];
        foreach (App::db()->all("SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.is_orderable AS category_orderable, c.kind AS category_kind
            FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE p.id IN ($in)", $ids) as $p) {
            $out[(int)$p['id']] = self::product($p);
        }
        return $out;
    }

    public static function featured(int $limit = 6): array
    {
        return array_map([self::class, 'product'], App::db()->all(
            'SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.is_featured = 1 AND p.image IS NOT NULL ORDER BY p.sort LIMIT ' . (int)$limit
        ));
    }

    /** Produse suplimentare (sosuri, garnituri) oferite in cos. */
    public static function extras(): array
    {
        return array_map([self::class, 'product'], App::db()->all(
            'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.is_extra = 1 AND p.is_orderable = 1 AND c.is_orderable = 1 AND c.is_active = 1 AND p.price_cents > 0
             ORDER BY c.sort, p.sort'
        ));
    }

    /** Grupuri de optiuni ale unui produs, cu optiunile active. */
    public static function optionGroups(int $productId): array
    {
        $groups = App::db()->all(
            'SELECT g.* FROM option_groups g JOIN product_option_groups pg ON pg.group_id = g.id
             WHERE pg.product_id = ? AND g.is_active = 1 ORDER BY pg.sort, g.sort, g.id',
            [$productId]
        );
        foreach ($groups as &$g) {
            $g['name'] = I18n::content('option_group', (int)$g['id'], 'name', $g['name']);
            $g['options'] = App::db()->all('SELECT * FROM options WHERE group_id = ? AND is_active = 1 ORDER BY sort, id', [(int)$g['id']]);
            foreach ($g['options'] as &$o) {
                $o['name'] = I18n::content('option', (int)$o['id'], 'name', $o['name']);
            }
        }
        return array_values(array_filter($groups, static fn($g) => $g['options']));
    }

    /** Produsul are optiuni de ales (se comanda din pagina produsului, nu cu adaugare rapida). */
    public static function hasOptions(int $productId): bool
    {
        static $ids = null;
        if ($ids === null) {
            $ids = array_flip(array_map('intval', App::db()->col(
                'SELECT DISTINCT pg.product_id FROM product_option_groups pg JOIN option_groups g ON g.id = pg.group_id AND g.is_active = 1
                 JOIN options o ON o.group_id = g.id AND o.is_active = 1'
            )));
        }
        return isset($ids[$productId]);
    }

    public static function allergens(int $productId): array
    {
        return array_map([self::class, 'allergen'], App::db()->all(
            'SELECT a.* FROM allergens a JOIN product_allergens pa ON pa.allergen_id = a.id WHERE pa.product_id = ? ORDER BY a.sort',
            [$productId]
        ));
    }

    /** Numele alergenului in limba curenta (cheile "allergen.<cod>"); fara traducere ramane numele din baza de date. */
    public static function allergen(array $a): array
    {
        $tr = I18n::label('allergen', (string)($a['code'] ?? ''));
        if ($tr !== '' && $tr !== (string)($a['code'] ?? '')) {
            $a['name'] = $tr;
        }
        return $a;
    }

    /** Eticheta de cantitate: "400 g", "330 ml", "2 persoane". */
    public static function sizeLabel(array $p): string
    {
        $parts = [];
        if (!empty($p['weight_grams'])) {
            $g = (int)$p['weight_grams'];
            $parts[] = $g >= 1000 && $g % 100 === 0 ? qty_fmt($g / 1000) . ' kg' : $g . ' g';
        }
        if (!empty($p['volume_ml'])) {
            $parts[] = (int)$p['volume_ml'] . ' ml';
        }
        return implode(' / ', $parts);
    }

    public static function servesLabel(array $p): string
    {
        $min = (int)($p['serves_min'] ?? 0);
        $max = (int)($p['serves_max'] ?? 0);
        if ($min <= 0) {
            return '';
        }
        if ($max > $min) {
            return t('product.serves_range', ['min' => $min, 'max' => $max]);
        }
        return $min === 1 ? t('product.serves_one') : t('product.serves', ['n' => $min]);
    }

    public static function unitLabel(array $p): string
    {
        if (($p['unit_label'] ?? '') !== '') {
            return (string)$p['unit_label'];
        }
        $type = isset(self::UNITS[$p['unit_type'] ?? '']) ? (string)$p['unit_type'] : 'bucata';
        return t('unit.' . $type);
    }

    /** Produsul poate fi vandut in principiu (activ, cu pret, categorie comandabila). */
    /** Produs dintr-o categorie sezoniera: se vinde doar intr-o campanie, nu apare in meniul zilnic. */
    public static function isSeasonal(array $p): bool
    {
        return ($p['category_kind'] ?? '') === self::SEASONAL;
    }

    /**
     * Desparte denumirea de precizarea din paranteza: "Doradă (400–600 g)" => ["Doradă", "400–600 g"].
     * @return array{0:string,1:string}
     */
    public static function nameParts(string $name): array
    {
        return preg_match('/^(.+?)\s*\(([^()]+)\)\s*$/u', $name, $m) ? [$m[1], $m[2]] : [$name, ''];
    }

    public static function sellable(array $p): bool
    {
        return (int)$p['is_active'] === 1 && (int)$p['is_orderable'] === 1 && (int)$p['price_cents'] > 0
            && (int)($p['category_orderable'] ?? 1) === 1;
    }

    public static function menuOrderingEnabled(): bool
    {
        return Settings::bool('shop.menu_ordering', false);
    }
}
