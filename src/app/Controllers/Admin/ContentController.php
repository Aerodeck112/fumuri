<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;

/** Textele si imaginile primei pagini (pastrate in setari). */
final class ContentController extends AdminController
{
    /** camp de formular => [setare, eticheta, lungime maxima, mai multe randuri] */
    private const TEXTS = [
        'hero_title' => ['home.hero_title', 'Titlul principal', 160, false],
        'hero_text' => ['home.hero_text', 'Textul de sub titlu', 400, false],
        'story_title' => ['home.story_title', 'Titlul secțiunii „Povestea”', 160, false],
        'story_text' => ['home.story_text', 'Textul secțiunii „Povestea”', 3000, true],
        'description' => ['business.description', 'Descrierea scurtă a restaurantului', 500, false],
    ];
    private const IMAGES = [
        'hero_image' => ['home.hero_image', 'Imaginea principală'],
        'story_image' => ['home.story_image', 'Imaginea secțiunii „Povestea”'],
    ];

    public function index(Request $req): string
    {
        $values = [];
        foreach (self::TEXTS + self::IMAGES as $field => [$key]) {
            $values[$field] = (string)Settings::get($key, '');
        }
        $old = $this->old();
        // Traducerile: cea scrisa de administrator sau, in lipsa ei, cea afisata acum pe site.
        $tr = [];
        foreach (array_diff(array_keys(I18n::SUPPORTED), [I18n::DEFAULT]) as $loc) {
            foreach (self::TEXTS as $field => [$key]) {
                $tr[$loc][$field] = is_array($old['tr'][$loc] ?? null) && is_string($old['tr'][$loc][$field] ?? null)
                    ? $old['tr'][$loc][$field]
                    : I18n::settingTranslation($loc, $key);
            }
        }
        return $this->view('content', [
            'title' => 'Texte prima pagină',
            'tr' => $tr,
            'texts' => self::TEXTS,
            'v' => array_filter($old, 'is_string') + $values,
            'media' => App::db()->all('SELECT path, alt, folder FROM media ORDER BY folder, path'),
        ]);
    }

    public function save(Request $req): never
    {
        $values = [];
        foreach (self::TEXTS as $field => [$key, $label, $max, $multiline]) {
            $raw = $req->str($field, $max + 1);
            if (mb_strlen($raw) > $max) {
                $this->fail('continut', $label . ': textul este prea lung (maximum ' . $max . ' de caractere).', $_POST);
            }
            $val = $multiline
                ? trim((string)preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", $raw)))
                : trim((string)preg_replace('/\s+/u', ' ', $raw));
            if ($val === '' && $field !== 'description') {
                $this->fail('continut', $label . ': scrie un text. Prima pagină nu poate rămâne fără el.', $_POST);
            }
            $values[$key] = $val;
        }
        foreach (self::IMAGES as $field => [$key, $label]) {
            $path = $req->str($field, 255);
            // Imaginea trebuie sa existe in biblioteca de fotografii (nu acceptam cai arbitrare).
            if ($path === '' || !App::db()->val('SELECT id FROM media WHERE path = ?', [$path])) {
                $this->fail('continut', $label . ': alege o fotografie din listă. Dacă lipsește, încarc-o mai întâi în „Fotografii”.', $_POST);
            }
            $values[$key] = $path;
        }
        $changed = [];
        foreach ($values as $key => $val) {
            if ((string)Settings::get($key, '') !== $val) {
                Settings::set($key, $val);
                $changed[] = $key;
            }
        }
        // Traducerile (maghiara, engleza). Un camp gol = pe site apare textul in romana.
        $in = is_array($_POST['tr'] ?? null) ? $_POST['tr'] : [];
        foreach (array_diff(array_keys(I18n::SUPPORTED), [I18n::DEFAULT]) as $loc) {
            foreach (self::TEXTS as $field => [$key, $label, $max, $multiline]) {
                $raw = $in[$loc][$field] ?? null;
                if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
                    continue;
                }
                $val = $multiline
                    ? trim((string)preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", $raw)))
                    : trim((string)preg_replace('/\s+/u', ' ', $raw));
                if (mb_strlen($val) > $max) {
                    $this->fail('continut', $label . ' (' . strtoupper($loc) . '): textul este prea lung (maximum ' . $max . ' de caractere).', $_POST);
                }
                // Setarile au fost deja salvate: comparam cu ce se afiseaza acum pe site in limba respectiva.
                if ($val !== I18n::settingTranslation($loc, $key)) {
                    I18n::saveOverride($loc, 'setting.' . $key, $val);
                    $changed[] = $key . ':' . $loc;
                }
            }
        }
        if ($changed) {
            $this->audit('content.home_saved', 'setting', 'home', ['changed' => $changed]);
        }
        $this->to('continut', $changed ? 'Textele primei pagini au fost salvate.' : 'Nu ai modificat nimic.', $changed ? 'success' : 'info');
    }

    /** Activarea paginilor de brand (Meat Atlas, Smoke Lab, Restaurant, On Wheels). */
    public function brand(Request $req): never
    {
        foreach (array_keys(\Fumuri\Controllers\BrandController::PAGES) as $key) {
            \Fumuri\Core\Settings::set('brand.' . $key, $req->bool($key));
        }
        $this->audit('content.brand_pages', 'settings');
        $this->to('continut#brand', 'Paginile de brand au fost actualizate.');
    }
}
