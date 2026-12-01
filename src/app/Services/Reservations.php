<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Core\I18n;
use Fumuri\Core\Mailer;
use Fumuri\Core\Settings;

/**
 * Rezervari de mese si cereri pentru evenimente.
 * Implicit, fiecare cerere asteapta confirmarea restaurantului; confirmarea automata
 * functioneaza doar daca este setat numarul total de locuri.
 */
final class Reservations
{
    public const STATUSES = [
        'new' => 'În așteptare', 'confirmed' => 'Confirmată', 'declined' => 'Refuzată',
        'cancelled' => 'Anulată de client', 'completed' => 'Onorată', 'no_show' => 'Neprezentat',
    ];
    public const EVENT_TYPES = ['aniversare', 'corporate', 'botez', 'nunta', 'altul'];
    public const TRANSITIONS = [
        'new' => ['confirmed', 'declined', 'cancelled'],
        'confirmed' => ['completed', 'no_show', 'cancelled', 'declined'],
        'declined' => [], 'cancelled' => [], 'completed' => [], 'no_show' => [],
    ];
    private const RAW = ['notes_block', 'admin_note_block'];

    /** Programul de rezervari pe zile: [0..6 => ['open' => 'HH:MM', 'close' => 'HH:MM']] (ultima ora de sosire = close). */
    public static function hours(): array
    {
        $h = Settings::get('reservations.hours', []);
        $out = [];
        foreach (is_array($h) ? $h : [] as $wd => $v) {
            if (!empty($v['open']) && !empty($v['close']) && empty($v['closed']) && $v['open'] < $v['close']) {
                $out[(int)$wd] = ['open' => substr((string)$v['open'], 0, 5), 'close' => substr((string)$v['close'], 0, 5)];
            }
        }
        return $out;
    }

    public static function enabled(): bool
    {
        return Settings::bool('reservations.enabled') && self::hours();
    }

    public static function eventsEnabled(): bool
    {
        return self::enabled() && Settings::bool('reservations.events_enabled', true);
    }

    /** @return string[] orele la care se poate rezerva in ziua data */
    public static function times(string $day): array
    {
        $ts = strtotime($day);
        $h = self::hours()[(int)date('w', $ts)] ?? null;
        $blocked = Settings::get('reservations.blocked_days', []);
        $maxDay = date('Y-m-d', strtotime('+' . min(365, max(1, Settings::int('reservations.max_days_ahead', 60))) . ' days'));
        if (!$h || $day < date('Y-m-d') || $day > $maxDay || (is_array($blocked) && in_array($day, $blocked, true))) {
            return [];
        }
        $step = max(15, Settings::int('reservations.slot_minutes', 30)) * 60;
        $min = time() + max(0, Settings::int('reservations.min_lead_hours', 2)) * 3600;
        $out = [];
        for ($t = strtotime($day . ' ' . $h['open']); $t <= strtotime($day . ' ' . $h['close']); $t += $step) {
            if ($t >= $min) {
                $out[] = date('H:i', $t);
            }
        }
        return $out;
    }

    /** @return array<string,string[]> zi => ore disponibile, pentru perioada in care se accepta rezervari */
    public static function calendar(): array
    {
        $out = [];
        $max = min(365, max(1, Settings::int('reservations.max_days_ahead', 60)));
        for ($i = 0; $i <= $max; $i++) {
            $d = date('Y-m-d', strtotime("+$i day"));
            $t = self::times($d);
            if ($t) {
                $out[$d] = $t;
            }
        }
        return $out;
    }

    /** Locuri libere la o anumita ora (null = capacitate nelimitata / neconfigurata). */
    public static function seatsLeft(Db $db, string $day, string $time): ?int
    {
        $cap = Settings::int('reservations.capacity_guests', 0);
        if ($cap <= 0) {
            return null;
        }
        $dur = max(30, Settings::int('reservations.duration_minutes', 120));
        $from = date('H:i:s', strtotime("$day $time") - ($dur - 1) * 60);
        $to = date('H:i:s', strtotime("$day $time") + ($dur - 1) * 60);
        if ($from > $time . ':00') {
            $from = '00:00:00';
        }
        if ($to < $time . ':00') {
            $to = '23:59:59';
        }
        $used = (int)$db->val("SELECT COALESCE(SUM(guests),0) FROM reservations WHERE day = ? AND kind = 'table' AND status IN ('new','confirmed') AND time BETWEEN ? AND ?", [$day, $from, $to]);
        return max(0, $cap - $used);
    }

