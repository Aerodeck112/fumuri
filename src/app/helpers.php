<?php
/**
 * FUMURI - functii globale ajutatoare (escape, URL-uri, bani, traduceri).
 */
declare(strict_types=1);

use Fumuri\Core\App;
use Fumuri\Core\Csrf;
use Fumuri\Core\I18n;
use Fumuri\Core\Settings;

/** Escape HTML - se foloseste pentru ORICE valoare afisata in sabloane. */
function e(mixed $v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Traducere interfata: t('cart.add') sau t('x', ['n' => 3]). */
function t(string $key, array $vars = []): string
{
    return I18n::t($key, $vars);
}

/** Text din setari (prima pagina, SEO) in limba curenta. */
function ts(string $key, string $default = ''): string
{
    return I18n::setting($key, $default);
}

/** Calea de baza a aplicatiei (ex. "" sau "/subfolder"). */
function base_path(): string
{
    return App::basePath();
}

/** URL intern cu prefix de limba (ro = fara prefix). */
function url(string $path = '/', array $query = [], ?string $locale = null): string
{
    $locale ??= I18n::locale();
    $prefix = $locale === I18n::DEFAULT ? '' : '/' . $locale;
    $path = '/' . ltrim($path, '/');
    $u = base_path() . $prefix . ($path === '/' && $prefix !== '' ? '/' : $path);
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

/** URL absolut (pentru emailuri, canonical, sitemap). */
function abs_url(string $path = '/', array $query = [], ?string $locale = null): string
{
    return App::origin() . url($path, $query, $locale);
}

/** URL catre zona de administrare (fara prefix de limba). */
function admin_url(string $path = '', array $query = []): string
{
    $u = base_path() . '/control' . ($path !== '' ? '/' . ltrim($path, '/') : '');
    return $query ? $u . '?' . http_build_query($query) : $u;
}

/** URL catre un fisier static compilat, cu versiune pentru cache busting. */
function asset(string $file): string
{
    static $manifest = null;
    if ($manifest === null) {
        $mf = App::root('assets/manifest.json');
        $manifest = is_file($mf) ? (json_decode((string)file_get_contents($mf), true) ?: []) : [];
    }
    $file = ltrim($file, '/');
    $v = $manifest[$file] ?? App::version();
    return base_path() . '/assets/' . $file . '?v=' . rawurlencode((string)$v);
}

/**
 * Decorul de iarna al site-ului public (ninsoare + margine de zapada sub antet) este afisat:
 * pornit din Control Center -> Setari generale si pana la data de acolo, inclusiv.
 */
function winter_on(): bool
{
    if (!\Fumuri\Core\Settings::bool('site.winter')) {
        return false;
    }
    $until = (string)\Fumuri\Core\Settings::get('site.winter_until', '');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) === 1 && date('Y-m-d') <= $until;
}

/** URL catre un fisier incarcat (uploads/). */
function upload_url(?string $path): string
{
    if (!$path) {
        return '';
    }
    return base_path() . '/uploads/' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
}

/** Formatare bani: valorile se pastreaza in bani (1 leu = 100 bani). */
function money(int|float|null $cents, bool $withCurrency = true): string
{
    $cents = (int)round((float)($cents ?? 0));
    $neg = $cents < 0 ? '-' : '';
    $cents = abs($cents);
    $whole = intdiv($cents, 100);
    $frac = $cents % 100;
    $s = number_format($whole, 0, ',', '.');
    if ($frac !== 0) {
        $s .= ',' . str_pad((string)$frac, 2, '0', STR_PAD_LEFT);
    }
    // Spatiu neseparabil: suma si moneda raman pe acelasi rand.
    // In maghiara, moneda se scrie "lej".
    return $neg . $s . ($withCurrency ? "\u{00A0}" . (I18n::locale() === 'hu' ? 'lej' : 'lei') : '');
}

/**
 * Suma pentru casetele de sinteza din Control Center: cu spatiu obisnuit, ca pe ecranele
 * inguste moneda sa treaca intreaga pe randul urmator, nu sa se rupa in mijlocul cuvantului.
 */
function money_card(int|float|null $cents): string
{
    return str_replace("\u{00A0}", ' ', money($cents));
}

/** Converteste text introdus ("41,5" / "41.50") in bani. */
function to_cents(mixed $v): int
{
    $s = str_replace([' ', "\u{00A0}"], '', trim((string)$v));
    if ($s === '') {
        return 0;
    }
    if (str_contains($s, ',') && str_contains($s, '.')) {
        $s = str_replace('.', '', $s);
    }
    $s = str_replace(',', '.', $s);
    return (int)round(((float)$s) * 100);
}

/** Cantitate afisata fara zecimale inutile (1 / 1,5). */
function qty_fmt(float|int|string $q): string
{
    $s = rtrim(rtrim(number_format((float)$q, 3, ',', ''), '0'), ',');
    return $s === '' ? '0' : $s;
}

/** Cantitatea cu unitate acolo unde conteaza: "1,5 kg" pentru produsele vandute la kilogram, altfel doar numarul. */
function qty_label(float|int|string $q, ?string $unitType = null): string
{
    return qty_fmt($q) . ($unitType === 'kg' ? ' kg' : '');
}

function setting(string $key, mixed $default = null): mixed
{
    return Settings::get($key, $default);
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Data in format romanesc: "joi, 24 decembrie 2026". */
function date_ro(string|int|null $date, bool $withDay = true, bool $withYear = true): string
{
    if (!$date) {
        return '';
    }
    $ts = is_int($date) ? $date : strtotime($date);
    if (!$ts) {
        return '';
    }
    $days = I18n::list('days');
    $months = I18n::list('months');
    if (I18n::locale() === 'hu') {
        // Ordinea maghiara: 2026. december 24., csütörtök
        return ($withYear ? date('Y', $ts) . '. ' : '') . $months[(int)date('n', $ts) - 1] . ' ' . (int)date('j', $ts) . '.' . ($withDay ? ', ' . $days[(int)date('w', $ts)] : '');
    }
    $s = ($withDay ? $days[(int)date('w', $ts)] . ', ' : '') . (int)date('j', $ts) . ' ' . $months[(int)date('n', $ts) - 1];
    return $withYear ? $s . ' ' . date('Y', $ts) : $s;
}

function time_hm(?string $time): string
{
    return $time ? substr($time, 0, 5) : '';
}

function slugify(string $s): string
{
    $map = ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't', 'Ă' => 'a', 'Â' => 'a', 'Î' => 'i', 'Ș' => 's', 'Ş' => 's', 'Ț' => 't', 'Ţ' => 't',
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ö' => 'o', 'ő' => 'o', 'ú' => 'u', 'ü' => 'u', 'ű' => 'u', 'ñ' => 'n', 'ä' => 'a', '&' => ' si ', "'" => ''];
    $s = strtr(mb_strtolower($s, 'UTF-8'), $map);
    $s = (string)preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-');
}

/** Token aleator sigur, hex. */
function random_token(int $bytes = 24): string
{
    return bin2hex(random_bytes($bytes));
}

/** Text scurtat fara a rupe cuvinte. */
function excerpt(?string $s, int $len = 160): string
{
    $s = trim((string)preg_replace('/\s+/', ' ', strip_tags((string)$s)));
    if (mb_strlen($s) <= $len) {
        return $s;
    }
    $cut = mb_substr($s, 0, $len);
    $sp = mb_strrpos($cut, ' ');
    return rtrim($sp ? mb_substr($cut, 0, $sp) : $cut, ' ,.;:') . '…';
}

/** Numar de telefon in format tel: */
function tel_href(?string $phone): string
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', (string)$phone);
}

/**
 * Imagine responsive: genereaza <picture> cu variante WebP daca exista.
 * $path = cale relativa in uploads/ (ex. "catalog/southern-combo.jpg").
 */
function picture(?string $path, string $alt = '', string $sizes = '100vw', array $attrs = [], bool $lazy = true): string
{
    if (!$path) {
        return '';
    }
    return \Fumuri\Services\Media::pictureTag($path, $alt, $sizes, $attrs, $lazy);
}
