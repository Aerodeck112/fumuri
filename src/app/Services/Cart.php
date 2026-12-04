<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\Session;

/**
 * Cos de cumparaturi pastrat in sesiune. In sesiune stau doar ID-uri si cantitati;
 * preturile se citesc mereu din baza de date la calcul.
 *
 * Un cos apartine unui singur context: o campanie (precomanda) sau meniul zilnic.
 */
final class Cart
{
    private const KEY = 'cart';
    public const MAX_LINES = 40;

    private static function raw(): array
    {
        $c = Session::get(self::KEY);
        if (!is_array($c)) {
            $c = [];
        }
        return $c + ['campaign_id' => null, 'lines' => [], 'coupon' => null];
    }

    private static function save(array $c): void
    {
        Session::set(self::KEY, $c);
    }

    public static function clear(): void
    {
        Session::forget(self::KEY);
    }

    public static function isEmpty(): bool
    {
        return !self::raw()['lines'];
    }

    public static function campaignId(): ?int
    {
        $id = self::raw()['campaign_id'];
        return $id ? (int)$id : null;
    }

    public static function coupon(): ?string
    {
        return self::raw()['coupon'] ?: null;
    }

    public static function setCoupon(?string $code): void
    {
        $c = self::raw();
        $c['coupon'] = $code ? mb_strtoupper(trim($code)) : null;
        self::save($c);
    }

    private static function lineKey(int $productId, array $optionIds): string
    {
        sort($optionIds);
        return substr(md5($productId . '|' . implode(',', $optionIds)), 0, 16);
    }

    /** Aduce cantitatea la regulile produsului (minim, maxim, pas). */
    public static function normalizeQty(array $p, float $qty): float
    {
        $step = max(0.001, (float)$p['qty_step']);
        $min = max($step, (float)$p['min_qty']);
        $qty = round($qty / $step) * $step;
        $qty = max($min, $qty);
        if ($p['max_qty'] !== null && (float)$p['max_qty'] > 0) {
            $qty = min($qty, (float)$p['max_qty']);
        }
        return round(min($qty, 999), 3);
    }

