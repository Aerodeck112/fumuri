<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Settings;

/**
 * Lista de verificare inainte de lansare: ce mai trebuie completat sau confirmat
 * de administrator (date care nu pot fi inventate de dezvoltator).
 */
final class LaunchChecklist
{
    /** @return array<int,array{state:string,title:string,text:string,url:string}> state: ok | todo | block */
    public static function items(): array
    {
        $db = App::db();
        $out = [];
        $add = static function (bool $ok, string $title, string $text, string $path, bool $blocking = false) use (&$out): void {
            $out[] = ['state' => $ok ? 'ok' : ($blocking ? 'block' : 'todo'), 'title' => $title, 'text' => $text, 'url' => admin_url($path)];
        };

        $address = trim((string)Settings::get('business.address', '')) !== '';
        $add($address, 'Adresa restaurantului', 'Apare în pagina comenzii, în emailuri și în datele pentru Google.', 'setari', true);
        $legal = trim((string)Settings::get('business.legal_name', '')) !== '' && trim((string)Settings::get('business.cui', '')) !== '';
        $add($legal, 'Datele firmei (denumire, CUI, Registrul Comerțului, sediu)', 'Obligatorii în Termeni și condiții și în subsolul site-ului.', 'setari', true);
        $add(trim((string)Settings::get('legal.sal_image', '')) !== '', 'Pictograma ANPC – SAL', 'Descarcă pictograma oficială de pe anpc.ro și încarc-o în Setări generale. Linkul către platforma SAL este deja în subsol.', 'setari#anpc');
        $add(trim((string)Settings::get('tracking.gsc_verification', '')) !== '' || trim((string)Settings::get('tracking.gsc_file', '')) !== '', 'Google Search Console', 'Verifică proprietatea și trimite sitemap-ul, ca Google să indexeze site-ul.', 'marketing#search-console');
        $hours = is_array(Settings::get('business.hours')) && Settings::get('business.hours');
        $add((bool)$hours, 'Programul restaurantului', 'Afișat în subsol, pe pagina de contact și în datele structurate.', 'program');

        $activeCampaigns = (int)$db->val('SELECT COUNT(*) FROM campaigns WHERE is_active = 1');
        $add($activeCampaigns > 0, 'Campanie activă', $activeCampaigns > 0 ? "$activeCampaigns campanii active." : 'Verifică datele (termen-limită, zile de ridicare) și activează campania de Crăciun / Revelion.', 'campanii', true);
        $noPrice = (int)$db->val('SELECT COUNT(*) FROM products WHERE needs_review = 1');
        $add($noPrice === 0, 'Produse de completat', $noPrice === 0 ? 'Toate produsele au datele complete.' : "$noPrice produse au informații lipsă (preț, gramaj sau ingrediente) și sunt ascunse.", 'produse?filtru=review');
        $allergens = (int)$db->val("SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND c.kind IN ('food', 'seasonal') AND p.allergens_confirmed = 0");
        $add($allergens === 0, 'Alergeni confirmați', $allergens === 0 ? 'Toate produsele au alergenii confirmați.' : "$allergens preparate nu au alergenii confirmați. Până la confirmare, site-ul afișează doar ingredientele și îndeamnă clientul să sune.", 'produse?filtru=alergeni');

        $templates = (int)$db->val('SELECT COUNT(*) FROM slot_templates WHERE is_active = 1');
        $add($templates > 0, 'Intervale de ridicare', 'Verifică intervalele orare și numărul maxim de comenzi pe interval.', 'program', true);

        $methods = Settings::bool('pay.pickup.enabled', true) || (Settings::bool('pay.card.enabled') && Stripe::configured()) || Settings::bool('pay.cod.enabled');
        $add($methods, 'Metodă de plată activă', 'Cel puțin o metodă de plată trebuie să fie disponibilă.', 'plati', true);
        if (Settings::bool('pay.card.enabled')) {
            $add(Stripe::configured() && Stripe::webhookSecret() !== '', 'Stripe configurat complet', 'Sunt necesare cheia secretă și secretul webhook-ului.', 'plati', true);
            $add(Stripe::mode() === 'live', 'Stripe în mod LIVE', 'În mod TEST nu se încasează bani reali.', 'plati');
        }

        $mailOk = Settings::get('mail.driver') === 'smtp' ? (bool)Settings::get('mail.host') : Settings::get('mail.driver') !== 'log';
        $add($mailOk, 'Trimitere emailuri', Settings::get('mail.driver') === 'log' ? 'Emailurile sunt doar salvate în jurnal (mod de test).' : 'Trimite un email de test pentru a verifica livrarea.', 'emailuri', true);
        $notify = Settings::get('orders.notify_emails', []);
        $add(is_array($notify) && $notify, 'Adresa care primește comenzile noi', is_array($notify) && $notify ? implode(', ', $notify) : 'Nicio adresă configurată.', 'emailuri');

        $review = (int)$db->val('SELECT COUNT(*) FROM pages WHERE needs_review = 1 AND is_published = 1');
        $add($review === 0, 'Pagini juridice verificate', $review === 0 ? 'Toate paginile au fost verificate.' : "$review pagini sunt modele care trebuie verificate și confirmate (termeni, confidențialitate, anulare...).", 'pagini', true);

        $me = \Fumuri\Core\Auth::user();
        $add($me && (int)$me['totp_enabled'] === 1, 'Autentificare în doi pași pe contul tău', 'Protejează accesul la comenzi și la datele clienților.', 'profil');
        $https = str_starts_with((string)App::config('app_url', ''), 'https://');
        $add($https, 'Site servit prin HTTPS', 'Activează certificatul SSL din cPanel și actualizează adresa site-ului.', 'setari', true);
        $cron = Settings::get('cron.last_run');
        $add($cron && strtotime((string)$cron) > time() - 3600, 'Sarcină programată (cron)', 'Opțional, dar recomandat: eliberează la timp rezervările neplătite.', 'setari');
        $backup = $db->val('SELECT MAX(created_at) FROM backups');
        $add((bool)$backup, 'Primul backup', 'Creează un backup după ce ai terminat configurarea.', 'backup');
        $track = Settings::get('tracking.gtm_id') || Settings::get('tracking.ga4_id');
        $add((bool)$track, 'Google Analytics / Tag Manager', 'Necesare pentru măsurarea campaniei.', 'marketing');
        return $out;
    }

    public static function blocking(): int
    {
        return count(array_filter(self::items(), static fn($i) => $i['state'] === 'block'));
    }
}
