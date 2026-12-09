<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Db;
use Fumuri\Core\I18n;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Settings;
use Fumuri\Services\Club;
use Fumuri\Services\OrderException;

/**
 * FUMURI Club: membri, setari (puncte, niveluri, bonusuri), recompense si carduri cadou.
 */
final class ClubController extends AdminController
{
    private function filter(Request $req): array
    {
        $q = trim((string)$req->get('q', ''));
        if ($q === '') {
            return ['1=1', []];
        }
        $like = '%' . addcslashes(mb_substr($q, 0, 100), '%_\\') . '%';
        return ['(c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR a.referral_code LIKE ?)', [$like, $like, $like, $like]];
    }

    public function index(Request $req): string
    {
        $db = App::db();
        [$where, $params] = $this->filter($req);
        $page = max(1, min(100000, (int)$req->get('p', 1)));
        $per = 50;
        $total = (int)$db->val("SELECT COUNT(*) FROM loyalty_accounts a JOIN customers c ON c.id = a.customer_id WHERE $where", $params);
        $rows = $db->all(
            "SELECT a.*, c.name, c.email, c.phone, c.orders_count FROM loyalty_accounts a JOIN customers c ON c.id = a.customer_id
             WHERE $where ORDER BY a.id DESC LIMIT $per OFFSET " . (($page - 1) * $per),
            $params
        );
        return $this->view('club/index', [
            'title' => 'FUMURI Club',
            'rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => (int)ceil($total / $per), 'q' => trim((string)$req->get('q', '')),
            'enabled' => Club::enabled(),
            'stats' => [
                'members' => (int)$db->val('SELECT COUNT(*) FROM loyalty_accounts'),
                'points' => (int)$db->val('SELECT COALESCE(SUM(points),0) FROM loyalty_accounts'),
                'wallet' => (int)$db->val('SELECT COALESCE(SUM(wallet_cents),0) FROM loyalty_accounts'),
                'cards' => (int)$db->val("SELECT COALESCE(SUM(amount_cents),0) FROM gift_cards WHERE status = 'active'"),
            ],
        ]);
    }

    public function export(Request $req): never
    {
        [$where, $params] = $this->filter($req);
        $rows = App::db()->all(
            "SELECT a.*, c.name, c.email, c.phone, c.orders_count, c.marketing_opt_in FROM loyalty_accounts a JOIN customers c ON c.id = a.customer_id WHERE $where ORDER BY c.name, a.id LIMIT 20000",
            $params
        );
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Nume', 'Email', 'Telefon', 'Nivel', 'Puncte', 'Puncte din comenzi', 'Portofel (lei)', 'Comenzi', 'Cod recomandare', 'Acord marketing', 'Membru din'], ';');
        foreach ($rows as $r) {
            fputcsv($out, array_map([OrdersController::class, 'csvSafe'], [
                $r['name'], $r['email'], (string)$r['phone'], $r['tier'], (int)$r['points'], (int)$r['lifetime_points'],
                number_format((int)$r['wallet_cents'] / 100, 2, ',', ''), (int)$r['orders_count'], (string)$r['referral_code'],
                (int)$r['marketing_opt_in'] === 1 ? 'da' : 'nu', dmy($r['created_at'], false),
            ]), ';');
        }
        rewind($out);
        $this->audit('club.export', 'club', null, ['rows' => count($rows)]);
        Response::download((string)stream_get_contents($out), 'fumuri-club-' . date('Y-m-d-Hi') . '.csv', 'text/csv; charset=utf-8');
    }

    public function member(Request $req): string
    {
        $m = Club::account((int)$req->params['id']);
        if (!$m) {
            $this->fail('club', 'Membrul nu există.');
        }
        return $this->view('club/member', [
            'title' => $m['name'] . ' – FUMURI Club',
            'm' => $m,
            'tier' => Club::tierFor((int)$m['lifetime_points']),
            'history' => Club::history((int)$m['id'], 200),
            'referrer' => $m['referred_by'] ? Club::account((int)$m['referred_by']) : null,
            'referrals' => (int)App::db()->val('SELECT COUNT(*) FROM loyalty_accounts WHERE referred_by = ?', [(int)$m['id']]),
        ]);
    }

