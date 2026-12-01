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
        return $this->view('marketing', [
            'title' => 'Marketing',
            's' => array_filter($this->old(), 'is_string') + $s,
            'saved' => $s,
            'feedUrl' => abs_url('/feed/google-merchant.xml', [], 'ro'),
            'optIn' => (int)$db->val('SELECT COUNT(*) FROM customers WHERE marketing_opt_in = 1'),
            'customers' => (int)$db->val('SELECT COUNT(*) FROM customers'),
            'optIn30' => (int)$db->val('SELECT COUNT(*) FROM customers WHERE marketing_opt_in = 1 AND marketing_opt_in_at >= ?', [date('Y-m-d H:i:s', time() - 30 * 86400)]),
        ]);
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
