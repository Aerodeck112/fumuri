<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Settings;

/**
 * Emailuri automate, trimise de sarcina periodica (cron):
 *  - reamintirea ridicarii: cu o zi inainte, dupa ora stabilita (mesaj de serviciu, legat de comanda);
 *  - cererea de recenzie: dupa finalizarea comenzii, doar clientilor care au acceptat comunicari comerciale,
 *    cel mult o data la 180 de zile, cu link de dezabonare.
 * Fiecare email se trimite o singura data per comanda (coloana *_sent_at este "revendicata" inainte de trimitere).
 */
final class Automation
{
    private const BATCH = 40;

    /** @return array{reminders:int,reviews:int} */
    public static function run(): array
    {
        $out = ['reminders' => 0, 'reviews' => 0];
        try {
            $out['reminders'] = self::reminders();
            $out['reviews'] = self::reviews();
        } catch (\Throwable $e) {
            App::log('error', 'Automation: ' . $e->getMessage());
        }
        return $out;
    }

    public static function reminders(): int
    {
        if (!Settings::bool('automation.reminder_enabled', false)) {
            return 0;
        }
        $hour = max(0, min(23, Settings::int('automation.reminder_hour', 17)));
        if ((int)date('G') < $hour) {
            return 0;
        }
        $db = App::db();
        $rows = $db->all(
            "SELECT * FROM orders WHERE pickup_day = ? AND status IN ('new','confirmed','preparing','ready') AND reminder_sent_at IS NULL AND created_at < ?
             ORDER BY id LIMIT " . self::BATCH,
            [date('Y-m-d', strtotime('+1 day')), date('Y-m-d H:i:s', time() - 2 * 3600)]
        );
        $n = 0;
        foreach ($rows as $o) {
            // revendicare atomica: doua rulari simultane nu trimit acelasi email de doua ori
            if ($db->run('UPDATE orders SET reminder_sent_at = ? WHERE id = ? AND reminder_sent_at IS NULL', [now(), (int)$o['id']])->rowCount() !== 1) {
                continue;
            }
            Notifications::orderReminder($o);
            $n++;
        }
        return $n;
    }

    public static function reviews(): int
    {
        $url = trim((string)Settings::get('business.review_url', ''));
        if (!Settings::bool('automation.review_enabled', false) || $url === '') {
            return 0;
        }
        $delay = max(1, min(720, Settings::int('automation.review_delay_hours', 24)));
        $db = App::db();
        $rows = $db->all(
            "SELECT o.*, c.id AS cid FROM orders o JOIN customers c ON c.email = o.customer_email AND c.marketing_opt_in = 1
             WHERE o.status = 'completed' AND o.review_sent_at IS NULL AND o.completed_at <= ? AND o.completed_at >= ?
               AND NOT EXISTS (SELECT 1 FROM orders p WHERE p.customer_email = o.customer_email AND p.review_sent_at >= ?)
             ORDER BY o.id LIMIT " . self::BATCH,
            [date('Y-m-d H:i:s', time() - $delay * 3600), date('Y-m-d H:i:s', time() - 14 * 86400), date('Y-m-d H:i:s', time() - 180 * 86400)]
        );
        $n = 0;
        $done = [];
        foreach ($rows as $o) {
            $email = (string)$o['customer_email'];
            if (isset($done[$email])) {
                // alta comanda a aceluiasi client in acelasi lot: se marcheaza, fara al doilea email
                $db->run('UPDATE orders SET review_sent_at = ? WHERE id = ? AND review_sent_at IS NULL', [now(), (int)$o['id']]);
                continue;
            }
            if ($db->run('UPDATE orders SET review_sent_at = ? WHERE id = ? AND review_sent_at IS NULL', [now(), (int)$o['id']])->rowCount() !== 1) {
                continue;
            }
            $done[$email] = true;
            Notifications::reviewRequest($o, $url, self::unsubscribeUrl((int)$o['cid'], (string)$o['locale']));
            $n++;
        }
        return $n;
    }

    /** Semnatura linkului de dezabonare (nu poate fi ghicita fara cheia aplicatiei). */
    public static function signature(int $customerId): string
    {
        return substr(hash_hmac('sha256', 'unsubscribe|' . $customerId, (string)App::config('app_key')), 0, 32);
    }

    public static function unsubscribeUrl(int $customerId, string $locale = 'ro'): string
    {
        return abs_url('/dezabonare/' . $customerId . '-' . self::signature($customerId), [], $locale);
    }
}
