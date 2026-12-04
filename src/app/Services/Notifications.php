<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Mailer;
use Fumuri\Core\Settings;

/** Emailuri tranzactionale catre client si catre restaurant. */
final class Notifications
{
    private const RAW = ['items_table', 'totals_table', 'address_block', 'notes_block', 'cancel_reason_block'];

    public static function vars(array $o): array
    {
        $items = Orders::items((int)$o['id'], true);
        $rows = '';
        foreach ($items as $it) {
            $opts = '';
            foreach ($it['option_items'] as $op) {
                $opts .= '<br><span style="color:#8a8079;font-size:13px">+ ' . e($op['name']) . '</span>';
            }
            $size = $it['weight_grams'] ? ' <span style="color:#8a8079">(' . (int)$it['weight_grams'] . ' g)</span>' : '';
            $rows .= '<tr><td style="padding:10px 0;border-bottom:1px solid #e7ded1">' . e(qty_label($it['qty'], $it['unit_type'] ?? null)) . ' × <strong>' . e($it['name']) . '</strong>' . $size
                . ($it['category'] !== '' ? '<br><span style="color:#8a8079;font-size:13px">' . e($it['category']) . '</span>' : '') . $opts . '</td>'
                . '<td style="padding:10px 0;border-bottom:1px solid #e7ded1;text-align:right;white-space:nowrap">' . e(money((int)$it['line_total_cents'])) . '</td></tr>';
        }
        $itemsTable = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:18px 0 6px">' . $rows . '</table>';

        $tot = '<tr><td style="padding:4px 0">' . e(t('cart.subtotal')) . '</td><td style="padding:4px 0;text-align:right">' . e(money((int)$o['subtotal_cents'])) . '</td></tr>';
        foreach (json_decode((string)$o['discounts'], true) ?: [] as $d) {
            $tot .= '<tr><td style="padding:4px 0">' . e($d['label']) . '</td><td style="padding:4px 0;text-align:right">−' . e(money((int)$d['amount'])) . '</td></tr>';
        }
        if ((int)$o['delivery_fee_cents'] > 0) {
            $tot .= '<tr><td style="padding:4px 0">' . e(t('checkout.delivery_fee')) . '</td><td style="padding:4px 0;text-align:right">' . e(money((int)$o['delivery_fee_cents'])) . '</td></tr>';
        }
        $tot .= '<tr><td style="padding:10px 0 4px;font-size:18px"><strong>' . e(t('cart.total')) . '</strong></td><td style="padding:10px 0 4px;text-align:right;font-size:18px"><strong>' . e(money((int)$o['total_cents'])) . '</strong></td></tr>';
        $totalsTable = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 18px">' . $tot . '</table>';

        $addr = '';
        if ($o['fulfillment'] === 'delivery') {
            $addr = '<br>' . e($o['delivery_address']) . ', ' . e($o['delivery_city']) . ($o['delivery_notes'] ? '<br>' . e($o['delivery_notes']) : '');
        } elseif (Settings::get('business.address')) {
            $addr = '<br>' . e(Settings::get('business.address')) . ', ' . e(Settings::get('business.city'));
        }
        $phone = (string)Settings::get('business.phone', '');
        $first = explode(' ', trim((string)$o['customer_name']))[0] ?? '';
        return [
            'order_number' => $o['number'],
            'customer_name' => $o['customer_name'],
            'customer_first_name' => $first,
            'customer_email' => $o['customer_email'],
            'customer_phone' => $o['customer_phone'],
            'customer_phone_raw' => preg_replace('/[^0-9+]/', '', (string)$o['customer_phone']),
            'fulfillment_label' => t($o['fulfillment'] === 'delivery' ? 'order.delivery' : 'order.pickup'),
            'pickup_when' => Orders::whenLabel($o),
            'pickup_when_short' => Orders::whenLabel($o, true),
            'address_block' => $addr,
            'items_table' => $itemsTable,
            'totals_table' => $totalsTable,
            'total' => money((int)$o['total_cents']),
            'paid_amount' => money((int)$o['paid_cents']),
            'payment_info' => Orders::paymentInfo($o),
            'notes_block' => $o['notes'] ? '<p><strong>' . e(t('mail.notes')) . '</strong><br>' . nl2br(e($o['notes'])) . '</p>' : '',
            'order_url' => abs_url('/comanda/' . $o['token'], [], $o['locale']),
            'admin_order_url' => App::origin() . admin_url('comenzi/' . $o['id']),
            'business_phone' => $phone,
            'business_phone_raw' => preg_replace('/[^0-9+]/', '', $phone),
        ];
    }