    /**
     * Adauga un produs. Returneaza ['ok' => bool, 'error' => ?string, 'conflict' => bool].
     * $replace = true goleste cosul daca produsul apartine altui context.
     */
    public static function add(int $productId, float $qty, array $optionIds = [], ?int $campaignId = null, bool $replace = false): array
    {
        $p = Catalog::find($productId);
        if (!$p || !Catalog::sellable($p)) {
            return ['ok' => false, 'error' => t('cart.err.unavailable')];
        }
        $cart = self::raw();
        $isExtra = (int)$p['is_extra'] === 1;

        // --- stabilirea contextului (campanie / meniu zilnic)
        $open = Campaigns::openForProduct($productId);
        $openIds = array_map(static fn($c) => (int)$c['id'], $open);
        $target = null;
        if ($campaignId && in_array($campaignId, $openIds, true)) {
            $target = $campaignId;
        } elseif ($cart['campaign_id'] && in_array((int)$cart['campaign_id'], $openIds, true)) {
            $target = (int)$cart['campaign_id'];
        } elseif ($cart['campaign_id'] && $isExtra && Campaigns::findVisible((int)$cart['campaign_id'])) {
            $target = (int)$cart['campaign_id'];
        } elseif (!Catalog::menuOrderingEnabled() && $openIds) {
            $target = $openIds[0];
        } elseif (!Catalog::menuOrderingEnabled()) {
            if ($isExtra && $cart['lines']) {
                $target = $cart['campaign_id'] ? (int)$cart['campaign_id'] : null;
            } else {
                return ['ok' => false, 'error' => t('cart.err.not_orderable')];
            }
        }

        if ($target === null && Catalog::isSeasonal($p)) {
            return ['ok' => false, 'error' => t('cart.err.not_orderable')];
        }

        if ($cart['lines'] && (int)($cart['campaign_id'] ?? 0) !== (int)($target ?? 0)) {
            // Cosul are alt context: permitem trecerea doar daca tot ce contine este valid si in noul context.
            $compatible = true;
            $products = Catalog::findMany(array_column($cart['lines'], 'product_id'));
            foreach ($cart['lines'] as $l) {
                $lp = $products[(int)$l['product_id']] ?? null;
                if (!$lp) {
                    continue;
                }
                $ok = $target === null
                    ? Catalog::menuOrderingEnabled()
                    : ((int)$lp['is_extra'] === 1 || Campaigns::hasProduct($target, (int)$lp['id']));
                if (!$ok) {
                    $compatible = false;
                    break;
                }
            }
            if (!$compatible) {
                if (!$replace) {
                    return ['ok' => false, 'conflict' => true, 'error' => t('cart.err.context')];
                }
                $cart['lines'] = [];
                $cart['coupon'] = null;
            }
        }
        $cart['campaign_id'] = $target;

        // --- validarea optiunilor
        $valid = [];
        $groups = Catalog::optionGroups($productId);
        $chosen = array_map('intval', $optionIds);
        foreach ($groups as $g) {
            $ids = array_values(array_intersect(array_map(static fn($o) => (int)$o['id'], $g['options']), $chosen));
            if ($g['selection'] === 'single' && count($ids) > 1) {
                $ids = [$ids[0]];
            }
            if ($g['max_choices'] && count($ids) > (int)$g['max_choices']) {
                $ids = array_slice($ids, 0, (int)$g['max_choices']);
            }
            if ((int)$g['is_required'] === 1 && !$ids) {
                return ['ok' => false, 'error' => t('cart.err.option_required', ['group' => $g['name']])];
            }
            $valid = [...$valid, ...$ids];
        }

        $key = self::lineKey($productId, $valid);
        $current = (float)($cart['lines'][$key]['qty'] ?? 0);
        if (!isset($cart['lines'][$key]) && count($cart['lines']) >= self::MAX_LINES) {
            return ['ok' => false, 'error' => t('cart.err.too_many')];
        }
        $newQty = self::normalizeQty($p, $current + max(0.001, $qty));
        $avail = self::available($p, $target);
        if ($avail !== null && $newQty > $avail + 0.0005) {
            if ($avail <= 0) {
                return ['ok' => false, 'error' => t('cart.err.sold_out', ['name' => $p['name']])];
            }
            return ['ok' => false, 'error' => t('cart.err.stock', ['name' => $p['name'], 'n' => qty_fmt($avail)])];
        }
        $cart['lines'][$key] = ['product_id' => $productId, 'qty' => $newQty, 'options' => $valid, 'kg' => $p['unit_type'] === 'kg'];
        self::save($cart);
        return ['ok' => true];
    }

    /** Stoc disponibil pentru produs in contextul dat (null = nelimitat). */
    public static function available(array $p, ?int $campaignId): ?float
    {
        if ($campaignId) {
            $cp = \Fumuri\Core\App::db()->one('SELECT stock_limit, stock_sold FROM campaign_products WHERE campaign_id = ? AND product_id = ?', [$campaignId, (int)$p['id']]);
            if ($cp) {
                return Campaigns::remaining($p + $cp);
            }
        }
        return ($p['stock_mode'] ?? 'none') === 'tracked' ? max(0.0, (float)$p['stock_qty']) : null;
    }

    public static function setQty(string $key, float $qty): array
    {
        $cart = self::raw();
        if (!isset($cart['lines'][$key])) {
            return ['ok' => false, 'error' => t('cart.err.unavailable')];
        }
        if ($qty <= 0) {
            unset($cart['lines'][$key]);
            self::finalize($cart);
            return ['ok' => true];
        }
        $p = Catalog::find((int)$cart['lines'][$key]['product_id']);
        if (!$p) {
            unset($cart['lines'][$key]);
            self::finalize($cart);
            return ['ok' => true];
        }
        $qty = self::normalizeQty($p, $qty);
        $avail = self::available($p, $cart['campaign_id'] ? (int)$cart['campaign_id'] : null);
        $res = ['ok' => true];
        if ($avail !== null && $qty > $avail + 0.0005) {
            $qty = self::normalizeQty($p, $avail);
            $res = ['ok' => false, 'error' => t('cart.err.stock', ['name' => $p['name'], 'n' => qty_fmt($avail)])];
            if ($avail <= 0 || $qty > $avail + 0.0005) {
                unset($cart['lines'][$key]);
                self::finalize($cart);
                return $res;
            }
        }
        $cart['lines'][$key]['qty'] = $qty;
        self::save($cart);
        return $res;
    }

