<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;

/**
 * Rapoarte de vanzari. Se numara doar comenzile reale (noi, confirmate, in pregatire, gata, finalizate);
 * cele anulate si expirate apar separat. Toate sumele sunt in bani (centi).
 */
final class Reports
{
    public const PRESETS = [
        'azi' => 'Azi',
        '7' => 'Ultimele 7 zile',
        '30' => 'Ultimele 30 de zile',
        'luna' => 'Luna aceasta',
        'an' => 'Anul acesta',
        'urm30' => 'Următoarele 30 de zile',
        'interval' => 'Interval ales',
    ];
    private const ACTIVE = "('new','confirmed','preparing','ready','completed')";
    private const MAX_DAYS = 800;

    /**
     * Intervalul raportului, din parametrii cererii.
     * @return array{preset:string,basis:string,from:string,to:string,days:int,label:string,col:string}
     */
    public static function range(array $q): array
    {
        $preset = isset($q['perioada']) && is_string($q['perioada']) && isset(self::PRESETS[$q['perioada']]) ? $q['perioada'] : '30';
        $basis = ($q['dupa'] ?? '') === 'ridicare' ? 'ridicare' : 'comanda';
        $today = date('Y-m-d');
        $valid = static fn(mixed $v): ?string => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
        [$from, $to] = match ($preset) {
            'azi' => [$today, $today],
            '7' => [date('Y-m-d', strtotime('-6 days')), $today],
            'luna' => [date('Y-m-01'), $today],
            'an' => [date('Y-01-01'), $today],
            'urm30' => [$today, date('Y-m-d', strtotime('+29 days'))],
            'interval' => [$valid($q['de_la'] ?? null) ?? date('Y-m-d', strtotime('-29 days')), $valid($q['pana_la'] ?? null) ?? $today],
            default => [date('Y-m-d', strtotime('-29 days')), $today],
        };
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ((strtotime($to) - strtotime($from)) / 86400 > self::MAX_DAYS) {
            $from = date('Y-m-d', strtotime($to . ' -' . self::MAX_DAYS . ' days'));
        }
        if ($preset === 'urm30') {
            $basis = 'ridicare'; // viitorul are sens doar dupa data ridicarii
        }
        $days = (int)round((strtotime($to) - strtotime($from)) / 86400) + 1;
        return [
            'preset' => $preset, 'basis' => $basis, 'from' => $from, 'to' => $to, 'days' => $days,
            'label' => $from === $to ? date('d.m.Y', strtotime($from)) : date('d.m.Y', strtotime($from)) . ' – ' . date('d.m.Y', strtotime($to)),
            'col' => $basis === 'ridicare' ? 'o.pickup_day' : 'DATE(o.created_at)',
        ];
    }

    /** Conditia de interval + parametrii (coloana vine doar din range(), nu din cerere). */
    private static function where(array $r): array
    {
        return [$r['col'] . ' BETWEEN ? AND ?', [$r['from'], $r['to']]];
    }

    /** Intervalul anterior, de aceeasi lungime (pentru comparatie). */
    public static function previous(array $r): array
    {
        $to = date('Y-m-d', strtotime($r['from'] . ' -1 day'));
        $from = date('Y-m-d', strtotime($to . ' -' . ($r['days'] - 1) . ' days'));
        return ['from' => $from, 'to' => $to] + $r;
    }

