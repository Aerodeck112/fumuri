<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Traduceri: fisiere de limba (app/lang) + suprascrieri din baza de date,
 * administrabile din Control Center. Limba implicita: romana (fara prefix in URL).
 */
final class I18n
{
    public const DEFAULT = 'ro';
    public const SUPPORTED = ['ro' => 'Română', 'hu' => 'Magyar', 'en' => 'English'];
    public const HREFLANG = ['ro' => 'ro-RO', 'hu' => 'hu-RO', 'en' => 'en'];

    private static string $locale = self::DEFAULT;
    /** @var array<string, array> */
    private static array $defaults = [];
    private static array $strings = [];
    private static ?array $overrides = null;
    private static array $contentCache = [];

    public static function setLocale(string $locale): void
    {
        self::$locale = isset(self::SUPPORTED[$locale]) ? $locale : self::DEFAULT;
    }

    public static function locale(): string
    {
        return self::$locale;
    }

    /** Limbile activate de administrator (romana este mereu activa). */
    public static function enabled(): array
    {
        $on = Settings::get('i18n.locales', ['ro']);
        $on = is_array($on) ? array_values(array_intersect(array_keys(self::SUPPORTED), $on)) : ['ro'];
        return in_array('ro', $on, true) ? $on : ['ro', ...$on];
    }

    private static function file(string $locale): array
    {
        if (!isset(self::$strings[$locale])) {
            $f = App::root('app/lang/' . $locale . '.php');
            self::$strings[$locale] = is_file($f) ? (array)require $f : [];
        }
        return self::$strings[$locale];
    }

    private static function overrides(): array
    {
        if (self::$overrides === null) {
            self::$overrides = [];
            try {
                foreach (App::db()->all('SELECT locale, `key`, `value` FROM ui_translations') as $r) {
                    self::$overrides[$r['locale']][$r['key']] = $r['value'];
                }
            } catch (\Throwable) {
            }
        }
        return self::$overrides;
    }

    public static function t(string $key, array $vars = [], ?string $locale = null): string
    {
        $locale ??= self::$locale;
        $s = self::overrides()[$locale][$key]
            ?? self::file($locale)[$key]
            ?? self::overrides()[self::DEFAULT][$key]
            ?? self::file(self::DEFAULT)[$key]
            ?? $key;
        if (is_array($s)) {
            return $key;
        }
        foreach ($vars as $k => $v) {
            $s = str_replace('{' . $k . '}', (string)$v, $s);
        }
        return $s;
    }

    public static function list(string $key): array
    {
        $v = self::file(self::$locale)[$key] ?? self::file(self::DEFAULT)[$key] ?? [];
        return is_array($v) ? $v : [];
    }

    public static function allKeys(): array
    {
        return array_filter(self::file(self::DEFAULT), 'is_string');
    }

    public static function fileValue(string $locale, string $key): ?string
    {
        $v = self::file($locale)[$key] ?? null;
        return is_string($v) ? $v : null;
    }

    public static function flush(): void
    {
        self::$overrides = null;
        self::$contentCache = [];
        self::$defaults = [];
    }

    /**
     * Text pastrat in setari (prima pagina, SEO), afisat in limba curenta.
     * Ordinea: traducerea scrisa de administrator; apoi traducerea implicita, dar numai cat timp
     * textul in romana este cel implicit (o traducere a unui text schimbat intre timp ar fi gresita);
     * altfel textul in romana.
     */
    public static function setting(string $key, string $default = ''): string
    {
        $ro = (string)Settings::get($key, $default);
        if (self::$locale === self::DEFAULT) {
            return $ro;
        }
        $tr = self::settingTranslation(self::$locale, $key);
        return $tr !== '' ? $tr : $ro;
    }