    /**
     * Inregistreaza o cerere. @return array randul creat
     * @throws OrderException cu mesaj pentru client
     */
    public static function create(array $in): array
    {
        $kind = ($in['kind'] ?? 'table') === 'event' ? 'event' : 'table';
        if (!self::enabled() || ($kind === 'event' && !self::eventsEnabled())) {
            throw new OrderException(t('res.err.closed'));
        }
        $name = trim((string)preg_replace('/\s+/u', ' ', (string)($in['name'] ?? '')));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150 || !preg_match('/^[\p{L}][\p{L}\s.\'-]+$/u', $name)) {
            throw new OrderException(t('checkout.err.name'), 'name');
        }
        $email = mb_strtolower(trim((string)($in['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            throw new OrderException(t('checkout.err.email'), 'email');
        }
        $phone = Orders::normalizePhone((string)($in['phone'] ?? ''));
        if (!preg_match('/^\+?\d{9,15}$/', $phone)) {
            throw new OrderException(t('checkout.err.phone'), 'phone');
        }
        $day = (string)($in['day'] ?? '');
        $time = substr((string)($in['time'] ?? ''), 0, 5);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || !in_array($time, self::times($day), true)) {
            throw new OrderException(t('res.err.time'), 'time');
        }
        $guests = (int)($in['guests'] ?? 0);
        $maxParty = max(1, Settings::int('reservations.max_party', 10));
        if ($kind === 'table' && ($guests < 1 || $guests > $maxParty)) {
            throw new OrderException(t('res.err.guests', ['n' => $maxParty]), 'guests');
        }
        if ($kind === 'event' && ($guests < 2 || $guests > 1000)) {
            throw new OrderException(t('res.err.guests_event'), 'guests');
        }
        $eventType = $kind === 'event' && in_array($in['event_type'] ?? '', self::EVENT_TYPES, true) ? (string)$in['event_type'] : ($kind === 'event' ? 'altul' : null);
        if (empty($in['terms'])) {
            throw new OrderException(t('res.err.terms'), 'terms');
        }
        $db = App::db();
        $id = $db->tx(static function (Db $db) use ($kind, $eventType, $day, $time, $guests, $name, $phone, $email, $in): int {
            // Rezervarile aceleiasi zile se proceseaza pe rand (randul zilei serveste drept lacat).
            $db->run('INSERT IGNORE INTO order_days (day) VALUES (?)', [$day]);
            $db->one('SELECT day FROM order_days WHERE day = ? FOR UPDATE', [$day]);
            $status = 'new';
            if ($kind === 'table') {
                $left = self::seatsLeft($db, $day, $time);
                if ($left !== null && $guests > $left) {
                    throw new OrderException($left > 0 ? t('res.err.seats', ['n' => $left]) : t('res.err.full'), 'time');
                }
                if ($left !== null && Settings::bool('reservations.auto_confirm')) {
                    $status = 'confirmed';
                }
                if ($db->val("SELECT 1 FROM reservations WHERE customer_email = ? AND day = ? AND time = ? AND status IN ('new','confirmed')", [$email, $day, $time . ':00'])) {
                    throw new OrderException(t('res.err.duplicate'), 'time');
                }
            }
            return $db->insert('reservations', [
                'token' => random_token(20), 'kind' => $kind, 'event_type' => $eventType, 'day' => $day, 'time' => $time . ':00', 'guests' => $guests,
                'status' => $status, 'customer_name' => $name, 'customer_phone' => $phone, 'customer_email' => $email,
                'notes' => mb_substr(trim((string)($in['notes'] ?? '')), 0, 1000) ?: null, 'locale' => I18n::locale(), 'created_at' => now(),
            ]);
        });
        $r = self::find($id);
        self::notify($r, $r['status'] === 'confirmed' ? 'reservation_confirmed' : 'reservation_received');
        self::notifyRestaurant($r);
        return $r;
    }

    public static function find(int $id): ?array
    {
        return App::db()->one('SELECT * FROM reservations WHERE id = ?', [$id]);
    }

    public static function findByToken(string $token): ?array
    {
        return preg_match('/^[a-f0-9]{40}$/', $token) ? App::db()->one('SELECT * FROM reservations WHERE token = ?', [$token]) : null;
    }

    /** @throws OrderException pentru tranzitii nepermise */
    public static function setStatus(int $id, string $to, ?string $note = null, ?int $adminId = null, bool $notify = true): array
    {
        $r = self::find($id);
        if (!$r || !isset(self::STATUSES[$to])) {
            throw new OrderException('Rezervarea nu există.');
        }
        if ($r['status'] === $to) {
            return $r;
        }
        if (!in_array($to, self::TRANSITIONS[$r['status']] ?? [], true)) {
            throw new OrderException('Rezervarea nu poate trece din „' . self::STATUSES[$r['status']] . '” în „' . self::STATUSES[$to] . '”.');
        }
        App::db()->update('reservations', [
            'status' => $to, 'admin_note' => $note !== null && $note !== '' ? mb_substr($note, 0, 500) : $r['admin_note'],
            'admin_id' => $adminId ?? $r['admin_id'], 'updated_at' => now(),
        ], 'id = ?', [$id]);
        $r = self::find($id);
        if ($notify && in_array($to, ['confirmed', 'declined'], true)) {
            self::notify($r, 'reservation_' . $to);
        }
        return $r;
    }

    public static function whenLabel(array $r, bool $short = false): string
    {
        return ($short ? date('d.m', strtotime($r['day'])) . ' ' : date_ro($r['day']) . ', ') . time_hm($r['time']);
    }

    public static function kindLabel(array $r): string
    {
        return $r['kind'] === 'event' ? t('res.kind.event') . ' – ' . t('res.event.' . ($r['event_type'] ?: 'altul')) : t('res.kind.table');
    }

    private static function vars(array $r): array
    {
        $phone = (string)Settings::get('business.phone', '');
        return [
            'first_name' => explode(' ', trim((string)$r['customer_name']))[0] ?? '',
            'customer_name' => $r['customer_name'], 'customer_email' => $r['customer_email'], 'customer_phone' => $r['customer_phone'],
            'customer_phone_raw' => preg_replace('/[^0-9+]/', '', (string)$r['customer_phone']),
            'kind_label' => self::kindLabel($r), 'when' => self::whenLabel($r), 'when_short' => self::whenLabel($r, true), 'guests' => (int)$r['guests'],
            'notes_block' => $r['notes'] ? '<p><strong>Mesaj:</strong><br>' . nl2br(e($r['notes'])) . '</p>' : '',
            'admin_note_block' => $r['admin_note'] ? '<p class="box">' . nl2br(e($r['admin_note'])) . '</p>' : '',
            'status_url' => abs_url('/rezervari/' . $r['token'], [], $r['locale']),
            'admin_url' => App::origin() . admin_url('rezervari', ['zi' => $r['day']]),
            'business_phone' => $phone, 'business_phone_raw' => preg_replace('/[^0-9+]/', '', $phone),
        ];
    }

    private static function notify(array $r, string $template): void
    {
        $prev = I18n::locale();
        I18n::setLocale('ro');
        try {
            Mailer::sendTemplate($template, $r['customer_email'], self::vars($r), self::RAW, null, (string)Settings::get('business.email', ''));
        } catch (\Throwable $e) {
            App::log('mail', 'Notificare rezervare esuata: ' . $e->getMessage());
        } finally {
            I18n::setLocale($prev);
        }
    }

    private static function notifyRestaurant(array $r): void
    {
        $prev = I18n::locale();
        I18n::setLocale('ro');
        try {
            $list = Settings::get('orders.notify_emails', []);
            foreach (is_array($list) ? $list : [] as $to) {
                Mailer::sendTemplate('admin_new_reservation', (string)$to, self::vars($r), self::RAW, null, $r['customer_email']);
            }
        } catch (\Throwable $e) {
            App::log('mail', 'Notificare rezervare esuata: ' . $e->getMessage());
        } finally {
            I18n::setLocale($prev);
        }
    }
}