    public static function summary(array $r): array
    {
        $db = App::db();
        [$w, $p] = self::where($r);
        $s = $db->one(
            "SELECT COUNT(*) AS orders, COALESCE(SUM(o.total_cents),0) AS revenue, COALESCE(SUM(o.discount_cents),0) AS discounts,
                    COALESCE(SUM(o.delivery_fee_cents),0) AS delivery, COALESCE(SUM(o.paid_cents),0) AS paid, COALESCE(SUM(o.wallet_cents),0) AS wallet,
                    COUNT(DISTINCT o.customer_email) AS customers
             FROM orders o WHERE $w AND o.status IN " . self::ACTIVE,
            $p
        );
        $s = array_map('intval', $s);
        $s['average'] = $s['orders'] > 0 ? (int)round($s['revenue'] / $s['orders']) : 0;
        $s['to_collect'] = max(0, $s['revenue'] - $s['paid']);
        $s['units'] = (float)$db->val(
            "SELECT COALESCE(SUM(i.qty),0) FROM order_items i JOIN orders o ON o.id = i.order_id WHERE $w AND o.status IN " . self::ACTIVE,
            $p
        );
        $lost = $db->one("SELECT COALESCE(SUM(o.status = 'cancelled'),0) AS cancelled, COALESCE(SUM(o.status = 'expired'),0) AS expired FROM orders o WHERE $w", $p);
        $s['cancelled'] = (int)$lost['cancelled'];
        $s['expired'] = (int)$lost['expired'];
        return $s;
    }

    /** Variatia procentuala fata de perioada anterioara (null daca nu exista baza de comparatie). */
    public static function delta(int $now, int $before): ?float
    {
        return $before > 0 ? round(($now - $before) * 100 / $before, 1) : null;
    }

    /**
     * Vanzarile pe zile, fara goluri (zilele fara comenzi apar cu zero).
     * @return array<int,array{day:string,orders:int,revenue:int}>
     */
    public static function daily(array $r): array
    {
        [$w, $p] = self::where($r);
        $rows = App::db()->all(
            "SELECT {$r['col']} AS d, COUNT(*) AS orders, COALESCE(SUM(o.total_cents),0) AS revenue FROM orders o WHERE $w AND o.status IN " . self::ACTIVE . ' GROUP BY d ORDER BY d',
            $p
        );
        $by = array_column($rows, null, 'd');
        $out = [];
        for ($t = strtotime($r['from']); $t <= strtotime($r['to']); $t = strtotime('+1 day', $t)) {
            $d = date('Y-m-d', $t);
            $out[] = ['day' => $d, 'orders' => (int)($by[$d]['orders'] ?? 0), 'revenue' => (int)($by[$d]['revenue'] ?? 0)];
        }
        return $out;
    }

    /**
     * Gruparea pentru grafic: pe zile pana la 62 de zile, pe saptamani pana la 400, apoi pe luni.
     * @return array{unit:string,points:array<int,array{label:string,title:string,orders:int,revenue:int}>}
     */
    public static function series(array $daily): array
    {
        $n = count($daily);
        $unit = $n <= 62 ? 'zi' : ($n <= 400 ? 'săptămână' : 'lună');
        $months = ['', 'ian', 'feb', 'mar', 'apr', 'mai', 'iun', 'iul', 'aug', 'sep', 'oct', 'nov', 'dec'];
        $groups = [];
        foreach ($daily as $d) {
            $t = strtotime($d['day']);
            if ($unit === 'zi') {
                $key = $d['day'];
                $label = date('j', $t) . ' ' . $months[(int)date('n', $t)];
                $title = date('d.m.Y', $t);
            } elseif ($unit === 'săptămână') {
                $mon = strtotime('monday this week', $t);
                $key = date('Y-m-d', $mon);
                $label = date('j', $mon) . ' ' . $months[(int)date('n', $mon)];
                $title = 'Săptămâna ' . date('d.m', $mon) . ' – ' . date('d.m.Y', strtotime('+6 days', $mon));
            } else {
                $key = date('Y-m', $t);
                $label = $months[(int)date('n', $t)] . ' ' . date('y', $t);
                $title = $months[(int)date('n', $t)] . ' ' . date('Y', $t);
            }
            $groups[$key] ??= ['label' => $label, 'title' => $title, 'orders' => 0, 'revenue' => 0];
            $groups[$key]['orders'] += $d['orders'];
            $groups[$key]['revenue'] += $d['revenue'];
        }
        return ['unit' => $unit, 'points' => array_values($groups)];
    }

