<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;

/** Setari generale: datele restaurantului, datele firmei, optiuni ale magazinului. */
final class SettingsController extends AdminController
{
    /** Campuri text simple: camp => [setare, eticheta, lungime maxima] */
    private const TEXT = [
        'name' => ['business.name', 'Numele restaurantului', 100],
        'tagline' => ['business.tagline', 'Sloganul', 150],
        'address' => ['business.address', 'Adresa restaurantului', 200],
        'city' => ['business.city', 'Orașul', 100],
        'county' => ['business.county', 'Județul', 100],
        'postal_code' => ['business.postal_code', 'Codul poștal', 12],
        'legal_name' => ['business.legal_name', 'Denumirea firmei', 150],
        'cui' => ['business.cui', 'CUI', 20],
        'reg_com' => ['business.reg_com', 'Nr. Registrul Comerțului', 30],
        'legal_address' => ['business.legal_address', 'Sediul social', 250],
        'capital' => ['business.capital', 'Capitalul social', 40],
    ];
    /** Adrese web (https) optionale: camp => [setare, eticheta] */
    private const URLS = [
        'maps_url' => ['business.maps_url', 'Linkul Google Maps'],
        'facebook' => ['business.facebook', 'Pagina de Facebook'],
        'instagram' => ['business.instagram', 'Contul de Instagram'],
        'tiktok' => ['business.tiktok', 'Contul de TikTok'],
    ];

    public function index(Request $req): string
    {
        $s = [];
        foreach (self::TEXT + self::URLS as $field => [$key]) {
            $s[$field] = (string)Settings::get($key, '');
        }
        $s += [
            'phone' => (string)Settings::get('business.phone', ''),
            'email' => (string)Settings::get('business.email', ''),
            'geo_lat' => (string)Settings::get('business.geo_lat', ''),
            'geo_lng' => (string)Settings::get('business.geo_lng', ''),
            'sal_image' => (string)Settings::get('legal.sal_image', ''),
            'menu_ordering' => Settings::bool('shop.menu_ordering') ? '1' : '0',
            'show_bar_menu' => Settings::bool('shop.show_bar_menu', true) ? '1' : '0',
            'number_prefix' => (string)Settings::get('orders.number_prefix', 'FM'),
            'winter' => Settings::bool('site.winter') ? '1' : '0',
            'winter_until' => (string)Settings::get('site.winter_until', ''),
        ];
        $cronKey = (string)Settings::get('cron.key', '');
        $lastRun = Settings::get('cron.last_run');
        return $this->view('settings', [
            'title' => 'Setări generale',
            's' => array_intersect_key(array_filter($this->old(), 'is_string'), $s) + $s,
            'info' => [
                'version' => App::version(),
                'php' => PHP_VERSION,
                'url' => (string)App::config('app_url', ''),
                'cron' => $cronKey !== '' ? 'wget -q -O /dev/null "' . abs_url('/cron/' . $cronKey, [], 'ro') . '"' : '',
                'lastRun' => is_string($lastRun) && $lastRun !== '' ? $lastRun : null,
                'timezone' => date_default_timezone_get(),
            ],
            'leadHours' => Settings::int('orders.min_lead_hours', 3),
        ]);
    }

    /** Pictograma oficiala SAL (ANPC), afisata in subsolul site-ului la 250 x 50 px. */
    public function sal(Request $req): never
    {
        if ($req->bool('remove')) {
            $old = (string)Settings::get('legal.sal_image', '');
            if ($old !== '') {
                \Fumuri\Services\Media::delete($old);
            }
            Settings::set('legal.sal_image', '');
            $this->audit('settings.sal_removed', 'settings');
            $this->to('setari#anpc', 'Pictograma a fost eliminată. În subsol apare varianta text.');
        }
        try {
            $path = \Fumuri\Services\Media::storeUpload($_FILES['sal'] ?? [], 'site', 'anpc-sal', 'ANPC – Soluționarea Alternativă a Litigiilor');
        } catch (\RuntimeException $e) {
            $this->fail('setari#anpc', $e->getMessage());
        }
        $old = (string)Settings::get('legal.sal_image', '');
        if ($old !== '' && $old !== $path) {
            \Fumuri\Services\Media::delete($old);
        }
        Settings::set('legal.sal_image', $path);
        $this->audit('settings.sal_uploaded', 'settings', null, ['path' => $path]);
        $this->to('setari#anpc', 'Pictograma SAL a fost încărcată și apare în subsolul site-ului.');
    }

