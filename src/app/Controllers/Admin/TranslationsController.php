<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;

/** Limbile site-ului si textele interfetei publice (suprascrieri peste fisierele de limba). */
final class TranslationsController extends AdminController
{
    private const MAX_LEN = 2000;
    private const SEARCH_LIMIT = 80;

    public const GROUP_LABELS = [
        'nav' => 'Meniul de navigare', 'home' => 'Prima pagină', 'menu' => 'Meniu', 'product' => 'Pagina de produs',
        'campaign' => 'Pagini de campanie', 'cart' => 'Coș', 'coupon' => 'Cupoane', 'checkout' => 'Finalizarea comenzii',
        'order' => 'Pagina comenzii', 'pay' => 'Plată', 'contact' => 'Contact', 'footer' => 'Subsol',
        'consent' => 'Bannerul de cookie-uri', 'count' => 'Numărătoare inversă', 'error' => 'Pagini de eroare',
        'err' => 'Mesaje de eroare', 'form' => 'Formulare', 'page' => 'Pagini de conținut', 'allergens' => 'Alergeni',
        'a11y' => 'Accesibilitate', 'setting' => 'Texte din setări (prima pagină, SEO)', 'unit' => 'Unități de măsură', 'mail' => 'Etichete din emailuri',
    ];

    /** Denumirile campurilor traduse, pentru lista "Ce a ramas netradus". */
    public const FIELD_LABELS = [
        'name' => 'denumire', 'title' => 'titlu', 'body' => 'text', 'description' => 'descriere', 'short_description' => 'descriere scurtă',
        'ingredients' => 'ingrediente', 'allergens_note' => 'notă alergeni', 'unit_label' => 'unitate', 'note' => 'notă', 'alt' => 'text alternativ',
        'seo_title' => 'titlu SEO', 'seo_description' => 'descriere SEO', 'hero_kicker' => 'supratitlu', 'hero_title' => 'titlu principal',
        'hero_subtitle' => 'subtitlu', 'intro_title' => 'titlu introducere', 'intro_text' => 'text introducere', 'notice' => 'anunț',
        'delivery_info' => 'informații livrare', 'faq' => 'întrebări frecvente',
    ];

    /** @return array<string,array<string,string>> grup => [cheie => text implicit in romana] */
    private function groups(): array
    {
        $groups = [];
        foreach (I18n::allKeys() as $key => $text) {
            $key = (string)$key;
            $pos = strpos($key, '.');
            $groups[$pos === false ? 'altele' : substr($key, 0, $pos)][$key] = (string)$text;
        }
        return $groups;
    }

    public function index(Request $req): string
    {
        $groups = $this->groups();
        $g = $req->get('grup', '');
        $group = is_string($g) && isset($groups[$g]) ? $g : (string)(array_key_first($groups) ?? '');
        $qRaw = $req->get('q', '');
        $q = is_scalar($qRaw) ? mb_substr(trim((string)$qRaw), 0, 80) : '';

        $overrides = [];
        foreach (App::db()->all('SELECT locale, `key`, `value` FROM ui_translations') as $r) {
            $overrides[$r['key']][$r['locale']] = $r['value'];
        }
        $truncated = false;
        if ($q !== '') {
            // Cautare in toate grupurile: in cheie, in textul implicit si in textele personalizate.
            $keys = [];
            foreach (I18n::allKeys() as $key => $text) {
                $hay = $key . "\n" . $text . "\n" . implode("\n", $overrides[$key] ?? []);
                if (mb_stripos($hay, $q) !== false) {
                    if (count($keys) >= self::SEARCH_LIMIT) {
                        $truncated = true;
                        break;
                    }
                    $keys[(string)$key] = (string)$text;
                }
            }
        } else {
            $keys = $groups[$group] ?? [];
        }
        $counts = [];
        foreach ($overrides as $key => $byLocale) {
            $pos = strpos((string)$key, '.');
            $gk = $pos === false ? 'altele' : substr((string)$key, 0, $pos);
            $counts[$gk] = ($counts[$gk] ?? 0) + count($byLocale);
        }
        return $this->view('translations', [
            'title' => 'Traduceri',
            'groups' => array_map('count', $groups),
            'group' => $group,
            'q' => $q,
            'keys' => $keys,
            'truncated' => $truncated,
            'overrides' => $overrides,
            'counts' => $counts,
            'enabled' => I18n::enabled(),
            'coverage' => \Fumuri\Services\Translations::coverage(),
            'old' => $this->old(),
        ]);
    }

    /** Aplica din nou traducerile implicite livrate cu aplicatia, acolo unde lipsesc. Nu suprascrie nimic. */
    public function defaults(Request $req): never
    {
        $r = \Fumuri\Services\Translations::installDefaults(App::db());
        $this->audit('translations.defaults_applied', 'setting', 'i18n', $r);
        $msg = $r['added'] > 0 ? 'Am adăugat ' . $r['added'] . ' traduceri implicite.' : 'Nu era nimic de adăugat: traducerile implicite sunt deja aplicate.';
        if ($r['changed'] > 0) {
            $msg .= ' ' . $r['changed'] . ' texte au fost schimbate de tine în română față de cele instalate, așa că traducerea lor implicită nu a fost aplicată – le găsești în lista de mai jos.';
        }
        $this->to('traduceri#continut', $msg, $r['added'] > 0 ? 'success' : 'info');
    }