    /** Gradatii "rotunde" pentru axa valorilor (in lei): cel mult 5 linii. @return int[] valori in bani */
    public static function ticks(int $maxCents): array
    {
        $max = max(1, $maxCents / 100);
        $rough = $max / 4;
        $pow = 10 ** floor(log10($rough));
        $step = $pow;
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $pow >= $rough) {
                $step = $m * $pow;
                break;
            }
        }
        $step = max(1, $step);
        $out = [];
        for ($v = 0; $v <= $max + $step * 0.999; $v += $step) {
            $out[] = (int)round($v * 100);
            if (count($out) > 8) {
                break;
            }
        }
        return $out;
    }

    public static function products(array $r, int $limit = 30): array
    {
        [$w, $p] = self::where($r);
        return App::db()->all(
            "SELECT i.product_id, i.name, COALESCE(c.name, '') AS category, SUM(i.qty) AS qty, SUM(i.line_total_cents) AS revenue, COUNT(DISTINCT i.order_id) AS orders
             FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products pr ON pr.id = i.product_id LEFT JOIN categories c ON c.id = pr.category_id
             WHERE $w AND o.status IN " . self::ACTIVE . ' GROUP BY i.product_id, i.name, c.name ORDER BY revenue DESC, qty DESC LIMIT ' . max(1, min(2000, $limit)),
            $p
        );
    }

    public static function categories(array $r): array
    {
        [$w, $p] = self::where($r);
        return App::db()->all(
            "SELECT COALESCE(c.name, 'Fără categorie') AS name, SUM(i.qty) AS qty, SUM(i.line_total_cents) AS revenue
             FROM order_items i JOIN orders o ON o.id = i.order_id LEFT JOIN products pr ON pr.id = i.product_id LEFT JOIN categories c ON c.id = pr.category_id
             WHERE $w AND o.status IN " . self::ACTIVE . ' GROUP BY c.name ORDER BY revenue DESC',
            $p
        );
    }

    /** Impartiri simple ale comenzilor: campanie, plata, predare, interval orar. */
    public static function breakdowns(array $r): array
    {
        $db = App::db();
        [$w, $p] = self::where($r);
        $base = "FROM orders o %s WHERE $w AND o.status IN " . self::ACTIVE;
        $methods = Orders::METHODS;
        $out = [
            'Campanie' => array_map(static fn($x) => [$x['name'] ?: 'Meniul obișnuit', (int)$x['orders'], (int)$x['revenue']],
                $db->all('SELECT ca.name, COUNT(*) AS orders, SUM(o.total_cents) AS revenue ' . sprintf($base, 'LEFT JOIN campaigns ca ON ca.id = o.campaign_id') . ' GROUP BY o.campaign_id, ca.name ORDER BY revenue DESC', $p)),
            'Metoda de plată' => array_map(static fn($x) => [$methods[$x['payment_method']] ?? $x['payment_method'], (int)$x['orders'], (int)$x['revenue']],
                $db->all('SELECT o.payment_method, COUNT(*) AS orders, SUM(o.total_cents) AS revenue ' . sprintf($base, '') . ' GROUP BY o.payment_method ORDER BY revenue DESC', $p)),
            'Predare' => array_map(static fn($x) => [$x['fulfillment'] === 'delivery' ? 'Livrare' : 'Ridicare personală', (int)$x['orders'], (int)$x['revenue']],
                $db->all('SELECT o.fulfillment, COUNT(*) AS orders, SUM(o.total_cents) AS revenue ' . sprintf($base, '') . ' GROUP BY o.fulfillment ORDER BY revenue DESC', $p)),
            'Interval orar' => array_map(static fn($x) => [$x['slot_start'] ? time_hm($x['slot_start']) . '–' . time_hm($x['slot_end']) : 'Fără interval', (int)$x['orders'], (int)$x['revenue']],
                $db->all('SELECT o.slot_start, o.slot_end, COUNT(*) AS orders, SUM(o.total_cents) AS revenue ' . sprintf($base, '') . ' GROUP BY o.slot_start, o.slot_end ORDER BY o.slot_start', $p)),
        ];
        return $out;
    }

    /** Reducerile acordate, pe promotie / cupon (din instantaneul salvat pe fiecare comanda). */
    public static function discounts(array $r): array
    {
        [$w, $p] = self::where($r);
        $rows = App::db()->all("SELECT o.discounts FROM orders o WHERE $w AND o.status IN " . self::ACTIVE . ' AND o.discounts IS NOT NULL ORDER BY o.id DESC LIMIT 20000', $p);
        $by = [];
        foreach ($rows as $row) {
            foreach (json_decode((string)$row['discounts'], true) ?: [] as $d) {
                $k = ($d['kind'] ?? '') . '|' . ($d['code'] ?? $d['label'] ?? '');
                $by[$k] ??= ['label' => (string)($d['label'] ?? $d['code'] ?? ''), 'kind' => ($d['kind'] ?? '') === 'coupon' ? 'Cupon' : 'Promoție', 'orders' => 0, 'amount' => 0];
                $by[$k]['orders']++;
                $by[$k]['amount'] += (int)($d['amount'] ?? 0);
            }
        }
        usort($by, static fn($a, $b) => $b['amount'] <=> $a['amount']);
        return $by;
    }

    /** Clienti noi (prima lor comanda este in interval) si clienti care revin; cei mai buni clienti. */
    public static function customers(array $r): array
    {
        $db = App::db();
        [$w, $p] = self::where($r);
        $rows = $db->all(
            "SELECT o.customer_email AS email, MAX(o.customer_name) AS name, COUNT(*) AS orders, SUM(o.total_cents) AS revenue, MAX(o.customer_id) AS customer_id,
                    (SELECT MIN(DATE(f.created_at)) FROM orders f WHERE f.customer_email = o.customer_email AND f.status IN " . self::ACTIVE . ") AS first_day
             FROM orders o WHERE $w AND o.status IN " . self::ACTIVE . " AND o.customer_email NOT LIKE '%@anonim.invalid' GROUP BY o.customer_email ORDER BY revenue DESC LIMIT 5000",
            $p
        );
        $new = 0;
        $newRevenue = 0;
        foreach ($rows as $c) {
            if ($c['first_day'] >= $r['from'] && $c['first_day'] <= $r['to']) {
                $new++;
                $newRevenue += (int)$c['revenue'];
            }
        }
        $total = count($rows);
        return [
            'total' => $total, 'new' => $new, 'returning' => $total - $new,
            'new_revenue' => $newRevenue, 'returning_revenue' => array_sum(array_map('intval', array_column($rows, 'revenue'))) - $newRevenue,
            'top' => array_slice($rows, 0, 10),
        ];
    }

    /** Activitatea FUMURI Club in interval (dupa data miscarii). */
    public static function club(array $r): ?array
    {
        if (!Club::enabled()) {
            return null;
        }
        $db = App::db();
        $p = [$r['from'] . ' 00:00:00', $r['to'] . ' 23:59:59'];
        $t = $db->one(
            "SELECT COALESCE(SUM(CASE WHEN kind = 'earn' THEN points ELSE 0 END),0) AS points,
                    COALESCE(SUM(CASE WHEN kind = 'cashback' THEN wallet_cents ELSE 0 END),0) AS cashback,
                    COALESCE(SUM(CASE WHEN kind = 'wallet_spend' THEN -wallet_cents ELSE 0 END),0) AS spent,
                    COALESCE(SUM(CASE WHEN kind = 'redeem' THEN -points ELSE 0 END),0) AS redeemed,
                    COALESCE(SUM(CASE WHEN kind = 'gift_card' THEN wallet_cents ELSE 0 END),0) AS gift
             FROM loyalty_transactions WHERE created_at BETWEEN ? AND ?",
            $p
        );
        return array_map('intval', $t) + ['members' => (int)$db->val('SELECT COUNT(*) FROM loyalty_accounts WHERE created_at BETWEEN ? AND ?', $p)];
    }
}
