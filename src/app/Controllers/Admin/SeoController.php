<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;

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
        ];
        $food = "FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND c.kind = 'food'";
        return $this->view('seo', [
            'title' => 'SEO',
            's' => array_filter($this->old(), 'is_string') + $s,
            'links' => [
                'Harta site-ului (sitemap)' => abs_url('/sitemap.xml', [], 'ro'),
                'Reguli pentru roboți (robots.txt)' => abs_url('/robots.txt', [], 'ro'),
                'Feed de produse pentru Google Merchant' => abs_url('/feed/google-merchant.xml', [], 'ro'),
            ],
            'checks' => [
                'productsNoImage' => (int)$db->val("SELECT COUNT(*) $food AND (p.image IS NULL OR p.image = '')"),
                'productsNoSeo' => (int)$db->val("SELECT COUNT(*) $food AND (p.seo_description IS NULL OR p.seo_description = '')"),
                'productsTotal' => (int)$db->val("SELECT COUNT(*) $food"),
                'campaignsNoSeo' => $db->all("SELECT id, name, is_active FROM campaigns WHERE seo_title IS NULL OR seo_title = '' OR seo_description IS NULL OR seo_description = '' ORDER BY sort, id"),
                'campaignsTotal' => (int)$db->val('SELECT COUNT(*) FROM campaigns'),
                'address' => $filled('business.address') && $filled('business.city'),
                'geo' => is_numeric(Settings::get('business.geo_lat')) && is_numeric(Settings::get('business.geo_lng')),
                'phone' => $filled('business.phone'),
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
        $this->audit('seo.saved', 'setting', 'seo', ['gsc' => $gsc !== '']);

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

    private function line(string $v): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $v));
    }
}
