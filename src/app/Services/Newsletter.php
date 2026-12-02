<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Core\Mailer;
use Fumuri\Core\Settings;
use Fumuri\Core\View;

/**
 * Campanii de email catre clientii care au acceptat comunicari comerciale.
 * Destinatarii sunt "fotografiati" la pornire; trimiterea se face in loturi mici, din sarcina cron,
 * ca sa nu depaseasca limitele hostingului. Fiecare mesaj are link de dezabonare; acordul este
 * verificat din nou in momentul trimiterii.
 */
final class Newsletter
{
    public const SEGMENTS = ['toti' => 'Toți clienții cu acord de marketing'] + Customers::SEGMENTS;
    public const STATUSES = ['draft' => 'Ciornă', 'sending' => 'Se trimite', 'sent' => 'Trimisă', 'cancelled' => 'Oprită'];

    /** Conditia destinatarilor unui segment: mereu doar cei cu acord. @return array{0:string,1:array} */
    private static function audience(string $segment): array
    {
        [$w, $p] = Customers::segmentWhere($segment);
        return ["c.marketing_opt_in = 1 AND c.email NOT LIKE '%@anonim.invalid' AND ($w)", $p];
    }

    public static function countAudience(string $segment): int
    {
        [$w, $p] = self::audience($segment);
        return (int)App::db()->val("SELECT COUNT(*) FROM customers c WHERE $w", $p);
    }

    public static function find(int $id): ?array
    {
        return App::db()->one('SELECT * FROM email_campaigns WHERE id = ?', [$id]);
    }

    /** HTML-ul final al unui mesaj: continutul campaniei + subsolul obligatoriu cu dezabonarea. */
    public static function render(array $campaign, string $firstName, string $unsubscribeUrl): string
    {
        $body = Mailer::renderTemplate((string)$campaign['body'], ['first_name' => $firstName]);
        $body .= '<p style="font-size:13px;color:#8a8079;margin-top:28px">Primești acest mesaj pentru că ai acceptat să primești comunicări de la FUMURI. '
            . '<a href="' . e($unsubscribeUrl) . '">Nu mai vreau astfel de mesaje</a>.</p>';
        return View::partial('emails/layout', ['subject' => (string)$campaign['subject'], 'body' => $body]);
    }

    /** Trimite un exemplar de proba (nu schimba starea campaniei). */
    public static function sendTest(array $campaign, string $to, string $name): bool
    {
        $html = self::render($campaign, explode(' ', trim($name))[0] ?: 'Client', abs_url('/'));
        return Mailer::send($to, '[Probă] ' . $campaign['subject'], $html, 'newsletter_test', null, (string)Settings::get('business.email', ''));
    }

    /**
     * Porneste trimiterea: fixeaza lista destinatarilor si trece campania in "sending".
     * @return int numarul destinatarilor
     */
    public static function start(int $id): int
    {
        return (int)App::db()->tx(static function (Db $db) use ($id): int {
            $c = $db->one('SELECT * FROM email_campaigns WHERE id = ? FOR UPDATE', [$id]);
            if (!$c || $c['status'] !== 'draft') {
                throw new OrderException('Doar o ciornă poate fi trimisă.');
            }
            [$w, $p] = self::audience((string)$c['segment']);
            $db->run("INSERT IGNORE INTO email_campaign_recipients (campaign_id, customer_id, email, status) SELECT ?, c.id, c.email, 'pending' FROM customers c WHERE $w", array_merge([$id], $p));
            $total = (int)$db->val('SELECT COUNT(*) FROM email_campaign_recipients WHERE campaign_id = ?', [$id]);
            if ($total === 0) {
                throw new OrderException('Niciun client din segmentul ales nu are acord de marketing.');
            }
            $db->update('email_campaigns', ['status' => 'sending', 'total' => $total, 'started_at' => now(), 'updated_at' => now()], 'id = ?', [$id]);
            return $total;
        });
    }