    public static function remove(string $key): void
    {
        $cart = self::raw();
        unset($cart['lines'][$key]);
        self::finalize($cart);
    }

    private static function finalize(array $cart): void
    {
        if (!$cart['lines']) {
            $cart['campaign_id'] = null;
            $cart['coupon'] = null;
        }
        self::save($cart);
    }

    /**
     * Continutul cosului cu preturi actuale din baza de date.
     * Liniile devenite invalide (produs dezactivat, campanie inchisa) sunt eliminate si raportate.
     */
    public static function summary(): array
    {
        $cart = self::raw();
        $removed = [];
        $campaign = $cart['campaign_id'] ? Campaigns::findVisible((int)$cart['campaign_id']) : null;
        $contextOk = $cart['campaign_id'] ? ($campaign && Campaigns::isOpen($campaign)) : Catalog::menuOrderingEnabled();
        $products = Catalog::findMany(array_column($cart['lines'], 'product_id'));
        $lines = [];
        $subtotal = 0;
        $units = 0.0;
        $count = 0.0;
        $changed = false;
        foreach ($cart['lines'] as $key => $l) {
            $p = $products[(int)$l['product_id']] ?? null;
            $allowed = $p && Catalog::sellable($p) && $contextOk
                && (!$campaign || (int)$p['is_extra'] === 1 || Campaigns::hasProduct((int)$campaign['id'], (int)$p['id']));
            if (!$allowed) {
                $removed[] = $p['name'] ?? '';
                unset($cart['lines'][$key]);
                $changed = true;
                continue;
            }
            $opts = [];
            $optCents = 0;
            if ($l['options']) {
                foreach (Catalog::optionGroups((int)$p['id']) as $g) {
                    foreach ($g['options'] as $o) {
                        if (in_array((int)$o['id'], $l['options'], true)) {
                            $opts[] = ['id' => (int)$o['id'], 'name' => $o['name'], 'group' => $g['name'], 'price_cents' => (int)$o['price_cents']];
                            $optCents += (int)$o['price_cents'];
                        }
                    }
                }
            }
            $qty = (float)$l['qty'];
            $total = max(0, (int)round(((int)$p['price_cents'] + $optCents) * $qty));
            $lineUnits = round((float)$p['capacity_units'] * $qty, 2);
            $lines[] = [
                'key' => $key,
                'product' => $p,
                'qty' => $qty,
                'options' => $opts,
                'unit_cents' => (int)$p['price_cents'],
                'options_cents' => $optCents,
                'total_cents' => $total,
                'units' => $lineUnits,
                'promo_eligible' => (int)$p['exclude_from_promotions'] !== 1,
            ];
            $subtotal += $total;
            $units += $lineUnits;
            $count += $p['unit_type'] === 'kg' ? 1 : $qty; // un produs la kilogram se numara o data, indiferent de greutate
        }
        if ($changed) {
            self::finalize($cart);
        }
        return [
            'campaign' => $campaign,
            'campaign_id' => $campaign ? (int)$campaign['id'] : null,
            'lines' => $lines,
            'count' => $count,
            'subtotal_cents' => $subtotal,
            'units' => round($units, 2),
            'coupon' => $cart['coupon'] ?: null,
            'removed' => array_values(array_filter($removed)),
        ];
    }

    /** Numarul de produse din cos, fara a porni o sesiune noua. */
    public static function count(): float
    {
        if (!Session::exists()) {
            return 0;
        }
        return array_sum(array_map(static fn($l) => !empty($l['kg']) ? 1.0 : (float)$l['qty'], self::raw()['lines']));
    }
}
