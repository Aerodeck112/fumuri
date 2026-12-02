<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;

/** Coduri de masurare: Google Tag Manager, Analytics 4, Google Ads, Meta Pixel. */
final class MarketingController extends AdminController
{
    /** camp => [setare, eticheta, expresie de validare, exemplu, transformare in majuscule] */
    private const FIELDS = [
        'gtm_id' => ['tracking.gtm_id', 'ID Google Tag Manager', '/^GTM-[A-Z0-9]{4,12}$/', 'GTM-XXXXXXX', true],
        'ga4_id' => ['tracking.ga4_id', 'ID Google Analytics 4', '/^G-[A-Z0-9]{6,14}$/', 'G-XXXXXXXXXX', true],
        'ads_id' => ['tracking.ads_id', 'ID Google Ads', '/^AW-\d{6,14}$/', 'AW-123456789', true],
        'ads_purchase_label' => ['tracking.ads_purchase_label', 'Eticheta conversiei „Achiziție” (Google Ads)', '/^[A-Za-z0-9_-]{4,60}$/', 'AbC-D_efG-h12_34-567', false],
        'meta_pixel_id' => ['tracking.meta_pixel_id', 'ID Meta Pixel', '/^\d{8,20}$/', '123456789012345', false],
    ];

    public function index(Request $req): string
    {
        $db = App::db();
        $s = [];
        foreach (self::FIELDS as $field => [$key]) {
            $s[$field] = (string)Settings::get($key, '');
        }
        $gscFile = (string)Settings::get('tracking.gsc_file', '');
        return $this->view('marketing', [
            'title' => 'Marketing',
            'gsc' => [
                'meta' => (string)Settings::get('tracking.gsc_verification', ''),
                'file' => $gscFile,
                'fileUrl' => $gscFile !== '' ? abs_url('/' . $gscFile, [], 'ro') : '',
                'sitemap' => abs_url('/sitemap.xml', [], 'ro'),
                'site' => rtrim(abs_url('/', [], 'ro'), '/') . '/',
            ],
            's' => array_filter($this->old(), 'is_string') + $s,
            'saved' => $s,
            'feedUrl' => abs_url('/feed/google-merchant.xml', [], 'ro'),
            'optIn' => (int)$db->val('SELECT COUNT(*) FROM customers WHERE marketing_opt_in = 1'),
            'customers' => (int)$db->val('SELECT COUNT(*) FROM customers'),
            'optIn30' => (int)$db->val('SELECT COUNT(*) FROM customers WHERE marketing_opt_in = 1 AND marketing_opt_in_at >= ?', [date('Y-m-d H:i:s', time() - 30 * 86400)]),
        ]);
    }

    /**
     * Google Search Console: verificarea proprietatii prin eticheta HTML (meta) si / sau prin fisier HTML.
     * Fisierul nu se incarca pe server: site-ul raspunde singur la adresa lui, cu continutul cerut de Google.
     */
    public function gsc(Request $req): never
    {
        $meta = $req->str('gsc_verification', 600);
        if (preg_match('/content\s*=\s*["\']\s*([^"\']+?)\s*["\']/i', $meta, $m)) {
            $meta = $m[1];
        }
        $meta = trim($meta);
        if ($meta !== '' && !preg_match('/^[A-Za-z0-9_-]{20,120}$/', $meta)) {
            $this->fail('marketing#search-console', 'Codul de verificare nu pare corect. Lipește eticheta <meta> primită de la Google sau doar valoarea din content="…".', $_POST);
        }
        $file = strtolower(trim($req->str('gsc_file', 80)));
        $file = basename(str_replace('\\', '/', $file));
        if ($file !== '' && !str_ends_with($file, '.html')) {
            $file .= '.html';
        }
        if ($file !== '' && !preg_match('/^google[a-z0-9]{8,40}\.html$/', $file)) {
            $this->fail('marketing#search-console', 'Numele fișierului de verificare arată ca google1234567890abcdef.html. Scrie numele fișierului primit de la Google.', $_POST);
        }
        Settings::set('tracking.gsc_verification', $meta);
        Settings::set('tracking.gsc_file', $file);
        $this->audit('marketing.gsc_saved', 'setting', 'tracking', ['meta' => $meta !== '', 'file' => $file]);
        $this->to('marketing#search-console', $meta === '' && $file === '' ? 'Verificarea Search Console a fost eliminată.' : 'Am salvat verificarea. Acum apasă „Verifică” în Google Search Console.');
    }

    public function save(Request $req): never
    {
        $values = [];
        foreach (self::FIELDS as $field => [$key, $label, $pattern, $example, $upper]) {
            $v = str_replace(' ', '', $req->str($field, 80));
            if ($upper) {
                $v = strtoupper($v);
            }
            if ($v !== '' && !preg_match($pattern, $v)) {
                $this->fail('marketing', $label . ' nu are formatul corect. Exemplu: ' . $example . '. Lasă câmpul gol dacă nu folosești acest serviciu.', $_POST);
            }
            $values[$key] = $v;
        }
        if ($values['tracking.ads_purchase_label'] !== '' && $values['tracking.ads_id'] === '') {
            $this->fail('marketing', 'Eticheta de conversie Google Ads are nevoie și de ID-ul Google Ads (AW-…).', $_POST);
        }
        foreach ($values as $key => $v) {
            Settings::set($key, $v);
        }
        $this->audit('marketing.tracking_saved', 'setting', 'tracking', $values);
        $active = count(array_filter([$values['tracking.gtm_id'], $values['tracking.ga4_id'], $values['tracking.ads_id'], $values['tracking.meta_pixel_id']]));
        $this->to('marketing', $active > 0
            ? 'Codurile de măsurare au fost salvate. Se încarcă doar pentru vizitatorii care acceptă cookie-urile de analiză sau marketing.'
            : 'Am salvat: niciun cod de măsurare nu este activ.');
    }
}