    public function save(Request $req): never
    {
        $values = [];
        foreach (self::TEXT as $field => [$key, $label, $max]) {
            $v = $this->line($req->str($field, $max + 1));
            if (mb_strlen($v) > $max) {
                $this->fail('setari', $label . ': cel mult ' . $max . ' de caractere.', $_POST);
            }
            $values[$key] = $v;
        }
        if ($values['business.name'] === '') {
            $this->fail('setari', 'Scrie numele restaurantului.', $_POST);
        }
        if ($values['business.postal_code'] !== '' && !preg_match('/^\d{6}$/', $values['business.postal_code'])) {
            $this->fail('setari', 'Codul poștal are 6 cifre (de exemplu 540000).', $_POST);
        }

        $phone = $this->line($req->str('phone', 30));
        if ($phone !== '' && (!preg_match('/^\+?[0-9][0-9 ().\/-]{5,24}$/', $phone) || strlen((string)preg_replace('/\D/', '', $phone)) < 7)) {
            $this->fail('setari', 'Numărul de telefon nu pare corect. Exemplu: +40 7xx xxx xxx.', $_POST);
        }
        $email = mb_strtolower($req->str('email', 190));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail('setari', 'Adresa de email a restaurantului nu este validă.', $_POST);
        }
        $values['business.phone'] = $phone;
        $values['business.email'] = $email;

        // Coordonate: ambele sau niciuna.
        $lat = str_replace(',', '.', $req->str('geo_lat', 20));
        $lng = str_replace(',', '.', $req->str('geo_lng', 20));
        $num = static fn(string $v): bool => (bool)preg_match('/^-?\d{1,3}(\.\d{1,8})?$/', $v);
        if (($lat === '') !== ($lng === '')) {
            $this->fail('setari', 'Completează ambele coordonate (latitudine și longitudine) sau lasă-le pe amândouă goale.', $_POST);
        }
        if ($lat !== '' && (!$num($lat) || !$num($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180)) {
            $this->fail('setari', 'Coordonatele trebuie să fie numere: latitudine între -90 și 90, longitudine între -180 și 180 (de exemplu 46.5425 și 24.5575).', $_POST);
        }
        $values['business.geo_lat'] = $lat;
        $values['business.geo_lng'] = $lng;

        foreach (self::URLS as $field => [$key, $label]) {
            $u = $req->str($field, 301);
            if ($u !== '' && !$this->httpsUrl($u)) {
                $this->fail('setari', $label . ': scrie adresa completă, începând cu https:// (cel mult 300 de caractere).', $_POST);
            }
            $values[$key] = $u;
        }

        $prefix = strtoupper($req->str('number_prefix', 10));
        if (!preg_match('/^[A-Z]{2,4}$/', $prefix)) {
            $this->fail('setari', 'Prefixul numerelor de comandă trebuie să aibă 2–4 litere (A–Z), de exemplu FM.', $_POST);
        }
        $values['orders.number_prefix'] = $prefix;
        $values['shop.menu_ordering'] = $req->bool('menu_ordering');
        $values['shop.show_bar_menu'] = $req->bool('show_bar_menu');
        $winterUntil = $req->str('winter_until', 10);
        $winterDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $winterUntil);
        if ($winterUntil !== '' && (!$winterDate || $winterDate->format('Y-m-d') !== $winterUntil)) {
            $this->fail('setari', 'Data până la care se afișează decorul de iarnă nu este validă.', $_POST);
        }
        if ($req->bool('winter') && $winterUntil === '') {
            $this->fail('setari', 'Alege data până la care se afișează decorul de iarnă.', $_POST);
        }
        $values['site.winter'] = $req->bool('winter');
        $values['site.winter_until'] = $winterUntil;

        $changed = [];
        foreach ($values as $key => $v) {
            $current = is_bool($v) ? Settings::bool($key) : (string)Settings::get($key, '');
            if ($current !== $v) {
                Settings::set($key, $v);
                $changed[] = $key;
            }
        }
        if (!$changed) {
            $this->to('setari', 'Nu ai modificat nimic.', 'info');
        }
        $this->audit('settings.saved', 'setting', 'general', ['changed' => $changed]);
        if (in_array('shop.menu_ordering', $changed, true) && $values['shop.menu_ordering']) {
            $this->to('setari', 'Setările au fost salvate. Comenzile din meniul zilnic sunt acum active: verifică timpul minim de pregătire și intervalele din „Program restaurant”.', 'warning');
        }
        $this->to('setari', 'Setările au fost salvate.');
    }

    private function httpsUrl(string $u): bool
    {
        if (mb_strlen($u) > 300 || preg_match('/\s/', $u) || !str_starts_with(strtolower($u), 'https://')) {
            return false;
        }
        $host = parse_url($u, PHP_URL_HOST);
        return filter_var($u, FILTER_VALIDATE_URL) !== false && is_string($host) && str_contains($host, '.');
    }

    private function line(string $v): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $v));
    }
}
