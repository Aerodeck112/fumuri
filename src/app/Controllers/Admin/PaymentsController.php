<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;
use Fumuri\Services\Stripe;

/** Metode de plata, reguli de livrare si configurarea Stripe. */
final class PaymentsController extends AdminController
{
    /** Chei secrete Stripe: camp de formular => [setare, eticheta, prefixe acceptate]. */
    public const SECRETS = [
        'test_secret' => ['stripe.test_secret', 'Cheia secretă de TEST', ['sk_test_', 'rk_test_']],
        'test_webhook_secret' => ['stripe.test_webhook_secret', 'Secretul webhook-ului de TEST', ['whsec_']],
        'live_secret' => ['stripe.live_secret', 'Cheia secretă LIVE', ['sk_live_', 'rk_live_']],
        'live_webhook_secret' => ['stripe.live_webhook_secret', 'Secretul webhook-ului LIVE', ['whsec_']],
    ];

    public const WEBHOOK_EVENTS = [
        'checkout.session.completed',
        'checkout.session.async_payment_succeeded',
        'checkout.session.async_payment_failed',
        'checkout.session.expired',
        'charge.refunded',
    ];

    /** Sume in lei din formular => setare in bani. */
    private const MONEY = [
        'delivery_fee' => ['delivery.fee_cents', 'Taxa de livrare'],
        'delivery_free_over' => ['delivery.free_over_cents', 'Pragul pentru livrare gratuită'],
        'delivery_min_order' => ['delivery.min_order_cents', 'Comanda minimă pentru livrare'],
        'orders_min_order' => ['orders.min_order_cents', 'Comanda minimă'],
    ];

    public function index(Request $req): string
    {
        $db = App::db();
        $secrets = [];
        foreach (self::SECRETS as $field => [$key, $label]) {
            $plain = Settings::secret($key);
            // Nu trimitem niciodata cheia in pagina: doar daca exista si ultimele 4 caractere.
            $secrets[$field] = ['label' => $label, 'set' => $plain !== '', 'last4' => $plain !== '' ? substr($plain, -4) : ''];
        }
        $old = $this->old();
        return $this->view('payments', [
            'title' => 'Plăți',
            's' => [
                'pay_pickup' => Settings::bool('pay.pickup.enabled', true),
                'pay_cod' => Settings::bool('pay.cod.enabled'),
                'pay_card' => Settings::bool('pay.card.enabled'),
                'pay_mode' => Settings::get('pay.mode', 'full') === 'deposit' ? 'deposit' : 'full',
                'deposit_percent' => Settings::int('pay.deposit_percent', 30),
                'pickup_enabled' => Settings::bool('pickup.enabled', true),
                'delivery_enabled' => Settings::bool('delivery.enabled'),
                'delivery_fee' => self::plainLei(Settings::int('delivery.fee_cents')),
                'delivery_free_over' => self::plainLei(Settings::int('delivery.free_over_cents')),
                'delivery_min_order' => self::plainLei(Settings::int('delivery.min_order_cents')),
                'delivery_zone_note' => (string)Settings::get('delivery.zone_note', ''),
                'orders_min_order' => self::plainLei(Settings::int('orders.min_order_cents')),
            ],
            'old' => $old,
            'mode' => Stripe::mode(),
            'secrets' => $secrets,
            'configured' => Stripe::configured(),
            'webhookSet' => Stripe::webhookSecret() !== '',
            'webhookUrl' => abs_url('/webhooks/stripe', [], 'ro'),
            'isHttps' => str_starts_with(App::origin(), 'https://'),
            'payments' => $db->all(
                'SELECT p.*, o.number FROM payments p LEFT JOIN orders o ON o.id = p.order_id ORDER BY p.id DESC LIMIT 30'
            ),
            'events' => $db->all('SELECT * FROM webhook_events ORDER BY id DESC LIMIT 30'),
        ]);
    }

    /** Suma pentru camp de formular, fara separator de mii: 125000 -> "1250", 1250 -> "12,50". */
    private static function plainLei(int $cents): string
    {
        return $cents % 100 === 0 ? (string)intdiv($cents, 100) : number_format($cents / 100, 2, ',', '');
    }