    public static function cancel(int $id): bool
    {
        $n = App::db()->run("UPDATE email_campaigns SET status = 'cancelled', finished_at = ?, updated_at = ? WHERE id = ? AND status = 'sending'", [now(), now(), $id])->rowCount();
        if ($n) {
            App::db()->run("UPDATE email_campaign_recipients SET status = 'skipped' WHERE campaign_id = ? AND status = 'pending'", [$id]);
        }
        return (bool)$n;
    }

    /**
     * Trimite urmatorul lot (apelat din cron). Un destinatar este "revendicat" inainte de trimitere,
     * deci doua rulari simultane nu ii trimit de doua ori.
     * @return int mesaje trimise
     */
    public static function sendBatch(): int
    {
        $db = App::db();
        // Destinatarii ramasi "in trimitere" de la o rulare intrerupta nu se retrimit (ar risca un mesaj dublu): se marcheaza esuati.
        $db->run("UPDATE email_campaign_recipients SET status = 'failed' WHERE status = 'sending' AND sent_at < ?", [date('Y-m-d H:i:s', time() - 1800)]);
        $limit = max(5, min(200, Settings::int('newsletter.batch', 30)));
        $sentTotal = 0;
        foreach ($db->all("SELECT * FROM email_campaigns WHERE status = 'sending' ORDER BY id LIMIT 3") as $c) {
            $cid = (int)$c['id'];
            $rows = $db->all(
                "SELECT r.id, r.customer_id, r.email, cu.name, cu.marketing_opt_in, cu.email AS current_email FROM email_campaign_recipients r
                 LEFT JOIN customers cu ON cu.id = r.customer_id WHERE r.campaign_id = ? AND r.status = 'pending' ORDER BY r.id LIMIT " . ($limit - $sentTotal),
                [$cid]
            );
            foreach ($rows as $r) {
                if ($db->run("UPDATE email_campaign_recipients SET status = 'sending', sent_at = ? WHERE id = ? AND status = 'pending'", [now(), (int)$r['id']])->rowCount() !== 1) {
                    continue;
                }
                // acordul se verifica din nou: clientul s-a putut dezabona sau i-au fost sterse datele intre timp
                if ((int)($r['marketing_opt_in'] ?? 0) !== 1 || $r['current_email'] !== $r['email']) {
                    $db->run("UPDATE email_campaign_recipients SET status = 'skipped' WHERE id = ?", [(int)$r['id']]);
                    continue;
                }
                $ok = false;
                try {
                    $first = explode(' ', trim((string)$r['name']))[0] ?: '';
                    $ok = Mailer::send((string)$r['email'], (string)$c['subject'], self::render($c, $first, Automation::unsubscribeUrl((int)$r['customer_id'])), 'newsletter', null, (string)Settings::get('business.email', ''));
                } catch (\Throwable $e) {
                    App::log('mail', 'Newsletter: ' . $e->getMessage());
                }
                $db->run('UPDATE email_campaign_recipients SET status = ?, sent_at = ? WHERE id = ?', [$ok ? 'sent' : 'failed', now(), (int)$r['id']]);
                $db->run('UPDATE email_campaigns SET ' . ($ok ? 'sent = sent + 1' : 'failed = failed + 1') . ' WHERE id = ?', [$cid]);
                $sentTotal += $ok ? 1 : 0;
            }
            if (!$db->val("SELECT 1 FROM email_campaign_recipients WHERE campaign_id = ? AND status IN ('pending','sending') LIMIT 1", [$cid])) {
                $db->run("UPDATE email_campaigns SET status = 'sent', finished_at = ?, updated_at = ? WHERE id = ? AND status = 'sending'", [now(), now(), $cid]);
            }
            if ($sentTotal >= $limit) {
                break;
            }
        }
        return $sentTotal;
    }

    /** Numaratoarea destinatarilor pe stari. @return array<string,int> */
    public static function progress(int $id): array
    {
        $out = ['pending' => 0, 'sending' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];
        foreach (App::db()->all('SELECT status, COUNT(*) AS n FROM email_campaign_recipients WHERE campaign_id = ? GROUP BY status', [$id]) as $r) {
            $out[$r['status']] = (int)$r['n'];
        }
        return $out;
    }
}
