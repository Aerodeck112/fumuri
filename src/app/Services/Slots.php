<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Core\Settings;

/**
 * Intervale de ridicare/livrare si capacitate de productie.
 *
 * Capacitatea are doua niveluri:
 *  - pe interval: numar maxim de comenzi + (optional) unitati de productie;
 *  - pe zi: (optional) unitati de productie totale.
 * Rezervarea se face in tranzactie, cu blocarea randurilor (SELECT ... FOR UPDATE),
 * astfel incat doua comenzi simultane nu pot depasi capacitatea.
 */
final class Slots
{
    /** Creeaza intervalele unei zile pe baza programului saptamanal, daca nu exista deja. */
    public static function ensureDay(string $day): void
    {
        $db = App::db();
        if ($db->val('SELECT 1 FROM slots WHERE day = ? LIMIT 1', [$day])) {
            return;
        }
        $wd = (int)date('w', strtotime($day));
        foreach ($db->all('SELECT * FROM slot_templates WHERE weekday = ? AND is_active = 1 ORDER BY start_time', [$wd]) as $t) {
            $db->run(
                'INSERT IGNORE INTO slots (day, start_time, end_time, capacity_orders, capacity_units, fulfillment) VALUES (?,?,?,?,?,?)',
                [$day, $t['start_time'], $t['end_time'], (int)$t['capacity_orders'], $t['capacity_units'], $t['fulfillment']]
            );
        }
    }

    /** Timpul minim (ore) dintre plasarea comenzii si interval. */
    public static function leadHours(array $summary): int
    {
        $lead = $summary['campaign_id'] ? 0 : Settings::int('orders.min_lead_hours', 3);
        foreach ($summary['lines'] as $l) {
            $lead = max($lead, (int)$l['product']['lead_time_hours']);
        }
        return $lead;
    }

    /** @return string[] zilele candidate (Y-m-d) pentru cosul curent */
    public static function candidateDays(array $summary): array
    {
        if (!empty($summary['campaign'])) {
            return Campaigns::pickupDays($summary['campaign']);
        }
        $out = [];
        $max = max(0, Settings::int('orders.max_days_ahead', 21));
        for ($i = 0; $i <= $max; $i++) {
            $out[] = date('Y-m-d', strtotime("+$i day"));
        }
        return $out;
    }

    /**
     * Zilele si intervalele disponibile pentru cosul curent.
     * @return array<int,array{day:string,blocked:bool,slots:array}>
     */
    public static function availability(array $summary, string $fulfillment = 'pickup'): array
    {
        $db = App::db();
        $days = self::candidateDays($summary);
        if (!$days) {
            return [];
        }
        foreach ($days as $d) {
            self::ensureDay($d);
        }
        $in = implode(',', array_fill(0, count($days), '?'));
        $dayRows = [];
        foreach ($db->all("SELECT * FROM order_days WHERE day IN ($in)", $days) as $r) {
            $dayRows[$r['day']] = $r;
        }
        $slots = [];
        foreach ($db->all("SELECT * FROM slots WHERE day IN ($in) ORDER BY day, start_time", $days) as $s) {
            $slots[$s['day']][] = $s;
        }
        $units = (float)$summary['units'];
        $minTs = time() + self::leadHours($summary) * 3600;
        $out = [];
        foreach ($days as $d) {
            $dr = $dayRows[$d] ?? null;
            $dayBlocked = $dr && (int)$dr['is_blocked'] === 1;
            $dayFull = $dr && $dr['capacity_units'] !== null && (float)$dr['reserved_units'] + $units > (float)$dr['capacity_units'] + 0.001;
            $list = [];
            foreach ($slots[$d] ?? [] as $s) {
                if ($s['fulfillment'] !== 'both' && $s['fulfillment'] !== $fulfillment) {
                    continue;
                }
                $start = strtotime($d . ' ' . $s['start_time']);
                $left = (int)$s['capacity_orders'] - (int)$s['reserved_orders'];
                $ok = !$dayBlocked && !$dayFull && (int)$s['is_blocked'] === 0 && $start >= $minTs && $left > 0
                    && ($s['capacity_units'] === null || (float)$s['reserved_units'] + $units <= (float)$s['capacity_units'] + 0.001);
                $list[] = [
                    'id' => (int)$s['id'],
                    'start' => substr($s['start_time'], 0, 5),
                    'end' => substr($s['end_time'], 0, 5),
                    'available' => $ok,
                    'left' => max(0, $left),
                    'past' => $start < $minTs,
                ];
            }
            if ($list) {
                $out[] = [
                    'day' => $d,
                    'blocked' => $dayBlocked || $dayFull,
                    'available' => (bool)array_filter($list, static fn($x) => $x['available']),
                    'slots' => $list,
                ];
            }
        }
        return $out;
    }