    public function save(Request $req): never
    {
        if ($req->str('section', 20) === 'stripe') {
            $this->saveStripe($req);
        }
        $back = 'plati#metode';
        $input = $_POST;
        $pickup = $req->bool('pickup_enabled');
        $delivery = $req->bool('delivery_enabled');
        $payPickup = $req->bool('pay_pickup');
        $payCod = $req->bool('pay_cod');
        $payCard = $req->bool('pay_card');
        if (!$pickup && !$delivery) {
            $this->fail($back, 'Cel puțin una dintre „Ridicare personală” și „Livrare” trebuie să rămână activă. Altfel nimeni nu ar mai putea comanda.', $input);
        }
        $cardReady = Stripe::configured() && Stripe::webhookSecret() !== '';
        if ($payCard && !$cardReady) {
            $this->fail($back, 'Plata cu cardul nu poate fi activată încă: salvează mai întâi cheia secretă Stripe și secretul webhook-ului pentru modul ' . strtoupper(Stripe::mode()) . ' (secțiunea „Stripe” de mai jos).', $input);
        }
        if ($pickup && !$payPickup && !$payCard) {
            $this->fail($back, 'Ridicarea personală este activă, dar nu are nicio metodă de plată. Activează „Plata la ridicare” sau plata cu cardul.', $input);
        }
        if ($delivery && !$payCod && !$payCard) {
            $this->fail($back, 'Livrarea este activă, dar nu are nicio metodă de plată. Activează „Plata la livrare” sau plata cu cardul.', $input);
        }
        $mode = $req->str('pay_mode', 10);
        if (!in_array($mode, ['full', 'deposit'], true)) {
            $this->fail($back, 'Alege dacă plata online este integrală sau cu avans.', $input);
        }
        $pct = $req->str('deposit_percent', 5);
        if (!preg_match('/^\d{1,3}$/', $pct) || (int)$pct < 1 || (int)$pct > 100) {
            $this->fail($back, 'Avansul trebuie să fie un procent întreg între 1 și 100.', $input);
        }
        $money = [];
        foreach (self::MONEY as $field => [$key, $label]) {
            $raw = str_replace([' ', "\u{00A0}"], '', $req->str($field, 15));
            if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $raw)) {
                $raw = str_replace('.', '', $raw); // "1.250" sau "1.250,50": punctul separa miile
            }
            if ($raw !== '' && !preg_match('/^\d{1,6}([.,]\d{1,2})?$/', $raw)) {
                $this->fail($back, $label . ': scrie o sumă în lei, de exemplu 15 sau 12,50.', $input);
            }
            $money[$key] = to_cents($raw);
        }
        $zone = $req->str('delivery_zone_note', 500);

        $values = [
            'pickup.enabled' => $pickup,
            'delivery.enabled' => $delivery,
            'pay.pickup.enabled' => $payPickup,
            'pay.cod.enabled' => $payCod,
            'pay.card.enabled' => $payCard,
            'pay.mode' => $mode,
            'pay.deposit_percent' => (int)$pct,
            'delivery.zone_note' => $zone,
        ] + $money;
        foreach ($values as $k => $v) {
            Settings::set($k, $v);
        }
        $this->audit('payments.settings_saved', 'setting', 'pay', array_diff_key($values, ['delivery.zone_note' => 1]));
        $this->to($back, 'Metodele de plată și regulile de livrare au fost salvate.');
    }

    private function saveStripe(Request $req): never
    {
        $back = 'plati#stripe';
        // Cheile nu se pastreaza niciodata in sesiune pentru reafisare.
        $input = array_diff_key($_POST, self::SECRETS);
        $mode = $req->str('stripe_mode', 10);
        if (!in_array($mode, ['test', 'live'], true)) {
            $this->fail($back, 'Alege modul Stripe: TEST sau LIVE.', $input);
        }
        $changes = [];
        foreach (self::SECRETS as $field => [$key, $label, $prefixes]) {
            $raw = $_POST[$field] ?? '';
            $val = is_string($raw) ? trim($raw) : '';
            if ($req->bool('clear_' . $field)) {
                if ($val !== '') {
                    $this->fail($back, $label . ': ai bifat ștergerea, dar ai scris și o cheie nouă. Alege una dintre ele.', $input);
                }
                $changes[$key] = '';
                continue;
            }
            if ($val === '') {
                continue; // camp gol = pastreaza valoarea existenta
            }
            $okPrefix = (bool)array_filter($prefixes, static fn($p) => str_starts_with($val, $p));
            if (!$okPrefix || !preg_match('/^[A-Za-z0-9_]{20,255}$/', $val)) {
                $this->fail($back, $label . ': valoarea nu are formatul așteptat. Trebuie să înceapă cu ' . implode(' sau ', $prefixes) . '. Copiaz-o din nou din contul Stripe, fără spații.', $input);
            }
            $changes[$key] = $val;
        }
        // Starea rezultata pentru modul ales: plata cu cardul nu poate ramane activa fara chei.
        $final = static fn(string $k): string => array_key_exists($k, $changes) ? $changes[$k] : Settings::secret($k);
        if (Settings::bool('pay.card.enabled') && ($final('stripe.' . $mode . '_secret') === '' || $final('stripe.' . $mode . '_webhook_secret') === '')) {
            $this->fail($back, 'Plata cu cardul este activă, dar pentru modul ' . strtoupper($mode) . ' ar lipsi cheia secretă sau secretul webhook-ului. Completează-le sau dezactivează mai întâi plata cu cardul.', $input);
        }
        foreach ($changes as $key => $val) {
            Settings::setSecret($key, $val);
        }
        $modeChanged = Stripe::mode() !== $mode;
        Settings::set('stripe.mode', $mode);
        // In jurnal: doar ce chei s-au schimbat, niciodata valorile.
        $this->audit('payments.stripe_saved', 'setting', 'stripe', [
            'mode' => $mode,
            'updated' => array_keys(array_filter($changes, static fn($v) => $v !== '')),
            'cleared' => array_keys(array_filter($changes, static fn($v) => $v === '')),
        ]);
        $msg = 'Setările Stripe au fost salvate.' . ($changes ? ' Chei actualizate: ' . count($changes) . '.' : ' Cheile existente au rămas neschimbate.');
        if (!Stripe::configured() || Stripe::webhookSecret() === '') {
            $this->to($back, $msg . ' Pentru modul ' . strtoupper($mode) . ' lipsește încă cheia secretă sau secretul webhook-ului, deci plata cu cardul nu poate fi activată.', 'warning');
        }
        if ($mode === 'live' && $modeChanged) {
            $this->to($back, $msg . ' Stripe este acum în modul LIVE: plățile cu cardul încasează bani reali.', 'warning');
        }
        $this->to($back, $msg);
    }

    /** Verifica legatura cu Stripe folosind cheia modului curent. */
    public function test(Request $req): never
    {
        if (!Stripe::configured()) {
            $this->fail('plati#stripe', 'Nu există o cheie secretă validă pentru modul ' . strtoupper(Stripe::mode()) . '. Salveaz-o mai întâi.');
        }
        try {
            $r = Stripe::request('GET', '/balance');
        } catch (\Throwable $e) {
            $this->audit('payments.stripe_test', 'setting', 'stripe', ['ok' => false, 'mode' => Stripe::mode()]);
            $this->fail('plati#stripe', 'Stripe nu a răspuns corect: ' . mb_substr($e->getMessage(), 0, 300));
        }
        $live = !empty($r['livemode']);
        $this->audit('payments.stripe_test', 'setting', 'stripe', ['ok' => true, 'mode' => Stripe::mode(), 'livemode' => $live]);
        if ($live !== (Stripe::mode() === 'live')) {
            $this->to('plati#stripe', 'Conexiunea funcționează, dar cheia este de tip ' . ($live ? 'LIVE' : 'TEST') . ', iar modul ales este ' . strtoupper(Stripe::mode()) . '. Verifică cheile.', 'warning');
        }
        $this->to('plati#stripe', 'Conexiunea cu Stripe funcționează (mod ' . ($live ? 'LIVE' : 'TEST') . ').');
    }
}
