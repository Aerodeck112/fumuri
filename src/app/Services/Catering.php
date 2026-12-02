<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Mailer;
use Fumuri\Core\Settings;

/**
 * Catering: clientul configureaza o cerere (eveniment, data, persoane, produse si cantitati),
 * vede o estimare calculata din preturile reale, iar restaurantul raspunde cu oferta finala.
 */
final class Catering
{
    public const STATUSES = [
        'new' => 'Cerere nouă', 'offered' => 'Ofertă trimisă', 'accepted' => 'Ofertă acceptată',
        'declined' => 'Ofertă refuzată', 'cancelled' => 'Anulată', 'completed' => 'Livrată',
    ];
    public const TRANSITIONS = [
        'new' => ['offered', 'cancelled'], 'offered' => ['offered', 'accepted', 'declined', 'cancelled'],
        'accepted' => ['completed', 'cancelled'], 'declined' => ['offered'], 'cancelled' => [], 'completed' => [],
    ];
    public const EVENT_TYPES = ['corporate', 'aniversare', 'botez', 'nunta', 'petrecere', 'altul'];
    private const RAW = ['items_block', 'notes_block', 'offer_note_block', 'company_block'];

    public static function enabled(): bool
    {
        return Settings::bool('catering.enabled');
    }

    /** Produsele oferite la catering, grupate pe categorie. */
    public static function products(): array
    {
        $out = [];
        foreach (App::db()->all(
            "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_catering = 1 AND p.is_active = 1 AND p.price_cents > 0 AND c.is_active = 1 ORDER BY c.sort, p.sort"
        ) as $p) {
            $p = Catalog::product($p);
            $out[$p['category_name']][] = $p;
        }
        return $out;
    }

    public static function minDay(): string
    {
        return date('Y-m-d', strtotime('+' . max(0, Settings::int('catering.lead_days', 3)) . ' days'));
    }

