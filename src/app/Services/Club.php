<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Core\I18n;
use Fumuri\Core\Mailer;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;

/**
 * FUMURI Club: puncte pentru comenzile finalizate, cashback in portofel (pe niveluri),
 * recomandari, recompense (puncte -> cupon de unica folosinta) si carduri cadou.
 *
 * Reguli:
 *  - punctele si cashback-ul se acorda o singura data, cand comanda devine "Finalizata";
 *  - baza de calcul = totalul comenzii, fara taxa de livrare si fara suma platita din portofel;
 *  - nivelul se stabileste din punctele castigate din comenzi (lifetime_points), nu din bonusuri;
 *  - portofelul se poate folosi la plata doar de un membru autentificat (link trimis pe email);
 *  - la anularea / expirarea comenzii, suma platita din portofel se intoarce in portofel.
 */
final class Club
{
    public const KINDS = [
        'earn' => 'Puncte din comandă',
        'cashback' => 'Cashback',
        'welcome' => 'Bonus de bun venit',
        'referral' => 'Bonus de recomandare',
        'redeem' => 'Recompensă',
        'wallet_spend' => 'Plată din portofel',
        'wallet_refund' => 'Sumă returnată în portofel',
        'gift_card' => 'Card cadou',
        'adjust' => 'Ajustare manuală',
    ];
    private const TOKEN_MINUTES = 30;
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function enabled(): bool
    {
        return Settings::bool('club.enabled', false);
    }

    // ------------------------------------------------------------------ Niveluri