    /** Salveaza textele trimise (un grup sau rezultatele unei cautari). Gol = revine la textul implicit. */
    public function save(Request $req): never
    {
        $groups = $this->groups();
        $all = I18n::allKeys();
        $group = $req->str('grup', 40);
        $q = $req->str('q', 80);
        $back = 'traduceri?' . http_build_query($q !== '' ? ['q' => $q] : ['grup' => $group]) . '#texte';
        if ($q === '' && !isset($groups[$group])) {
            $this->fail('traduceri', 'Grupul de texte nu există.');
        }
        $in = is_array($_POST['tr'] ?? null) ? $_POST['tr'] : [];
        $ops = [];
        $missing = [];
        foreach ($in as $key => $byLocale) {
            $key = (string)$key;
            // Doar chei cunoscute; fara cautare, doar din grupul afisat.
            if (!isset($all[$key]) || !is_array($byLocale) || ($q === '' && !isset($groups[$group][$key]))) {
                continue;
            }
            foreach (array_keys(I18n::SUPPORTED) as $loc) {
                if (!array_key_exists($loc, $byLocale)) {
                    continue;
                }
                $raw = $byLocale[$loc];
                if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
                    continue;
                }
                $val = trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $raw));
                if (mb_strlen($val) > self::MAX_LEN) {
                    $this->fail($back, 'Textul pentru „' . $key . '” (' . strtoupper($loc) . ') este prea lung: maximum ' . self::MAX_LEN . ' de caractere.');
                }
                // Text identic cu cel din fisierul de limba = nu este nevoie de suprascriere.
                if ($val !== '' && $val === I18n::fileValue($loc, $key)) {
                    $val = '';
                }
                // Codurile de tip {n} sunt inlocuite de site cu valori: semnalam daca lipsesc din traducere.
                if ($val !== '' && preg_match_all('/\{[a-z_]+\}/', (string)$all[$key], $m)) {
                    foreach (array_unique($m[0]) as $ph) {
                        if (!str_contains($val, $ph)) {
                            $missing[] = $key . ' (' . strtoupper($loc) . '): ' . $ph;
                        }
                    }
                }
                $ops[] = [$loc, $key, $val];
            }
        }
        if (!$ops) {
            $this->fail($back, 'Nu am primit niciun text de salvat.');
        }
        $db = App::db();
        [$saved, $removed] = $db->tx(static function ($db) use ($ops): array {
            $saved = 0;
            $removed = 0;
            foreach ($ops as [$loc, $key, $val]) {
                if ($val === '') {
                    $removed += $db->delete('ui_translations', 'locale = ? AND `key` = ?', [$loc, $key]);
                } else {
                    $n = $db->run(
                        'INSERT INTO ui_translations (locale, `key`, `value`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
                        [$loc, $key, $val]
                    )->rowCount();
                    $saved += $n > 0 ? 1 : 0;
                }
            }
            return [$saved, $removed];
        });
        I18n::flush();
        if ($saved + $removed === 0) {
            $this->to($back, 'Nu ai modificat niciun text.', 'info');
        }
        $this->audit('translations.saved', 'ui_translation', $q !== '' ? 'cautare' : $group, ['saved' => $saved, 'removed' => $removed]);
        $msg = 'Textele au fost salvate: ' . $saved . ' personalizate, ' . $removed . ' readuse la textul implicit.';
        if ($missing) {
            $this->to($back, $msg . ' Atenție: din unele texte lipsesc coduri pe care site-ul le înlocuiește cu valori – ' . implode('; ', array_slice($missing, 0, 6)) . (count($missing) > 6 ? '…' : '') . '.', 'warning');
        }
        $this->to($back, $msg);
    }

    /** Limbile in care este disponibil site-ul public (romana este mereu activa). */
    public function locales(Request $req): never
    {
        $in = $req->post('locales', []);
        $in = is_array($in) ? array_filter($in, 'is_string') : [];
        $on = array_values(array_filter(array_keys(I18n::SUPPORTED), static fn($l) => $l === I18n::DEFAULT || in_array($l, $in, true)));
        $before = I18n::enabled();
        Settings::set('i18n.locales', $on);
        $this->audit('translations.locales_saved', 'setting', 'i18n.locales', ['locales' => $on]);
        $added = array_diff($on, $before);
        $names = implode(', ', array_map(static fn($l) => I18n::SUPPORTED[$l], $on));
        if ($added) {
            $this->to('traduceri', 'Limbi active: ' . $names . '. Paginile în limbile nou activate sunt acum publice – verifică traducerile produselor, campaniilor și paginilor.', 'warning');
        }
        $this->to('traduceri', 'Limbi active: ' . $names . '.');
    }
}
