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

    public function robots(Request $req): never
    {
        $base = base_path();
        $lines = [
            'User-agent: *',
            'Disallow: ' . $base . '/control',
            'Disallow: ' . $base . '/cos',
            'Disallow: ' . $base . '/comanda',
            'Disallow: ' . $base . '/plata/',
            'Disallow: ' . $base . '/api/',
            'Disallow: ' . $base . '/cron/',
            'Disallow: ' . $base . '/install/',
            'Allow: ' . $base . '/',
            '',
            'Sitemap: ' . abs_url('/sitemap.xml', [], 'ro'),
        ];
        header('Cache-Control: public, max-age=3600');
        Response::text(implode("\n", $lines) . "\n");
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
        $out[] = 'expired_holds=' . Orders::expireHolds(50);
        // Curatenie: sesiuni vechi, limite de rata expirate, jurnale vechi.
        $n = 0;
        foreach (glob(App::storage('sessions/sess_*')) ?: [] as $f) {
            if (@filemtime($f) < time() - 86400 * 2) {
                @unlink($f) && $n++;
            }
        }
        $out[] = 'sessions_removed=' . $n;
        App::db()->run('DELETE FROM rate_limits WHERE expires_at < ?', [time() - 3600]);
        App::db()->run("DELETE FROM webhook_events WHERE created_at < ?", [date('Y-m-d H:i:s', time() - 86400 * 90)]);
        App::db()->run('DELETE FROM email_log WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400 * 180)]);
        App::db()->run('DELETE FROM audit_log WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400 * 365)]);
        foreach (glob(App::storage('logs/*.log')) ?: [] as $f) {
            if (@filemtime($f) < time() - 86400 * 120) {
                @unlink($f);
            }
        }
        Settings::set('cron.last_run', now());
        Response::text(implode("\n", $out) . "\nok\n");
    }
}