    /** @return array<int,array{name:string,min:int,cashback:float}> sortate crescator dupa prag */
    public static function tiers(): array
    {
        $raw = Settings::get('club.tiers', []);
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $t) {
            $name = trim((string)($t['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            // 'name' ramane cel scris de administrator (se pastreaza pe cont); 'label' este numele afisat clientului, tradus.
            $out[] = ['name' => $name, 'label' => I18n::label('club.tier', $name), 'min' => max(0, (int)($t['min'] ?? 0)), 'cashback' => max(0.0, min(50.0, (float)($t['cashback'] ?? 0)))];
        }
        if (!$out) {
            $out[] = ['name' => 'Membru', 'label' => I18n::label('club.tier', 'Membru'), 'min' => 0, 'cashback' => 0.0];
        }
        usort($out, static fn($a, $b) => $a['min'] <=> $b['min']);
        $out[0]['min'] = 0;
        return $out;
    }

    /** @return array{current:array,next:?array,missing:int,progress:int} */
    public static function tierFor(int $lifetimePoints): array
    {
        $tiers = self::tiers();
        $cur = $tiers[0];
        $next = null;
        foreach ($tiers as $t) {
            if ($lifetimePoints >= $t['min']) {
                $cur = $t;
            } elseif ($next === null) {
                $next = $t;
            }
        }
        $missing = $next ? max(0, $next['min'] - $lifetimePoints) : 0;
        $span = $next ? max(1, $next['min'] - $cur['min']) : 1;
        return ['current' => $cur, 'next' => $next, 'missing' => $missing, 'progress' => $next ? (int)min(100, floor(($lifetimePoints - $cur['min']) * 100 / $span)) : 100];
    }

    // ------------------------------------------------------------------ Conturi

    public static function account(int $id): ?array
    {
        return App::db()->one(
            'SELECT a.*, c.email, c.name, c.phone FROM loyalty_accounts a JOIN customers c ON c.id = a.customer_id WHERE a.id = ?',
            [$id]
        );
    }

    public static function accountByEmail(string $email): ?array
    {
        return App::db()->one(
            'SELECT a.*, c.email, c.name, c.phone FROM loyalty_accounts a JOIN customers c ON c.id = a.customer_id WHERE c.email = ?',
            [mb_strtolower(trim($email))]
        );
    }

    /** Membrul autentificat in sesiunea curenta (sau null). */
    public static function current(): ?array
    {
        if (!self::enabled() || !Session::exists()) {
            return null;
        }
        $id = (int)Session::get('club_account_id', 0);
        if ($id <= 0) {
            return null;
        }
        $a = self::account($id);
        if (!$a) {
            Session::forget('club_account_id');
        }
        return $a;
    }

    public static function logout(): void
    {
        Session::forget('club_account_id');
    }

    private static function code(int $len): string
    {
        $s = '';
        $max = strlen(self::CODE_ALPHABET) - 1;
        for ($i = 0; $i < $len; $i++) {
            $s .= self::CODE_ALPHABET[random_int(0, $max)];
        }
        return $s;
    }

    /**
     * Inscrie un client in club (idempotent). Daca exista deja contul, il returneaza neschimbat.
     * @return array{account:array,created:bool}
     */
    public static function join(string $email, string $name, ?string $phone = null, ?string $referralCode = null): array
    {
        $email = mb_strtolower(trim($email));
        $db = App::db();
        $created = false;
        $id = $db->tx(static function (Db $db) use ($email, $name, $phone, $referralCode, &$created): int {
            $c = $db->one('SELECT * FROM customers WHERE email = ? FOR UPDATE', [$email]);
            if ($c) {
                $cid = (int)$c['id'];
            } else {
                $cid = $db->insert('customers', ['email' => $email, 'name' => mb_substr($name, 0, 150), 'phone' => $phone ?: null, 'created_at' => now()]);
            }
            $a = $db->one('SELECT id FROM loyalty_accounts WHERE customer_id = ?', [$cid]);
            if ($a) {
                return (int)$a['id'];
            }
            $referredBy = null;
            $ref = strtoupper(trim((string)$referralCode));
            if ($ref !== '') {
                $r = $db->one('SELECT id, customer_id FROM loyalty_accounts WHERE referral_code = ?', [$ref]);
                if ($r && (int)$r['customer_id'] !== $cid) {
                    $referredBy = (int)$r['id'];
                }
            }
            do {
                $code = self::code(8);
            } while ($db->val('SELECT 1 FROM loyalty_accounts WHERE referral_code = ?', [$code]));
            $aid = $db->insert('loyalty_accounts', [
                'customer_id' => $cid, 'points' => 0, 'lifetime_points' => 0, 'wallet_cents' => 0,
                'tier' => self::tiers()[0]['name'], 'referral_code' => $code, 'referred_by' => $referredBy, 'created_at' => now(),
            ]);
            $created = true;
            // Bonusul de bun venit si cel de recomandare se acorda abia dupa confirmarea adresei (prima intrare cu linkul din email).
            return $aid;
        });
        return ['account' => self::account($id), 'created' => $created];
    }

    /**
     * Miscare in cont (sub blocarea randului). Soldurile nu pot deveni negative.
     * @return array contul actualizat
     */
    public static function apply(Db $db, int $accountId, string $kind, int $points, int $walletCents, ?int $orderId, ?string $note, bool $lifetime = false): array
    {
        $a = $db->one('SELECT * FROM loyalty_accounts WHERE id = ? FOR UPDATE', [$accountId]);
        if (!$a) {
            throw new \RuntimeException('Cont FUMURI Club inexistent.');
        }
        $newPoints = (int)$a['points'] + $points;
        $newWallet = (int)$a['wallet_cents'] + $walletCents;
        if ($newPoints < 0 || $newWallet < 0) {
            throw new OrderException(t('club.err.balance'), 'club');
        }
        $life = (int)$a['lifetime_points'] + ($lifetime && $points > 0 ? $points : 0);
        $tier = self::tierFor($life)['current']['name'];
        $db->update('loyalty_accounts', ['points' => $newPoints, 'wallet_cents' => $newWallet, 'lifetime_points' => $life, 'tier' => $tier], 'id = ?', [$accountId]);
        $db->insert('loyalty_transactions', [
            'account_id' => $accountId, 'order_id' => $orderId, 'kind' => $kind, 'points' => $points, 'wallet_cents' => $walletCents,
            'note' => $note !== null ? mb_substr($note, 0, 255) : null, 'created_at' => now(),
        ]);
        return ['points' => $newPoints, 'wallet_cents' => $newWallet, 'lifetime_points' => $life, 'tier' => $tier] + $a;
    }

    // ------------------------------------------------------------------ Autentificare prin link

    /**
     * Trimite linkul de intrare. Raspunsul catre vizitator este acelasi indiferent daca exista contul.
     */
    public static function sendLoginLink(string $email): void
    {
        $a = self::accountByEmail($email);
        // Cel mult 8 linkuri pe ora pentru o adresa, oricine le-ar cere (protejeaza casuta membrului).
        if (!$a || !\Fumuri\Core\RateLimiter::hit('club:link:' . (int)$a['id'], 8, 3600)) {
            return;
        }
        $token = random_token(32);
        App::db()->update('loyalty_accounts', [
            'login_token_hash' => hash('sha256', $token),
            'login_token_expires' => date('Y-m-d H:i:s', time() + self::TOKEN_MINUTES * 60),
        ], 'id = ?', [(int)$a['id']]);
        $to = (string)$a['email'];
        $vars = ['first_name' => explode(' ', trim((string)$a['name']))[0] ?: (string)$a['name'], 'login_url' => abs_url('/club/intra/' . $token)];
        // Emailul pleaca dupa ce raspunsul a fost trimis: durata cererii nu arata daca adresa este inscrisa.
        App::afterResponse(static function () use ($to, $vars): void {
            Mailer::sendTemplate('club_link', $to, $vars);
        });
    }

    /** Consuma tokenul (o singura folosire) si autentifica membrul. */
    public static function loginWithToken(string $token): bool
    {
        if (!preg_match('/^[A-Za-z0-9]{20,80}$/', $token)) {
            return false;
        }
        $db = App::db();
        $id = $db->tx(static function (Db $db) use ($token): int {
            $a = $db->one('SELECT id, login_token_expires, last_login_at FROM loyalty_accounts WHERE login_token_hash = ? FOR UPDATE', [hash('sha256', $token)]);
            if (!$a || !$a['login_token_expires'] || $a['login_token_expires'] < now()) {
                return 0;
            }
            $aid = (int)$a['id'];
            $db->update('loyalty_accounts', ['login_token_hash' => null, 'login_token_expires' => null, 'last_login_at' => now()], 'id = ?', [$aid]);
            if ($a['last_login_at'] === null) {
                // Prima intrare = adresa de email confirmata: acum se acorda bonusurile.
                $welcome = Settings::int('club.welcome_points', 0);
                if ($welcome > 0 && !$db->val("SELECT 1 FROM loyalty_transactions WHERE account_id = ? AND kind = 'welcome'", [$aid])) {
                    self::apply($db, $aid, 'welcome', $welcome, 0, null, 'Bun venit în FUMURI Club');
                }
                self::grantReferral($db, $aid);
            }
            return $aid;
        });
        if ($id <= 0) {
            return false;
        }
        Session::regenerate();
        Session::set('club_account_id', $id);
        return true;
    }

    // ------------------------------------------------------------------ Comenzi

    /** Contul asociat unei comenzi: cel folosit la plata sau cel al adresei de email. */
    public static function accountForOrder(array $o): ?array
    {
        if (!empty($o['club_account_id'])) {
            $a = self::account((int)$o['club_account_id']);
            if ($a) {
                return $a;
            }
        }
        return self::accountByEmail((string)$o['customer_email']);
    }

    /** Baza de calcul pentru puncte si cashback (bani). */
    public static function earnBase(array $o): int
    {
        return max(0, (int)$o['total_cents'] - (int)$o['delivery_fee_cents'] - (int)$o['wallet_cents']);
    }

    public static function pointsFor(int $baseCents): int
    {
        // Aritmetica pe intregi (rata are doua zecimale): fara erori de rotunjire in virgula mobila.
        $rate = (int)round(max(0, (float)Settings::get('club.points_per_leu', 1)) * 100);
        return intdiv(max(0, $baseCents) * $rate, 10000);
    }

    /** Cashback (bani) pentru o baza si un procent cu cel mult doua zecimale. */
    public static function cashbackFor(int $baseCents, float $pct): int
    {
        return intdiv(max(0, $baseCents) * (int)round(max(0, $pct) * 100), 10000);
    }

    /** Se apeleaza cand comanda devine "Finalizata". Idempotent. */
    public static function onOrderCompleted(array $o): void
    {
        if (!self::enabled()) {
            return;
        }
        try {
            $acc = self::accountForOrder($o);
            if (!$acc) {
                return;
            }
            $oid = (int)$o['id'];
            $aid = (int)$acc['id'];
            App::db()->tx(static function (Db $db) use ($o, $oid, $aid): void {
                $a = $db->one('SELECT * FROM loyalty_accounts WHERE id = ? FOR UPDATE', [$aid]);
                if ($db->val("SELECT 1 FROM loyalty_transactions WHERE order_id = ? AND kind = 'earn'", [$oid])) {
                    return;
                }
                $first = !$db->val("SELECT 1 FROM loyalty_transactions WHERE account_id = ? AND kind = 'earn'", [$aid]);
                $base = self::earnBase($o);
                $pct = self::tierFor((int)$a['lifetime_points'])['current']['cashback'];
                $points = self::pointsFor($base);
                // Randul "earn" se scrie mereu (chiar cu 0 puncte): el marcheaza comanda ca procesata.
                self::apply($db, $aid, 'earn', $points, 0, $oid, 'Comanda ' . $o['number'], true);
                $cash = self::cashbackFor($base, (float)$pct);
                if ($cash > 0) {
                    self::apply($db, $aid, 'cashback', 0, $cash, $oid, 'Cashback ' . rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',') . '% – comanda ' . $o['number']);
                }
                if ($first) {
                    self::grantReferral($db, $aid);
                }
                if (empty($o['club_account_id'])) {
                    $db->update('orders', ['club_account_id' => $aid], 'id = ?', [$oid]);
                }
            });
        } catch (\Throwable $e) {
            App::log('error', 'Club::onOrderCompleted: ' . $e->getMessage(), ['order' => $o['number'] ?? '']);
        }
    }

    /**
     * Bonusul de recomandare: o singura data, pentru un cont recomandat care si-a confirmat adresa de email
     * (a intrat cel putin o data cu linkul primit) si are o comanda finalizata. Se apeleaza din ambele momente.
     */
    public static function grantReferral(Db $db, int $accountId): void
    {
        $a = $db->one('SELECT * FROM loyalty_accounts WHERE id = ? FOR UPDATE', [$accountId]);
        if (!$a || !$a['referred_by'] || $a['last_login_at'] === null) {
            return;
        }
        $firstOrder = $db->val("SELECT order_id FROM loyalty_transactions WHERE account_id = ? AND kind = 'earn' ORDER BY id LIMIT 1", [$accountId]);
        if (!$firstOrder || $db->val("SELECT 1 FROM loyalty_transactions WHERE account_id = ? AND kind = 'referral' AND note = 'Prima comandă după recomandare'", [$accountId])) {
            return;
        }
        // Randul contului recomandat se scrie mereu (chiar cu 0 puncte): marcheaza bonusul ca acordat.
        self::apply($db, $accountId, 'referral', Settings::int('club.referred_points', 0), 0, (int)$firstOrder, 'Prima comandă după recomandare');
        $theirs = Settings::int('club.referrer_points', 0);
        if ($theirs > 0 && $db->val('SELECT 1 FROM loyalty_accounts WHERE id = ?', [(int)$a['referred_by']])) {
            self::apply($db, (int)$a['referred_by'], 'referral', $theirs, 0, (int)$firstOrder, 'Un prieten recomandat a făcut prima comandă');
        }
    }

    /**
     * Reia acordarea punctelor pentru comenzile finalizate recent care nu au fost procesate
     * (de exemplu dupa o eroare temporara). Doar pentru conturi existente la finalizarea comenzii.
     */
    public static function retryMissed(int $limit = 30): int
    {
        if (!self::enabled()) {
            return 0;
        }
        $since = max((string)Settings::get('club.enabled_at', ''), date('Y-m-d H:i:s', time() - 3 * 86400));
        $rows = App::db()->all(
            "SELECT o.* FROM orders o WHERE o.status = 'completed' AND o.completed_at >= ?
               AND NOT EXISTS (SELECT 1 FROM loyalty_transactions t WHERE t.order_id = o.id AND t.kind = 'earn')
             ORDER BY o.id LIMIT " . max(1, min(200, $limit)),
            [$since]
        );
        $n = 0;
        foreach ($rows as $o) {
            $acc = self::accountForOrder($o);
            if ($acc && $acc['created_at'] <= $o['completed_at']) {
                self::onOrderCompleted($o);
                $n++;
            }
        }
        return $n;
    }

    /**
     * Plata din portofel, in tranzactia de plasare a comenzii.
     * Blocheaza contul si verifica din nou soldul.
     */
    public static function spendWallet(Db $db, int $accountId, int $cents, int $orderId, string $number): void
    {
        if ($cents <= 0) {
            return;
        }
        self::apply($db, $accountId, 'wallet_spend', 0, -$cents, $orderId, 'Comanda ' . $number);
        $db->insert('payments', [
            'order_id' => $orderId, 'provider' => 'wallet', 'provider_ref' => 'wallet-' . $orderId, 'kind' => 'charge',
            'amount_cents' => $cents, 'status' => 'succeeded', 'note' => 'Portofel FUMURI Club', 'created_at' => now(),
        ]);
    }

    /**
     * Intoarce in portofel suma platita din portofel (anulare / expirare). Idempotent:
     * dupa returnare, orders.wallet_cents devine 0. Se apeleaza cu randul comenzii blocat.
     */
    public static function refundWallet(Db $db, array $o): void
    {
        $aid = (int)($o['club_account_id'] ?? 0);
        $oid = (int)$o['id'];
        // Nu se returneaza mai mult decat a ramas platit (o rambursare manuala anterioara reduce paid_cents).
        $cents = min((int)($o['wallet_cents'] ?? 0), (int)$o['paid_cents']);
        if ($aid <= 0 || (int)($o['wallet_cents'] ?? 0) <= 0) {
            return;
        }
        if ($cents <= 0) {
            $db->update('orders', ['wallet_cents' => 0], 'id = ?', [$oid]);
            return;
        }
        if ($db->val('SELECT 1 FROM loyalty_accounts WHERE id = ?', [$aid])) {
            self::apply($db, $aid, 'wallet_refund', 0, $cents, $oid, 'Comanda ' . $o['number'] . ' a fost anulată');
        }
        $db->run(
            "INSERT IGNORE INTO payments (order_id, provider, provider_ref, kind, amount_cents, status, note, created_at) VALUES (?, 'wallet', ?, 'refund', ?, 'succeeded', ?, ?)",
            [$oid, 'wallet-' . $oid, -$cents, 'Sumă returnată în portofelul FUMURI Club', now()]
        );
        $paid = max(0, (int)$o['paid_cents'] - $cents);
        $status = $o['payment_status'];
        if (in_array($status, ['paid', 'deposit_paid'], true)) {
            $status = $paid <= 0 ? 'unpaid' : 'deposit_paid';
        }
        $db->update('orders', ['wallet_cents' => 0, 'paid_cents' => $paid, 'payment_status' => $status], 'id = ?', [$oid]);
    }

    // ------------------------------------------------------------------ Recompense si carduri cadou

    public static function rewards(bool $activeOnly = true): array
    {
        $rows = App::db()->all('SELECT * FROM loyalty_rewards' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort, points_cost, id');
        foreach ($rows as &$r) {
            $r['name'] = I18n::content('reward', (int)$r['id'], 'name', (string)$r['name']);
        }
        return $rows;
    }

    /** Schimba puncte pe un cupon de unica folosinta. @return string codul cuponului */
    public static function redeemReward(int $accountId, int $rewardId): string
    {
        return (string)App::db()->tx(static function (Db $db) use ($accountId, $rewardId): string {
            $r = $db->one('SELECT * FROM loyalty_rewards WHERE id = ? AND is_active = 1', [$rewardId]);
            if (!$r) {
                throw new OrderException(t('club.err.reward'), 'club');
            }
            do {
                $code = 'CLUB-' . self::code(8);
            } while ($db->val('SELECT 1 FROM coupons WHERE code = ?', [$code]));
            self::apply($db, $accountId, 'redeem', -(int)$r['points_cost'], 0, null, $code);
            $days = Settings::int('club.reward_valid_days', 90);
            $db->insert('coupons', [
                'code' => $code, 'description' => 'FUMURI Club: ' . $r['name'], 'type' => 'fixed', 'value' => (int)$r['value_cents'],
                'min_order_cents' => (int)$r['min_order_cents'], 'starts_at' => now(), 'ends_at' => $days > 0 ? date('Y-m-d 23:59:59', time() + $days * 86400) : null,
                'usage_limit' => 1, 'applies_to' => 'all', 'stackable' => 1, 'is_active' => 1, 'created_at' => now(),
            ]);
            return $code;
        });
    }

    /** Cupoanele obtinute din recompense, cu starea lor. */
    public static function memberCoupons(int $accountId): array
    {
        return App::db()->all(
            "SELECT c.code, c.description, c.value, c.min_order_cents, c.ends_at, c.used_count, c.usage_limit, c.is_active
             FROM loyalty_transactions t JOIN coupons c ON c.code = t.note
             WHERE t.account_id = ? AND t.kind = 'redeem' ORDER BY t.id DESC LIMIT 30",
            [$accountId]
        );
    }

    public static function normalizeGiftCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    public static function formatGiftCode(string $code): string
    {
        return 'FMR-' . implode('-', str_split(substr($code, 3), 4));
    }

    /** Emite carduri cadou. @return string[] codurile emise (forma afisata) */
    public static function issueGiftCards(int $count, int $amountCents, ?string $note, ?string $expires, ?int $adminId): array
    {
        $db = App::db();
        $out = [];
        for ($i = 0; $i < $count; $i++) {
            do {
                $code = 'FMR' . self::code(12);
            } while ($db->val('SELECT 1 FROM gift_cards WHERE code = ?', [$code]));
            $db->insert('gift_cards', ['code' => $code, 'amount_cents' => $amountCents, 'status' => 'active', 'note' => $note ?: null, 'expires_at' => $expires, 'admin_id' => $adminId, 'created_at' => now()]);
            $out[] = self::formatGiftCode($code);
        }
        return $out;
    }

    /** Incarca valoarea unui card cadou in portofel. @return int suma incarcata (bani) */
    public static function redeemGiftCard(int $accountId, string $code): int
    {
        $code = self::normalizeGiftCode($code);
        return (int)App::db()->tx(static function (Db $db) use ($accountId, $code): int {
            $g = $code !== '' ? $db->one('SELECT * FROM gift_cards WHERE code = ? FOR UPDATE', [$code]) : null;
            if (!$g || $g['status'] === 'void') {
                throw new OrderException(t('club.err.gift_invalid'), 'club');
            }
            if ($g['status'] === 'redeemed') {
                throw new OrderException(t('club.err.gift_used'), 'club');
            }
            if ($g['expires_at'] && $g['expires_at'] < date('Y-m-d')) {
                throw new OrderException(t('club.err.gift_expired'), 'club');
            }
            $db->update('gift_cards', ['status' => 'redeemed', 'redeemed_by' => $accountId, 'redeemed_at' => now()], 'id = ?', [(int)$g['id']]);
            self::apply($db, $accountId, 'gift_card', 0, (int)$g['amount_cents'], null, 'Card cadou ' . self::formatGiftCode($code));
            return (int)$g['amount_cents'];
        });
    }

    public static function history(int $accountId, int $limit = 50): array
    {
        return App::db()->all(
            'SELECT t.*, o.number AS order_number FROM loyalty_transactions t LEFT JOIN orders o ON o.id = t.order_id WHERE t.account_id = ? ORDER BY t.id DESC LIMIT ' . max(1, min(500, $limit)),
            [$accountId]
        );
    }

    /** Sterge contul de club al unui client (la stergerea datelor personale). */
    public static function deleteForCustomer(Db $db, int $customerId): void
    {
        $a = $db->one('SELECT id FROM loyalty_accounts WHERE customer_id = ?', [$customerId]);
        if (!$a) {
            return;
        }
        $db->run('UPDATE loyalty_accounts SET referred_by = NULL WHERE referred_by = ?', [(int)$a['id']]);
        $db->run('UPDATE orders SET club_account_id = NULL WHERE club_account_id = ?', [(int)$a['id']]);
        $db->delete('loyalty_transactions', 'account_id = ?', [(int)$a['id']]);
        $db->delete('loyalty_accounts', 'id = ?', [(int)$a['id']]);
    }
}
