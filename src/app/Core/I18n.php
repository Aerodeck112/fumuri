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