    private static function withLocale(string $locale, callable $fn): void
    {
        // Emailul catre client se scrie in limba in care a comandat.
        try {
            I18n::in($locale, $fn);
        } catch (\Throwable $e) {
            App::log('mail', 'Notificare esuata: ' . $e->getMessage());
        }
    }

    private static function notifyRestaurant(array $o, array $vars): void
    {
        // Restaurantul primeste mereu emailul in romana, indiferent de limba clientului.
        I18n::in(I18n::DEFAULT, static function () use ($o, $vars): void {
            $vars = ['paid_amount' => $vars['paid_amount'] ?? ''] + self::vars($o) + $vars;
            $list = Settings::get('orders.notify_emails', []);
            foreach (is_array($list) ? $list : [] as $to) {
                Mailer::sendTemplate('admin_new_order', (string)$to, $vars, self::RAW, (int)$o['id'], $o['customer_email']);
            }
        });
    }

    /** Comanda fara plata online: confirmare imediata. */
    public static function orderPlaced(array $o): void
    {
        self::withLocale($o['locale'], static function () use ($o): void {
            $vars = self::vars($o);
            if (Mailer::sendTemplate('order_received', $o['customer_email'], $vars, self::RAW, (int)$o['id'], (string)Settings::get('business.email', ''))) {
                App::db()->update('orders', ['confirmation_sent_at' => now()], 'id = ?', [(int)$o['id']]);
            }
            self::notifyRestaurant($o, $vars);
        });
    }

    /** Comanda cu plata online confirmata. */
    public static function orderPaid(array $o, int $amountCents): void
    {
        self::withLocale($o['locale'], static function () use ($o, $amountCents): void {
            $vars = self::vars($o);
            $vars['paid_amount'] = money($amountCents);
            if (Mailer::sendTemplate('order_paid', $o['customer_email'], $vars, self::RAW, (int)$o['id'], (string)Settings::get('business.email', ''))) {
                App::db()->update('orders', ['confirmation_sent_at' => now()], 'id = ?', [(int)$o['id']]);
            }
            self::notifyRestaurant($o, $vars);
        });
    }

    public static function statusChanged(array $o, string $from, string $to, ?string $note): void
    {
        if (!in_array($to, ['ready', 'cancelled'], true) || $from === 'pending_payment') {
            return;
        }
        self::withLocale($o['locale'], static function () use ($o, $to, $note): void {
            $vars = self::vars($o);
            $vars['cancel_reason_block'] = $note ? '<p class="box">' . e($note) . '</p>' : '';
            Mailer::sendTemplate($to === 'ready' ? 'order_ready' : 'order_cancelled', $o['customer_email'], $vars, self::RAW, (int)$o['id'], (string)Settings::get('business.email', ''));
        });
    }

    /** Reamintire cu o zi inainte de ridicare / livrare. */
    public static function orderReminder(array $o): void
    {
        self::withLocale($o['locale'], static function () use ($o): void {
            Mailer::sendTemplate('order_reminder', $o['customer_email'], self::vars($o), self::RAW, (int)$o['id'], (string)Settings::get('business.email', ''));
        });
    }

    /** Cerere de recenzie (comunicare comerciala: doar cu acordul clientului, cu link de dezabonare). */
    public static function reviewRequest(array $o, string $reviewUrl, string $unsubscribeUrl): void
    {
        self::withLocale($o['locale'], static function () use ($o, $reviewUrl, $unsubscribeUrl): void {
            $vars = self::vars($o) + ['review_url' => $reviewUrl, 'unsubscribe_url' => $unsubscribeUrl];
            Mailer::sendTemplate('order_review', $o['customer_email'], $vars, self::RAW, (int)$o['id'], (string)Settings::get('business.email', ''));
        });
    }

    /** Retrimite confirmarea catre client (din administrare). */
    public static function resendConfirmation(array $o): bool
    {
        $ok = false;
        self::withLocale($o['locale'], static function () use ($o, &$ok): void {
            $key = (int)$o['paid_cents'] > 0 ? 'order_paid' : 'order_received';
            $ok = Mailer::sendTemplate($key, $o['customer_email'], self::vars($o), self::RAW, (int)$o['id'], (string)Settings::get('business.email', ''));
        });
        return $ok;
    }
}
