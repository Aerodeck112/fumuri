<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;
use Fumuri\Services\Seo;

/** Setari SEO: titluri, descrierea primei pagini, verificarea Google Search Console. */
final class SeoController extends AdminController
{
    public const TITLE_WARN = 60;
    public const DESC_WARN = 160;

    public function index(Request $req): string
    {
        $db = App::db();
        $hours = Settings::get('business.hours', []);
        $filled = static fn(string $k): bool => trim((string)Settings::get($k, '')) !== '';
        $s = [
            'title_suffix' => trim((string)Settings::get('seo.title_suffix', '')),
            'home_title' => (string)Settings::get('seo.home_title', ''),
            'home_description' => (string)Settings::get('seo.home_description', ''),
            'gsc_verification' => (string)Settings::get('tracking.gsc_verification', ''),
            'ai_access' => Seo::aiAccess(),
        ];
        $food = "FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND c.kind = 'food'";
        return $this->view('seo', [
            'title' => 'SEO',
            's' => array_filter($this->old(), 'is_string') + $s,
            'links' => [
                'Harta site-ului (sitemap)' => abs_url('/sitemap.xml', [], 'ro'),
                'Reguli pentru roboți (robots.txt)' => abs_url('/robots.txt', [], 'ro'),
                'Feed de produse pentru Google Merchant' => abs_url('/feed/google-merchant.xml', [], 'ro'),
                'Rezumat pentru asistenții AI (llms.txt)' => abs_url('/llms.txt', [], 'ro'),
                'Meniul complet pentru asistenții AI (llms-full.txt)' => abs_url('/llms-full.txt', [], 'ro'),
            ],
            'indexNow' => ['ready' => Seo::indexNowKey() !== '', 'last' => is_array(Settings::get('seo.indexnow_last')) ? Settings::get('seo.indexnow_last') : null],
            'social' => array_filter(['Facebook' => (string)Settings::get('business.facebook', ''), 'Instagram' => (string)Settings::get('business.instagram', ''), 'TikTok' => (string)Settings::get('business.tiktok', '')]),
            'checks' => [
                'productsNoImage' => (int)$db->val("SELECT COUNT(*) $food AND (p.image IS NULL OR p.image = '')"),
                'productsNoSeo' => (int)$db->val("SELECT COUNT(*) $food AND (p.seo_description IS NULL OR p.seo_description = '')"),
                'productsTotal' => (int)$db->val("SELECT COUNT(*) $food"),
                'campaignsNoSeo' => $db->all("SELECT id, name, is_active FROM campaigns WHERE seo_title IS NULL OR seo_title = '' OR seo_description IS NULL OR seo_description = '' ORDER BY sort, id"),
                'campaignsTotal' => (int)$db->val('SELECT COUNT(*) FROM campaigns'),
                'address' => $filled('business.address') && $filled('business.city'),
                'geo' => is_numeric(Settings::get('business.geo_lat')) && is_numeric(Settings::get('business.geo_lng')),
                'phone' => $filled('business.phone'),
                'maps' => $filled('business.maps_url'),
                'social' => $filled('business.facebook') || $filled('business.instagram') || $filled('business.tiktok'),
                'hours' => is_array($hours) && count($hours) > 0,
                'pagesReview' => (int)$db->val('SELECT COUNT(*) FROM pages WHERE is_published = 1 AND needs_review = 1'),
                'https' => str_starts_with((string)App::config('app_url', ''), 'https://'),
            ],
        ]);
    }

    public function save(Request $req): never
    {
        $suffix = $this->line($req->str('title_suffix', 61));
        if (mb_strlen($suffix) > 60) {
            $this->fail('seo', 'Sufixul titlurilor poate avea cel mult 60 de caractere.', $_POST);
        }
        $homeTitle = $this->line($req->str('home_title', 191));
        if ($homeTitle === '' || mb_strlen($homeTitle) > 190) {
            $this->fail('seo', 'Titlul primei pagini este obligatoriu și poate avea cel mult 190 de caractere.', $_POST);
        }
        $homeDesc = $this->line($req->str('home_description', 321));
        if ($homeDesc === '' || mb_strlen($homeDesc) > 320) {
            $this->fail('seo', 'Descrierea primei pagini este obligatorie și poate avea cel mult 320 de caractere.', $_POST);
        }
        // Google ofera o eticheta <meta ... content="COD">: pastram doar codul.
        $gsc = $req->str('gsc_verification', 600);
        if (preg_match('/content\s*=\s*["\']\s*([^"\']+?)\s*["\']/i', $gsc, $m)) {
            $gsc = $m[1];
        }
        if ($gsc !== '' && !preg_match('/^[A-Za-z0-9_-]{20,120}$/', $gsc)) {
            $this->fail('seo', 'Codul de verificare Google nu pare corect. Lipește eticheta <meta> primită de la Google sau doar valoarea din content="…".', array_diff_key($_POST, ['gsc_verification' => 1]));
        }

        // Sufixul se lipeste direct dupa titlu, de aceea incepe mereu cu un spatiu.
        Settings::set('seo.title_suffix', $suffix !== '' ? ' ' . $suffix : '');
        Settings::set('seo.home_title', $homeTitle);
        Settings::set('seo.home_description', $homeDesc);
        Settings::set('tracking.gsc_verification', $gsc);
        $ai = $req->str('ai_access', 10);
        Settings::set('seo.ai_access', isset(Seo::AI_ACCESS[$ai]) ? $ai : 'all');
        $this->audit('seo.saved', 'setting', 'seo', ['gsc' => $gsc !== '', 'ai' => Seo::aiAccess()]);

        $warn = [];
        if (mb_strlen($homeTitle) > self::TITLE_WARN) {
            $warn[] = 'titlul primei pagini are ' . mb_strlen($homeTitle) . ' de caractere (Google afișează cam ' . self::TITLE_WARN . ')';
        }
        if (mb_strlen($homeDesc) > self::DESC_WARN) {
            $warn[] = 'descrierea are ' . mb_strlen($homeDesc) . ' de caractere (Google afișează cam ' . self::DESC_WARN . ')';
        }
        if ($warn) {
            $this->to('seo', 'Setările SEO au fost salvate. De știut: ' . implode('; ', $warn) . '. Restul textului poate fi tăiat în rezultatele căutării.', 'warning');
        }
        $this->to('seo', 'Setările SEO au fost salvate.');
    }

    /** Trimite adresele din harta site-ului catre motoarele de cautare care folosesc IndexNow (Bing si altele). */
    public function indexNow(Request $req): never
    {
        $r = Seo::indexNowSubmit();
        $this->audit('seo.indexnow', 'setting', 'seo', ['status' => $r['status'], 'count' => $r['count']]);
        if ($r['ok']) {
            $this->to('seo', 'Am anunțat motoarele de căutare: ' . $r['count'] . ' de adrese trimise prin IndexNow (Bing și partenerii lui). Google le preia din harta site-ului.');
        }
        $this->to('seo', $r['error'] === 'config'
            ? 'IndexNow nu este pregătit pe acest server (lipsește cheia sau extensia cURL).'
            : 'Serviciul IndexNow nu a confirmat primirea (cod ' . $r['status'] . '). Încearcă din nou mai târziu; nu este nimic stricat pe site.', 'warning');
    }

    private function line(string $v): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $v));
    }
}