    /** Ajustare manuala de puncte / portofel, cu motiv obligatoriu. */
    public function adjust(Request $req): never
    {
        $id = (int)$req->params['id'];
        $back = 'club/membru/' . $id;
        $points = (int)$req->post('points', 0);
        $wallet = to_cents($req->str('wallet', 20));
        if (str_starts_with(trim($req->postStr('wallet')), '-')) {
            $wallet = -abs($wallet);
        }
        $note = $req->str('note', 200);
        if ($points === 0 && $wallet === 0) {
            $this->fail($back, 'Scrie numărul de puncte sau suma (cu minus pentru scădere).');
        }
        if (abs($points) > 1000000 || abs($wallet) > 100000000) {
            $this->fail($back, 'Valoarea este prea mare.');
        }
        if (mb_strlen($note) < 3) {
            $this->fail($back, 'Scrie motivul ajustării.');
        }
        try {
            App::db()->tx(static function (Db $db) use ($id, $points, $wallet, $note): void {
                Club::apply($db, $id, 'adjust', $points, $wallet, null, $note . ' (' . (Auth::user()['name'] ?? 'administrator') . ')');
            });
        } catch (OrderException) {
            $this->fail($back, 'Soldul nu poate deveni negativ.');
        } catch (\RuntimeException) {
            $this->fail('club', 'Membrul nu există.');
        }
        $this->audit('club.adjust', 'club_account', $id, ['points' => $points, 'wallet_cents' => $wallet, 'note' => $note]);
        $this->to($back, 'Ajustarea a fost înregistrată.');
    }

    public function settings(Request $req): string
    {
        return $this->view('club/settings', [
            'title' => 'FUMURI Club – setări',
            'old' => $this->old(),
            's' => [
                'enabled' => Club::enabled(),
                'points_per_leu' => (float)Settings::get('club.points_per_leu', 1),
                'welcome' => Settings::int('club.welcome_points', 0),
                'referrer' => Settings::int('club.referrer_points', 0),
                'referred' => Settings::int('club.referred_points', 0),
                'valid_days' => Settings::int('club.reward_valid_days', 90),
            ],
            'tiers' => Club::tiers(),
            'rewards' => Club::rewards(false),
            'rewardNames' => $this->rewardNames(),
            'rulesReviewed' => !(int)App::db()->val("SELECT needs_review FROM pages WHERE slug = 'regulament-fumuri-club'"),
            'rulesId' => (int)App::db()->val("SELECT id FROM pages WHERE slug = 'regulament-fumuri-club'"),
        ]);
    }

    public function saveSettings(Request $req): never
    {
        $rate = (float)str_replace(',', '.', $req->str('points_per_leu', 10));
        if ($rate < 0 || $rate > 100) {
            $this->fail('club/setari', 'Punctele pentru un leu trebuie să fie între 0 și 100.', $_POST);
        }
        $tiers = [];
        $names = (array)($_POST['tier_name'] ?? []);
        foreach ($names as $i => $name) {
            $name = trim(mb_substr((string)$name, 0, 30));
            if ($name === '') {
                continue;
            }
            $cb = (float)str_replace(',', '.', (string)($_POST['tier_cashback'][$i] ?? '0'));
            if ($cb < 0 || $cb > 50) {
                $this->fail('club/setari', 'Cashback-ul unui nivel trebuie să fie între 0 și 50%.', $_POST);
            }
            $tiers[] = ['name' => $name, 'min' => max(0, (int)($_POST['tier_min'][$i] ?? 0)), 'cashback' => round($cb, 2)];
        }
        if (!$tiers) {
            $this->fail('club/setari', 'Păstrează cel puțin un nivel.', $_POST);
        }
        usort($tiers, static fn($a, $b) => $a['min'] <=> $b['min']);
        $tiers[0]['min'] = 0;
        if (count(array_unique(array_column($tiers, 'min'))) !== count($tiers)) {
            $this->fail('club/setari', 'Două niveluri nu pot avea același prag de puncte.', $_POST);
        }
        if ($req->bool('enabled') && !Club::enabled()) {
            Settings::set('club.enabled_at', now()); // punctele se acorda doar pentru comenzile finalizate dupa activare
        }
        Settings::set('club.enabled', $req->bool('enabled'));
        Settings::set('club.points_per_leu', round($rate, 2));
        Settings::set('club.tiers', $tiers);
        Settings::set('club.welcome_points', max(0, min(100000, $req->int('welcome'))));
        Settings::set('club.referrer_points', max(0, min(100000, $req->int('referrer'))));
        Settings::set('club.referred_points', max(0, min(100000, $req->int('referred'))));
        Settings::set('club.reward_valid_days', max(0, min(3650, $req->int('valid_days'))));
        // Nivelurile existente se recalculeaza dupa noile praguri.
        $db = App::db();
        foreach ($db->all('SELECT id, lifetime_points, tier FROM loyalty_accounts') as $a) {
            $t = Club::tierFor((int)$a['lifetime_points'])['current']['name'];
            if ($t !== $a['tier']) {
                $db->update('loyalty_accounts', ['tier' => $t], 'id = ?', [(int)$a['id']]);
            }
        }
        $this->audit('club.settings', 'settings', null, ['enabled' => $req->bool('enabled'), 'points_per_leu' => $rate, 'tiers' => $tiers]);
        $this->to('club/setari', 'Setările clubului au fost salvate.');
    }