    /**
     * Rezerva capacitatea pentru o comanda. Trebuie apelata in interiorul unei tranzactii.
     * @throws OrderException daca intervalul nu mai este disponibil
     */
    public static function reserve(Db $db, int $slotId, float $units, string $fulfillment, array $allowedDays, int $leadHours): array
    {
        $peek = $db->one('SELECT day FROM slots WHERE id = ?', [$slotId]);
        if (!$peek || !in_array($peek['day'], $allowedDays, true)) {
            throw new OrderException(t('checkout.err.slot_invalid'), 'slot');
        }
        $day = $peek['day'];
        // Ordine fixa de blocare: ziua, apoi intervalul (evita deadlock-uri).
        $db->run('INSERT IGNORE INTO order_days (day) VALUES (?)', [$day]);
        $d = $db->one('SELECT * FROM order_days WHERE day = ? FOR UPDATE', [$day]);
        $s = $db->one('SELECT * FROM slots WHERE id = ? FOR UPDATE', [$slotId]);
        if (!$s || !$d) {
            throw new OrderException(t('checkout.err.slot_invalid'), 'slot');
        }
        if ((int)$d['is_blocked'] === 1 || (int)$s['is_blocked'] === 1) {
            throw new OrderException(t('checkout.err.slot_blocked'), 'slot');
        }
        if ($s['fulfillment'] !== 'both' && $s['fulfillment'] !== $fulfillment) {
            throw new OrderException(t('checkout.err.slot_invalid'), 'slot');
        }
        if (strtotime($day . ' ' . $s['start_time']) < time() + $leadHours * 3600) {
            throw new OrderException(t('checkout.err.slot_past'), 'slot');
        }
        if ((int)$s['reserved_orders'] >= (int)$s['capacity_orders']) {
            throw new OrderException(t('checkout.err.slot_full'), 'slot');
        }
        if ($s['capacity_units'] !== null && (float)$s['reserved_units'] + $units > (float)$s['capacity_units'] + 0.001) {
            throw new OrderException(t('checkout.err.slot_full'), 'slot');
        }
        if ($d['capacity_units'] !== null && (float)$d['reserved_units'] + $units > (float)$d['capacity_units'] + 0.001) {
            throw new OrderException(t('checkout.err.day_full'), 'slot');
        }
        $db->run('UPDATE slots SET reserved_orders = reserved_orders + 1, reserved_units = reserved_units + ? WHERE id = ?', [$units, $slotId]);
        $db->run('UPDATE order_days SET reserved_units = reserved_units + ? WHERE day = ?', [$units, $day]);
        return $s;
    }

    /** Elibereaza capacitatea rezervata de o comanda (anulare / expirare). In tranzactie. */
    public static function release(Db $db, ?int $slotId, string $day, float $units): void
    {
        $db->run('INSERT IGNORE INTO order_days (day) VALUES (?)', [$day]);
        $db->one('SELECT day FROM order_days WHERE day = ? FOR UPDATE', [$day]);
        if ($slotId) {
            $db->one('SELECT id FROM slots WHERE id = ? FOR UPDATE', [$slotId]);
            $db->run('UPDATE slots SET reserved_orders = GREATEST(0, CAST(reserved_orders AS SIGNED) - 1), reserved_units = GREATEST(0, reserved_units - ?) WHERE id = ?', [$units, $slotId]);
        }
        $db->run('UPDATE order_days SET reserved_units = GREATEST(0, reserved_units - ?) WHERE day = ?', [$units, $day]);
    }

    /** Recalculeaza contoarele din comenzile reale (unealta de intretinere). */
    public static function recount(?string $day = null): void
    {
        $db = App::db();
        $where = $day ? ' WHERE day = ?' : '';
        $p = $day ? [$day] : [];
        $db->run("UPDATE slots s SET
            reserved_orders = (SELECT COUNT(*) FROM orders o WHERE o.slot_id = s.id AND o.holds_capacity = 1),
            reserved_units = (SELECT COALESCE(SUM(o.capacity_units),0) FROM orders o WHERE o.slot_id = s.id AND o.holds_capacity = 1)" . $where, $p);
        $db->run("UPDATE order_days d SET
            reserved_units = (SELECT COALESCE(SUM(o.capacity_units),0) FROM orders o WHERE o.pickup_day = d.day AND o.holds_capacity = 1)" . $where, $p);
    }
}