    /**
     * Inregistreaza o cerere. @param array<int,mixed> $qty [product_id => cantitate]
     * @throws OrderException
     */
    public static function create(array $in, array $qty): array
    {
        if (!self::enabled()) {
            throw new OrderException(t('cat.err.closed'));
        }
        $name = trim((string)preg_replace('/\s+/u', ' ', (string)($in['name'] ?? '')));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150 || !preg_match('/^[\p{L}][\p{L}\s.\'-]+$/u', $name)) {
            throw new OrderException(t('checkout.err.name'));
        }
        $email = mb_strtolower(trim((string)($in['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            throw new OrderException(t('checkout.err.email'));
        }
        $phone = Orders::normalizePhone((string)($in['phone'] ?? ''));
        if (!preg_match('/^\+?\d{9,15}$/', $phone)) {
            throw new OrderException(t('checkout.err.phone'));
        }
        $day = (string)($in['day'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || !strtotime($day) || $day < self::minDay() || $day > date('Y-m-d', strtotime('+2 years'))) {
            throw new OrderException(t('cat.err.day', ['date' => date_ro(self::minDay(), false)]));
        }
        $guests = (int)($in['guests'] ?? 0);
        $min = max(1, Settings::int('catering.min_guests', 10));
        if ($guests < $min || $guests > 5000) {
            throw new OrderException(t('cat.err.guests', ['n' => $min]));
        }
        $fulfillment = ($in['fulfillment'] ?? 'pickup') === 'delivery' && Settings::bool('catering.delivery') ? 'delivery' : 'pickup';
        $address = mb_substr(trim((string)($in['address'] ?? '')), 0, 255);
        if ($fulfillment === 'delivery' && mb_strlen($address) < 6) {
            throw new OrderException(t('checkout.err.address'));
        }
        if (empty($in['terms'])) {
            throw new OrderException(t('res.err.terms'));
        }
        // Produsele si preturile se citesc din baza de date; din formular vin doar cantitatile.
        $items = [];
        $estimate = 0;
        $allowed = [];
        foreach (self::products() as $list) {
            foreach ($list as $p) {
                $allowed[(int)$p['id']] = $p;
            }
        }
        foreach ($qty as $pid => $q) {
            $q = round((float)str_replace(',', '.', (string)$q), 2);
            $p = $allowed[(int)$pid] ?? null;
            if (!$p || $q <= 0) {
                continue;
            }
            $q = min($q, 9999);
            $line = (int)round((int)$p['price_cents'] * $q);
            $items[] = ['product_id' => (int)$p['id'], 'name' => $p['name'], 'category' => $p['category_name'], 'unit' => Catalog::unitLabel($p),
                'size' => Catalog::sizeLabel($p), 'qty' => $q, 'unit_price_cents' => (int)$p['price_cents'], 'line_cents' => $line];
            $estimate += $line;
        }
        // Cererea se pastreaza cu denumirile in romana (restaurantul lucreaza in romana); clientul le vede traduse.
        if ($items && I18n::locale() !== I18n::DEFAULT) {
            $ids = array_column($items, 'product_id');
            $ro = [];
            foreach (App::db()->all('SELECT p.id, p.name, p.unit_type, p.unit_label, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
                WHERE p.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids) as $row) {
                $ro[(int)$row['id']] = $row;
            }
            foreach ($items as &$it) {
                if ($row = $ro[$it['product_id']] ?? null) {
                    $it['name'] = $row['name'];
                    $it['category'] = (string)$row['category_name'];
                    $it['unit'] = ($row['unit_label'] ?? '') !== '' ? (string)$row['unit_label'] : (Catalog::UNITS[$row['unit_type']][0] ?? 'buc.');
                }
            }
            unset($it);
        }
        $notes = mb_substr(trim((string)($in['notes'] ?? '')), 0, 2000);
        if (!$items && mb_strlen($notes) < 10) {
            throw new OrderException(t('cat.err.empty'));
        }
        $id = App::db()->insert('catering_requests', [
            'token' => random_token(20), 'status' => 'new',
            'event_type' => in_array($in['event_type'] ?? '', self::EVENT_TYPES, true) ? (string)$in['event_type'] : 'altul',
            'day' => $day, 'guests' => $guests, 'fulfillment' => $fulfillment, 'address' => $fulfillment === 'delivery' ? $address : null,
            'customer_name' => $name, 'company' => mb_substr(trim((string)($in['company'] ?? '')), 0, 150) ?: null, 'customer_phone' => $phone, 'customer_email' => $email,
            'notes' => $notes ?: null, 'items' => json_encode($items, JSON_UNESCAPED_UNICODE), 'estimate_cents' => min($estimate, 4000000000),
            'locale' => I18n::locale(), 'created_at' => now(),
        ]);
        $r = self::find($id);
        self::mail('catering_received', $r['customer_email'], $r);
        self::mailRestaurant('admin_new_catering', $r);
        return $r;
    }

    public static function find(int $id): ?array
    {
        return App::db()->one('SELECT * FROM catering_requests WHERE id = ?', [$id]);
    }

    public static function findByToken(string $token): ?array
    {
        return preg_match('/^[a-f0-9]{40}$/', $token) ? App::db()->one('SELECT * FROM catering_requests WHERE token = ?', [$token]) : null;
    }

    /** Produsele cererii; cu $localize, denumirile sunt traduse in limba curenta (pentru client). */
    public static function items(array $r, bool $localize = false): array
    {
        $i = json_decode((string)$r['items'], true);
        $i = is_array($i) ? $i : [];
        if ($localize && I18n::locale() !== I18n::DEFAULT) {
            foreach ($i as &$it) {
                if (!empty($it['product_id'])) {
                    $it['name'] = I18n::content('product', (int)$it['product_id'], 'name', (string)$it['name']);
                }
            }
            unset($it);
        }
        return $i;
    }

    /** Restaurantul trimite (sau retrimite) oferta finala. @throws OrderException */
    public static function offer(int $id, int $cents, string $note, ?int $adminId): array
    {
        $r = self::find($id);
        if (!$r || !in_array('offered', self::TRANSITIONS[$r['status']] ?? [], true)) {
            throw new OrderException('Pentru această cerere nu se mai poate trimite o ofertă.');
        }
        if ($cents < 100) {
            throw new OrderException('Scrie prețul ofertei, în lei.');
        }
        App::db()->update('catering_requests', ['status' => 'offered', 'offer_cents' => $cents, 'offer_note' => mb_substr(trim($note), 0, 3000) ?: null,
            'offered_at' => now(), 'answered_at' => null, 'admin_id' => $adminId, 'updated_at' => now()], 'id = ?', [$id]);
        $r = self::find($id);
        self::mail('catering_offer', $r['customer_email'], $r);
        return $r;
    }

    /** @throws OrderException */
    public static function setStatus(int $id, string $to, ?int $adminId = null, bool $byCustomer = false): array
    {
        $r = self::find($id);
        if (!$r || !isset(self::STATUSES[$to]) || $to === 'offered' || !in_array($to, self::TRANSITIONS[$r['status']] ?? [], true)) {
            throw new OrderException('Această schimbare de stare nu este posibilă.');
        }
        $upd = ['status' => $to, 'updated_at' => now()];
        if ($byCustomer) {
            $upd['answered_at'] = now();
        } else {
            $upd['admin_id'] = $adminId;
        }
        App::db()->update('catering_requests', $upd, 'id = ?', [$id]);
        $r = self::find($id);
        if ($byCustomer && in_array($to, ['accepted', 'declined'], true)) {
            self::mailRestaurant('admin_catering_answer', $r, ['answer' => $to === 'accepted' ? 'ACCEPTATĂ' : 'refuzată']);
        }
        return $r;
    }

    public static function eventLabel(array $r): string
    {
        return t('cat.event.' . $r['event_type']);
    }

    private static function vars(array $r): array
    {
        $rows = '';
        foreach (self::items($r, true) as $it) {
            $rows .= '<tr><td style="padding:8px 0;border-bottom:1px solid #e7ded1">' . e(qty_fmt($it['qty'])) . ' × <strong>' . e($it['name']) . '</strong>'
                . ($it['size'] !== '' ? ' <span style="color:#8a8079">(' . e($it['size']) . ')</span>' : '') . '</td><td style="padding:8px 0;border-bottom:1px solid #e7ded1;text-align:right;white-space:nowrap">' . e(money((int)$it['line_cents'])) . '</td></tr>';
        }
        $items = $rows !== '' ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:14px 0 6px">' . $rows
            . '<tr><td style="padding:8px 0">' . e(t('mail.estimate')) . '</td><td style="padding:8px 0;text-align:right"><strong>' . e(money((int)$r['estimate_cents'])) . '</strong></td></tr></table>' : '';
        $phone = (string)Settings::get('business.phone', '');
        return [
            'first_name' => explode(' ', trim((string)$r['customer_name']))[0] ?? '', 'customer_name' => $r['customer_name'], 'customer_email' => $r['customer_email'],
            'customer_phone' => $r['customer_phone'], 'customer_phone_raw' => preg_replace('/[^0-9+]/', '', (string)$r['customer_phone']),
            'company_block' => $r['company'] ? ' (' . e($r['company']) . ')' : '',
            'event_label' => self::eventLabel($r), 'when' => date_ro($r['day']), 'when_short' => date('d.m.Y', strtotime($r['day'])), 'guests' => (int)$r['guests'],
            'fulfillment_label' => $r['fulfillment'] === 'delivery' ? t('mail.cat.delivery', ['address' => $r['address']]) : t('mail.cat.pickup'),
            'items_block' => $items, 'notes_block' => $r['notes'] ? '<p><strong>' . e(t('mail.message')) . '</strong><br>' . nl2br(e($r['notes'])) . '</p>' : '',
            'offer' => $r['offer_cents'] !== null ? money((int)$r['offer_cents']) : '—',
            'offer_note_block' => $r['offer_note'] ? '<p class="box">' . nl2br(e($r['offer_note'])) . '</p>' : '',
            'status_url' => abs_url('/catering/' . $r['token'], [], $r['locale']), 'admin_url' => App::origin() . admin_url('catering/' . $r['id']),
            'business_phone' => $phone, 'business_phone_raw' => preg_replace('/[^0-9+]/', '', $phone), 'answer' => '',
        ];
    }

    private static function mail(string $tpl, string $to, array $r, array $extra = []): void
    {
        // Clientul primeste emailul in limba lui; restaurantul, mereu in romana.
        $internal = Mailer::isInternal($tpl);
        try {
            I18n::in($internal ? I18n::DEFAULT : (string)$r['locale'], static fn() => Mailer::sendTemplate($tpl, $to, $extra + self::vars($r), self::RAW, null,
                $internal ? $r['customer_email'] : (string)Settings::get('business.email', '')));
        } catch (\Throwable $e) {
            App::log('mail', 'Notificare catering esuata: ' . $e->getMessage());
        }
    }

    private static function mailRestaurant(string $tpl, array $r, array $extra = []): void
    {
        $list = Settings::get('orders.notify_emails', []);
        foreach (is_array($list) ? $list : [] as $to) {
            self::mail($tpl, (string)$to, $r, $extra);
        }
    }
}