    /** Denumirile traduse ale recompenselor: [id][limba] => text. */
    private function rewardNames(): array
    {
        $out = [];
        foreach (App::db()->all("SELECT entity_id, locale, `value` FROM content_translations WHERE entity = 'reward' AND field = 'name'") as $r) {
            $out[(int)$r['entity_id']][$r['locale']] = (string)$r['value'];
        }
        return $out;
    }

    public function saveReward(Request $req): never
    {
        $id = $req->int('id');
        $name = $req->str('name', 150);
        $cost = $req->int('points_cost');
        $value = to_cents($req->str('value', 20));
        if ($name === '' || $cost <= 0 || $value <= 0) {
            $this->fail('club/setari#recompense', 'Completează denumirea, costul în puncte și valoarea cuponului.');
        }
        $data = [
            'name' => $name, 'points_cost' => $cost, 'value_cents' => $value, 'min_order_cents' => max(0, to_cents($req->str('min_order', 20))),
            'is_active' => $req->bool('is_active') ? 1 : 0, 'sort' => $req->int('sort'),
        ];
        if ($id > 0) {
            App::db()->update('loyalty_rewards', $data, 'id = ?', [$id]);
        } else {
            $id = App::db()->insert('loyalty_rewards', $data + ['created_at' => now()]);
        }
        // Denumirea in celelalte limbi ale site-ului (gol = se afiseaza denumirea in romana).
        foreach (array_diff(array_keys(I18n::SUPPORTED), [I18n::DEFAULT]) as $loc) {
            $tr = $req->str('name_' . $loc, 150);
            App::db()->delete('content_translations', "entity = 'reward' AND entity_id = ? AND locale = ? AND field = 'name'", [$id, $loc]);
            if ($tr !== '') {
                App::db()->insert('content_translations', ['entity' => 'reward', 'entity_id' => $id, 'locale' => $loc, 'field' => 'name', 'value' => $tr]);
            }
        }
        I18n::flush();
        $this->audit('club.reward_saved', 'loyalty_reward', $id, $data);
        $this->to('club/setari#recompense', 'Recompensa a fost salvată.');
    }

    public function deleteReward(Request $req): never
    {
        $id = (int)$req->params['id'];
        App::db()->delete('loyalty_rewards', 'id = ?', [$id]);
        App::db()->delete('content_translations', "entity = 'reward' AND entity_id = ?", [$id]);
        $this->audit('club.reward_deleted', 'loyalty_reward', $id);
        $this->to('club/setari#recompense', 'Recompensa a fost ștearsă. Cupoanele deja obținute rămân valabile.');
    }

    public function cards(Request $req): string
    {
        $db = App::db();
        $status = (string)$req->get('stare', '');
        $w = in_array($status, ['active', 'redeemed', 'void'], true) ? 'WHERE g.status = ?' : '';
        return $this->view('club/cards', [
            'title' => 'FUMURI Club – carduri cadou',
            'status' => $status,
            'rows' => $db->all(
                "SELECT g.*, c.name AS member_name, ad.name AS admin_name, go.buyer_name, go.buyer_email, go.status AS online_status FROM gift_cards g
                 LEFT JOIN loyalty_accounts a ON a.id = g.redeemed_by LEFT JOIN customers c ON c.id = a.customer_id LEFT JOIN admins ad ON ad.id = g.admin_id
                 LEFT JOIN gift_orders go ON go.gift_card_id = g.id
                 $w ORDER BY g.id DESC LIMIT 500",
                $w ? [$status] : []
            ),
            'totals' => $db->all('SELECT status, COUNT(*) AS n, COALESCE(SUM(amount_cents),0) AS amount FROM gift_cards GROUP BY status'),
            'old' => $this->old(),
            'online' => [
                'enabled' => Settings::bool('giftcards.online', false),
                'amounts' => implode('; ', array_map(static fn($c) => rtrim(rtrim(number_format($c / 100, 2, ',', ''), '0'), ','), \Fumuri\Services\GiftCards::amounts())),
                'months' => Settings::int('giftcards.valid_months', 12),
                'clubOn' => Club::enabled(),
                'stripeOn' => \Fumuri\Services\Stripe::configured(),
                'live' => \Fumuri\Services\GiftCards::enabled(),
                'sold' => $db->one("SELECT COUNT(*) AS n, COALESCE(SUM(amount_cents),0) AS amount FROM gift_orders WHERE status = 'paid'"),
            ],
        ]);
    }

