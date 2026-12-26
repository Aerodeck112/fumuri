<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Settings;
use Fumuri\Services\Orders;
use Fumuri\Services\Seo;

final class SystemController extends Controller
{
    public function sitemap(Request $req): never
    {
        header('Cache-Control: public, max-age=3600');
        Response::text(Seo::sitemapXml(), 'application/xml');
    }

    /** Fisierul de verificare Google Search Console (numele lui se salveaza in Marketing). */
    public function gscFile(Request $req): never
    {
        $file = (string)Settings::get('tracking.gsc_file', '');
        if ($file === '' || !hash_equals($file, (string)$req->params['gsc'])) {
            Response::notFound();
        }
        Response::text('google-site-verification: ' . $file, 'text/html');
    }

    public function robots(Request $req): never
    {
        header('Cache-Control: public, max-age=3600');
        Response::text(Seo::robotsTxt());
    }

    /** Rezumatul site-ului pentru asistentii AI (date de contact, program, pagini, intrebari frecvente). */
    public function llms(Request $req): never
    {
        header('Cache-Control: public, max-age=3600');
        header('X-Robots-Tag: noindex');
        Response::text(Seo::llmsTxt(), 'text/markdown');
    }

    /** Acelasi rezumat, plus meniul complet cu preturi si gramaje. */
    public function llmsFull(Request $req): never
    {
        header('Cache-Control: public, max-age=3600');
        header('X-Robots-Tag: noindex');
        Response::text(Seo::llmsTxt(true), 'text/markdown');
    }

    /** Fisierul-cheie IndexNow: dovedeste ca site-ul este cel care anunta adresele schimbate. */
    public function indexNowKey(Request $req): never
    {
        $key = Seo::indexNowKey();
        if ($key === '' || !hash_equals('indexnow-' . $key . '.txt', (string)$req->params['indexnow'])) {
            Response::notFound();
        }
        Response::text($key);
    }

    public function merchantFeed(Request $req): never
    {
        header('Cache-Control: public, max-age=1800');
        Response::text(Seo::merchantFeed(), 'application/xml');
    }

    public function manifest(Request $req): never
    {
        $b = base_path();
        header('Cache-Control: public, max-age=86400');
        Response::text((string)json_encode([
            'name' => 'FUMURI – No smoke, no fun',
            'short_name' => 'FUMURI',
            'start_url' => $b . '/',
            'display' => 'standalone',
            'background_color' => '#141110',
            'theme_color' => '#141110',
            'lang' => 'ro',
            'icons' => [
                ['src' => $b . '/assets/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => $b . '/assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => $b . '/assets/img/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'application/manifest+json');
    }

    /**
     * Sarcini periodice. Se apeleaza din cPanel > Cron Jobs, la 5 minute:
     *   wget -q -O /dev/null "https://domeniu.ro/cron/CHEIE"
     * Fara cron, aceleasi sarcini ruleaza automat la vizitele pe site.
     */
    public function cron(Request $req): never
    {
        $key = (string)Settings::get('cron.key', '');
        if ($key === '' || !hash_equals($key, (string)$req->params['key'])) {
            Response::text('forbidden', 'text/plain', 403);
        }
        $out = [];
        foreach (\Fumuri\Services\Maintenance::run() as $k => $v) {
            $out[] = $k . '=' . $v;
        }
        Settings::set('cron.last_run', now());
        Response::text(implode("\n", $out) . "\nok\n");
    }
}