    /** Traducerea unui text din setari intr-o limba, fara a cadea pe textul in romana ('' = nu exista). */
    public static function settingTranslation(string $locale, string $key): string
    {
        $k = 'setting.' . $key;
        $own = trim((string)(self::overrides()[$locale][$k] ?? ''));
        if ($own !== '') {
            return $own;
        }
        $file = (string)self::fileValue($locale, $k);
        return $file !== '' && trim((string)Settings::get($key, '')) === trim((string)self::fileValue(self::DEFAULT, $k)) ? $file : '';
    }

    /** Salveaza (sau sterge, daca textul este gol) traducerea scrisa de administrator pentru o cheie. */
    public static function saveOverride(string $locale, string $key, string $value): void
    {
        if (!isset(self::SUPPORTED[$locale])) {
            return;
        }
        if (trim($value) === '') {
            App::db()->delete('ui_translations', 'locale = ? AND `key` = ?', [$locale, $key]);
        } else {
            App::db()->run('INSERT INTO ui_translations (locale, `key`, `value`) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', [$locale, $key, $value]);
        }
        self::$overrides = null;
    }

    /** Traducerea scrisa de administrator pentru o cheie (fara textul implicit). */
    public static function override(string $locale, string $key): string
    {
        return (string)(self::overrides()[$locale][$key] ?? '');
    }

    /**
     * Eticheta definita de administrator (nivel de club, unitate): se traduce doar daca exista o cheie
     * pentru ea ("club.tier.jar"); altfel ramane cum a fost scrisa.
     */
    public static function label(string $group, string $name): string
    {
        if (self::$locale === self::DEFAULT || $name === '') {
            return $name;
        }
        $k = $group . '.' . self::slug($name);
        $v = self::overrides()[self::$locale][$k] ?? self::file(self::$locale)[$k] ?? null;
        return is_string($v) && $v !== '' ? $v : $name;
    }

    private static function slug(string $s): string
    {
        $s = strtr(mb_strtolower($s), ['ă' => 'a', 'â' => 'a', 'î' => 'i', 'ș' => 's', 'ş' => 's', 'ț' => 't', 'ţ' => 't']);
        return trim((string)preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    }

    /**
     * Traduceri implicite livrate cu aplicatia (app/content/i18n/<nume>.<limba>.php): emailuri.
     * @return array<string, mixed>
     */
    public static function defaults(string $name, ?string $locale = null): array
    {
        $locale ??= self::$locale;
        $ck = $name . '.' . $locale;
        if (!isset(self::$defaults[$ck])) {
            $f = App::root('app/content/i18n/' . $name . '.' . $locale . '.php');
            self::$defaults[$ck] = isset(self::SUPPORTED[$locale]) && is_file($f) ? (array)require $f : [];
        }
        return self::$defaults[$ck];
    }

    /** Ruleaza o functie in alta limba (emailuri trimise in limba clientului) si revine la limba curenta. */
    public static function in(string $locale, callable $fn): mixed
    {
        $prev = self::$locale;
        self::setLocale(in_array($locale, self::enabled(), true) ? $locale : self::DEFAULT);
        try {
            return $fn();
        } finally {
            self::$locale = $prev;
        }
    }

    /**
     * Traducere de continut (produse, categorii, pagini, campanii).
     * Daca nu exista traducere pentru limba curenta, se foloseste textul in romana.
     */
    public static function content(string $entity, int $id, string $field, ?string $fallback): string
    {
        if (self::$locale === self::DEFAULT) {
            return (string)$fallback;
        }
        $ck = $entity . ':' . self::$locale;
        if (!isset(self::$contentCache[$ck])) {
            self::$contentCache[$ck] = [];
            try {
                foreach (App::db()->all('SELECT entity_id, field, `value` FROM content_translations WHERE entity = ? AND locale = ?', [$entity, self::$locale]) as $r) {
                    self::$contentCache[$ck][(int)$r['entity_id']][$r['field']] = $r['value'];
                }
            } catch (\Throwable) {
            }
        }
        $v = self::$contentCache[$ck][$id][$field] ?? '';
        return $v !== '' ? $v : (string)$fallback;
    }
}