    /** Vanzarea online a cardurilor cadou: comutator, sumele oferite, valabilitatea. */
    public function saveOnline(Request $req): never
    {
        $amounts = [];
        foreach (preg_split('/[;\n]+|,\s+|\s{2,}/', str_replace(["\r"], '', (string)$req->str('amounts', 300))) ?: [] as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $c = to_cents($part);
            if ($c < 1000 || $c > 500000) {
                $this->fail('club/carduri#online', 'Fiecare valoare trebuie să fie între 10 și 5.000 lei. Scrie-le separate prin punct și virgulă, de exemplu: 100; 200; 300.', $_POST);
            }
            $amounts[$c] = $c;
        }
        sort($amounts);
        if (count($amounts) > 8) {
            $this->fail('club/carduri#online', 'Poți oferi cel mult 8 valori.', $_POST);
        }
        if ($req->bool('online') && !$amounts) {
            $this->fail('club/carduri#online', 'Pentru a activa vânzarea online scrie cel puțin o valoare de card.', $_POST);
        }
        Settings::set('giftcards.amounts', array_values($amounts));
        Settings::set('giftcards.valid_months', max(0, min(120, $req->int('months'))));
        Settings::set('giftcards.online', $req->bool('online'));
        $this->audit('club.giftcards_online', 'settings', null, ['online' => $req->bool('online'), 'amounts' => array_values($amounts)]);
        $this->to('club/carduri#online', 'Setările pentru vânzarea online au fost salvate.');
    }

    public function issueCards(Request $req): never
    {
        $count = $req->int('count');
        $amount = to_cents($req->str('amount', 20));
        $expires = $this->date($req->str('expires_at', 10));
        if ($count < 1 || $count > 200) {
            $this->fail('club/carduri', 'Poți emite între 1 și 200 de carduri odată.', $_POST);
        }
        if ($amount < 100 || $amount > 1000000) {
            $this->fail('club/carduri', 'Valoarea unui card trebuie să fie între 1 și 10.000 lei.', $_POST);
        }
        if ($req->str('expires_at', 10) !== '' && (!$expires || $expires < date('Y-m-d'))) {
            $this->fail('club/carduri', 'Data de expirare trebuie să fie în viitor.', $_POST);
        }
        $codes = Club::issueGiftCards($count, $amount, $req->str('note', 255), $expires, Auth::id());
        $this->audit('club.cards_issued', 'gift_card', null, ['count' => $count, 'amount_cents' => $amount]);
        $this->to('club/carduri', count($codes) === 1 ? 'Card emis: ' . $codes[0] : 'Au fost emise ' . count($codes) . ' carduri. Le găsești în listă și în exportul CSV.');
    }

    public function voidCard(Request $req): never
    {
        $id = (int)$req->params['id'];
        $n = App::db()->run("UPDATE gift_cards SET status = 'void' WHERE id = ? AND status = 'active'", [$id])->rowCount();
        if (!$n) {
            $this->fail('club/carduri', 'Doar cardurile active pot fi anulate.');
        }
        $this->audit('club.card_voided', 'gift_card', $id);
        $this->to('club/carduri', 'Cardul a fost anulat și nu mai poate fi folosit.');
    }

    public function exportCards(Request $req): never
    {
        $rows = App::db()->all('SELECT g.*, c.email FROM gift_cards g LEFT JOIN loyalty_accounts a ON a.id = g.redeemed_by LEFT JOIN customers c ON c.id = a.customer_id ORDER BY g.id DESC LIMIT 20000');
        $labels = ['active' => 'activ', 'redeemed' => 'folosit', 'void' => 'anulat'];
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Cod', 'Valoare (lei)', 'Stare', 'Notă', 'Expiră la', 'Emis la', 'Folosit la', 'Folosit de'], ';');
        foreach ($rows as $g) {
            fputcsv($out, array_map([OrdersController::class, 'csvSafe'], [
                Club::formatGiftCode($g['code']), number_format((int)$g['amount_cents'] / 100, 2, ',', ''), $labels[$g['status']] ?? $g['status'], (string)$g['note'],
                $g['expires_at'] ? date('d.m.Y', strtotime($g['expires_at'])) : '', dmy($g['created_at']), $g['redeemed_at'] ? dmy($g['redeemed_at']) : '', (string)$g['email'],
            ]), ';');
        }
        rewind($out);
        $this->audit('club.cards_export', 'gift_card', null, ['rows' => count($rows)]);
        Response::download((string)stream_get_contents($out), 'carduri-cadou-fumuri-' . date('Y-m-d-Hi') . '.csv', 'text/csv; charset=utf-8');
    }
}
