<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Core\I18n;
use Fumuri\Core\Mailer;
use Fumuri\Core\Settings;

/**
 * Vanzarea online a cardurilor cadou. Cardul (codul) se emite abia dupa ce plata cu cardul este confirmata
 * de procesator; valoarea se foloseste prin portofelul FUMURI Club. Sumele le stabileste administratorul.
 */
final class GiftCards
{
    /** Vanzarea online are nevoie de: comutatorul activ, sume definite, FUMURI Club activ si Stripe configurat. */
    public static function enabled(): bool
    {
        return Settings::bool('giftcards.online', false) && self::amounts() && Club::enabled() && Stripe::configured();
    }

    /** @return int[] sumele disponibile, in bani, crescator */
    public static function amounts(): array
    {
        $raw = Settings::get('giftcards.amounts', []);
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $v) {
            $v = (int)$v;
            if ($v >= 1000 && $v <= 500000) {
                $out[$v] = $v;
            }
        }
        sort($out);
        return array_values($out);
    }

    public static function expiryFor(int $from): ?string
    {
        $months = Settings::int('giftcards.valid_months', 12);
        return $months > 0 ? date('Y-m-d', strtotime('+' . min(120, $months) . ' months', $from)) : null;
    }

    public static function findByToken(string $token): ?array
    {
        return preg_match('/^[a-f0-9]{40}$/', $token) ? App::db()->one('SELECT * FROM gift_orders WHERE token = ?', [$token]) : null;
    }

    public static function card(array $go): ?array
    {
        return $go['gift_card_id'] ? App::db()->one('SELECT * FROM gift_cards WHERE id = ?', [(int)$go['gift_card_id']]) : null;
    }

    /**
     * Inregistreaza cererea de cumparare (neplatita inca).
     * @throws OrderException
     */
    public static function create(array $in): array
    {
        $amount = (int)($in['amount'] ?? 0);
        if (!in_array($amount, self::amounts(), true)) {
            throw new OrderException(t('gift.err.amount'), 'amount');
        }
        $name = trim((string)($in['buyer_name'] ?? ''));
        $email = mb_strtolower(trim((string)($in['buyer_email'] ?? '')));
        if (mb_strlen($name) < 3) {
            throw new OrderException(t('checkout.err.name'), 'buyer_name');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new OrderException(t('checkout.err.email'), 'buyer_email');
        }
        $rEmail = mb_strtolower(trim((string)($in['recipient_email'] ?? '')));
        if ($rEmail !== '' && !filter_var($rEmail, FILTER_VALIDATE_EMAIL)) {
            throw new OrderException(t('gift.err.recipient_email'), 'recipient_email');
        }
        if (empty($in['terms'])) {
            throw new OrderException(t('gift.err.terms'), 'terms');
        }
        $token = bin2hex(random_bytes(20));
        $id = App::db()->insert('gift_orders', [
            'token' => $token, 'status' => 'pending', 'amount_cents' => $amount,
            'buyer_name' => mb_substr($name, 0, 150), 'buyer_email' => $email,
            'recipient_name' => trim((string)($in['recipient_name'] ?? '')) !== '' ? mb_substr(trim((string)$in['recipient_name']), 0, 150) : null,
            'recipient_email' => $rEmail !== '' ? $rEmail : null,
            'message' => trim((string)($in['message'] ?? '')) !== '' ? mb_substr(trim((string)$in['message']), 0, 400) : null,
            'locale' => I18n::locale(), 'created_at' => now(),
        ]);
        return App::db()->one('SELECT * FROM gift_orders WHERE id = ?', [$id]);
    }

    /** Sesiunea de plata Stripe pentru un card cadou; returneaza adresa de redirectionare. */
    public static function checkoutUrl(array $go): string
    {
        $label = 'Card cadou FUMURI ' . money((int)$go['amount_cents']);
        $s = Stripe::request('POST', '/checkout/sessions', [
            'mode' => 'payment',
            'locale' => in_array($go['locale'], ['ro', 'hu', 'en'], true) ? $go['locale'] : 'ro',
            'client_reference_id' => 'GIFT-' . $go['id'],
            'customer_email' => $go['buyer_email'],
            'success_url' => abs_url('/card-cadou/' . $go['token'], [], $go['locale']) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => abs_url('/card-cadou', ['anulat' => 1], $go['locale']),
            'expires_at' => time() + 31 * 60,
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => 'ron', 'unit_amount' => (int)$go['amount_cents'], 'product_data' => ['name' => $label]]]],
            'metadata' => ['gift_order_id' => (string)$go['id']],
            'payment_intent_data' => ['description' => $label, 'metadata' => ['gift_order_id' => (string)$go['id']]],
        ], 'fumuri-gift-' . $go['id'] . '-' . substr($go['token'], 0, 16));
        App::db()->update('gift_orders', ['stripe_session_id' => $s['id']], 'id = ?', [(int)$go['id']]);
        return (string)$s['url'];
    }

    /** Plata confirmata: emite cardul (o singura data) si trimite emailurile. */
    public static function applyPaidSession(array $session): string
    {
        $id = (int)($session['metadata']['gift_order_id'] ?? 0);
        if ($id <= 0 || ($session['payment_status'] ?? '') !== 'paid') {
            return 'gift: not paid';
        }
        $db = App::db();
        $issued = $db->tx(static function (Db $db) use ($id, $session): string {
            $go = $db->one('SELECT * FROM gift_orders WHERE id = ? FOR UPDATE', [$id]);
            if (!$go || ($go['stripe_session_id'] && $go['stripe_session_id'] !== ($session['id'] ?? ''))) {
                return 'gift: order not found for session';
            }
            if ($go['status'] === 'paid') {
                return 'gift: already paid';
            }
            if ($go['status'] === 'refunded') {
                return 'gift: refunded';
            }
            if (strtolower((string)($session['currency'] ?? '')) !== 'ron' || (int)($session['amount_total'] ?? 0) !== (int)$go['amount_cents']) {
                App::log('payments', 'Card cadou: suma platita nu corespunde', ['gift_order' => $id, 'paid' => $session['amount_total'] ?? null, 'expected' => $go['amount_cents']]);
                return 'gift: amount mismatch';
            }
            $codes = Club::issueGiftCards(1, (int)$go['amount_cents'], 'Cumpărat online de ' . $go['buyer_name'], self::expiryFor(time()), null);
            $cardId = (int)$db->val('SELECT id FROM gift_cards WHERE code = ?', [Club::normalizeGiftCode($codes[0])]);
            $db->update('gift_orders', [
                'status' => 'paid', 'gift_card_id' => $cardId, 'paid_at' => now(), 'livemode' => !empty($session['livemode']) ? 1 : 0,
                'stripe_payment_intent' => (string)($session['payment_intent'] ?? '') ?: null,
            ], 'id = ?', [$id]);
            return 'issued';
        });
        if ($issued === 'issued') {
            self::notify($db->one('SELECT * FROM gift_orders WHERE id = ?', [$id]));
            return 'gift: paid';
        }
        return $issued;
    }

    public static function applyExpiredSession(array $session): string
    {
        $id = (int)($session['metadata']['gift_order_id'] ?? 0);
        $n = App::db()->run("UPDATE gift_orders SET status = 'expired' WHERE id = ? AND status = 'pending' AND stripe_session_id = ?", [$id, (string)($session['id'] ?? '')])->rowCount();
        return $n ? 'gift: expired' : 'gift: nothing to expire';
    }

    /** Rambursare din contul Stripe: cardul nefolosit este anulat; daca a fost deja folosit, se semnaleaza. */
    public static function applyRefund(array $charge): ?string
    {
        $pi = (string)($charge['payment_intent'] ?? '');
        $go = $pi !== '' ? App::db()->one('SELECT * FROM gift_orders WHERE stripe_payment_intent = ?', [$pi]) : null;
        if (!$go) {
            return null;
        }
        if ((int)($charge['amount_refunded'] ?? 0) < (int)$go['amount_cents']) {
            return 'gift: partial refund ignored';
        }
        $voided = $go['gift_card_id'] ? App::db()->run("UPDATE gift_cards SET status = 'void' WHERE id = ? AND status = 'active'", [(int)$go['gift_card_id']])->rowCount() : 0;
        App::db()->update('gift_orders', ['status' => 'refunded'], 'id = ?', [(int)$go['id']]);
        if (!$voided) {
            App::log('payments', 'Card cadou rambursat dupa ce fusese deja folosit: corectati manual soldul membrului', ['gift_order' => $go['id']]);
            return 'gift: refunded, card already used';
        }
        return 'gift: refunded, card voided';
    }

    /** Variabilele comune emailurilor despre card. */
    private static function vars(array $go, array $card): array
    {
        return [
            'code' => Club::formatGiftCode($card['code']),
            'amount' => money((int)$card['amount_cents']),
            'expires_block' => $card['expires_at'] ? '<br><span style="font-size:13px;color:#8a8079">' . e(t('mail.gift.valid_until', ['date' => date('d.m.Y', strtotime($card['expires_at']))])) . '</span>' : '',
            'club_url' => abs_url('/club', [], $go['locale']),
            'card_url' => abs_url('/card-cadou/' . $go['token'], [], $go['locale']),
            'buyer_name' => $go['buyer_name'],
            'buyer_first_name' => explode(' ', trim((string)$go['buyer_name']))[0] ?: $go['buyer_name'],
        ];
    }

    private static function notify(array $go): void
    {
        $card = self::card($go);
        if (!$card) {
            return;
        }
        try {
            // Emailurile se scriu in limba in care a fost cumparat cardul.
            I18n::in((string)$go['locale'], static function () use ($go, $card): void {
                $vars = self::vars($go, $card);
                $toRecipient = $go['recipient_email'] && $go['recipient_email'] !== $go['buyer_email'];
                $vars['recipient_block'] = $toRecipient ? '<p>' . str_replace('%email%', '<strong>' . e($go['recipient_email']) . '</strong>', e(t('mail.gift.sent_to', ['email' => '%email%']))) . '</p>' : '';
                Mailer::sendTemplate('gift_card_buyer', $go['buyer_email'], $vars, ['expires_block', 'recipient_block'], null, (string)Settings::get('business.email', ''));
                if ($toRecipient) {
                    $vars['message_block'] = $go['message'] ? '<p class="box">' . nl2br(e($go['message'])) . '</p>' : '';
                    Mailer::sendTemplate('gift_card_recipient', $go['recipient_email'], $vars, ['expires_block', 'message_block'], null, (string)Settings::get('business.email', ''));
                }
            });
        } catch (\Throwable $e) {
            App::log('mail', 'Card cadou: email esuat: ' . $e->getMessage());
        }
    }
}
