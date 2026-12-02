<?php
declare(strict_types=1);

namespace Fumuri\Services;

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Core\I18n;

/**
 * Traducerile de continut (produse, categorii, optiuni, campanii, pagini, fotografii):
 * instalarea traducerilor implicite livrate cu aplicatia si raportul cu ce a ramas netradus.
 */
final class Translations
{
    /** entitate => [tabel, coloana-cheie din fisierele de traduceri, campuri traduse, eticheta, adresa de editare] */
    public const ENTITIES = [
        'category' => ['categories', 'slug', ['name', 'description', 'note'], 'Categorii', 'categorii'],
        'product' => ['products', 'slug', ['name', 'short_description', 'description', 'ingredients', 'allergens_note', 'unit_label', 'seo_title', 'seo_description'], 'Produse', 'produse/{id}'],
        'option_group' => ['option_groups', 'name', ['name'], 'Grupuri de opțiuni', 'optiuni'],
        'option' => ['options', 'name', ['name'], 'Opțiuni', 'optiuni'],
        'campaign' => ['campaigns', 'slug', ['name', 'hero_kicker', 'hero_title', 'hero_subtitle', 'intro_title', 'intro_text', 'notice', 'delivery_info', 'faq', 'seo_title', 'seo_description'], 'Campanii', 'campanii/{id}'],
        'page' => ['pages', 'slug', ['title', 'body', 'seo_title', 'seo_description'], 'Pagini', 'pagini/{id}'],
        'media' => ['media', 'path', ['alt'], 'Fotografii (text alternativ)', 'fotografii'],
        'reward' => ['loyalty_rewards', 'id', ['name'], 'Recompense FUMURI Club', 'club/setari#recompense'],
    ];

    /** Cuvinte si litere dupa care recunoastem un text scris in romana (denumirile ca "Mojito" nu au nevoie de traducere). */
    private const ROMANIAN = '/[ăâîșşțţ]|\b(și|si|de|la|cu|pentru|sau|din|în|este|sunt|pe|fără|fara|cartofi|sos|salată|salata|pui|porc|vită|vita|apă|apa|bere|cafea|ceai|lei|buc|porție|portie|platou|comandă|comanda)\b/ui';

    /**
     * Instaleaza traducerile implicite (app/content/i18n/catalog.<limba>.php si pages.<limba>.php).
     * Nu suprascrie nimic: sare peste campurile care au deja o traducere si peste cele al caror text
     * in romana a fost modificat fata de cel instalat (o traducere a textului vechi ar fi gresita).
     * @return array{added:int, changed:int, existing:int}
     */
    public static function installDefaults(Db $db): array
    {
        $src = self::load('source');
        $stats = ['added' => 0, 'changed' => 0, 'existing' => 0];
        $have = [];
        foreach ($db->all('SELECT entity, entity_id, locale, field FROM content_translations') as $r) {
            $have[$r['entity'] . ':' . $r['entity_id'] . ':' . $r['locale'] . ':' . $r['field']] = true;
        }
        foreach (array_diff(array_keys(I18n::SUPPORTED), [I18n::DEFAULT]) as $locale) {
            $data = self::load('catalog.' . $locale) + ['page' => self::load('pages.' . $locale)];
            foreach ($data as $entity => $rows) {
                if (!isset(self::ENTITIES[$entity]) || !is_array($rows)) {
                    continue;
                }
                [$table, $keyCol, $fields] = self::ENTITIES[$entity];
                foreach ($rows as $key => $texts) {
                    foreach ($db->all("SELECT * FROM `$table` WHERE `$keyCol` = ?", [(string)$key]) as $row) {
                        foreach ((array)$texts as $field => $text) {
                            $text = trim((string)$text);
                            if ($text === '' || !in_array($field, $fields, true) || !array_key_exists($field, $row)) {
                                continue;
                            }
                            $id = (int)$row['id'];
                            if (isset($have["$entity:$id:$locale:$field"])) {
                                $stats['existing']++;
                                continue;
                            }
                            if (substr(md5(trim((string)$row[$field])), 0, 12) !== ($src[$entity][$key][$field] ?? '')) {
                                $stats['changed']++;
                                continue;
                            }
                            $db->run('INSERT INTO content_translations (entity, entity_id, locale, field, `value`) VALUES (?,?,?,?,?)', [$entity, $id, $locale, $field, $text]);
                            $have["$entity:$id:$locale:$field"] = true;
                            $stats['added']++;
                        }
                    }
                }
            }
        }
        I18n::flush();
        return $stats;
    }

    /**
     * Ce continut vizibil pe site pare scris in romana si nu are traducere, pe limba.
     * @return array<string, array{total:int, missing:int, items:list<array{entity:string,label:string,name:string,fields:list<string>,url:string}>}>
     */
    public static function coverage(int $maxItems = 60): array
    {
        $db = App::db();
        $have = [];
        foreach ($db->all("SELECT entity, entity_id, locale, field FROM content_translations WHERE `value` <> ''") as $r) {
            $have[$r['locale']][$r['entity']][(int)$r['entity_id']][$r['field']] = true;
        }
        $where = [
            'categories' => 'is_active = 1', 'products' => 'is_active = 1', 'campaigns' => 'is_active = 1', 'pages' => 'is_published = 1',
            'loyalty_rewards' => 'is_active = 1',
        ];
        $out = [];
        foreach (array_diff(array_keys(I18n::SUPPORTED), [I18n::DEFAULT]) as $locale) {
            $out[$locale] = ['total' => 0, 'missing' => 0, 'items' => []];
        }
        foreach (self::ENTITIES as $entity => [$table, , $fields, $label, $path]) {
            try {
                $rows = $db->all("SELECT * FROM `$table`" . (isset($where[$table]) ? ' WHERE ' . $where[$table] : '') . ' ORDER BY id');
            } catch (\Throwable) {
                continue;
            }
            foreach ($rows as $row) {
                $id = (int)$row['id'];
                $need = [];
                foreach ($fields as $f) {
                    $v = trim(strip_tags((string)($row[$f] ?? '')));
                    if ($v !== '' && preg_match(self::ROMANIAN, $v)) {
                        $need[] = $f;
                    }
                }
                if (!$need) {
                    continue;
                }
                foreach ($out as $locale => &$o) {
                    $o['total'] += count($need);
                    $miss = array_values(array_filter($need, static fn(string $f) => empty($have[$locale][$entity][$id][$f])));
                    if ($miss) {
                        $o['missing'] += count($miss);
                        if (count($o['items']) < $maxItems) {
                            $o['items'][] = [
                                'entity' => $entity, 'label' => $label,
                                'name' => (string)($row['name'] ?? $row['title'] ?? $row['path'] ?? ('#' . $id)),
                                'fields' => $miss, 'url' => str_replace('{id}', (string)$id, $path),
                            ];
                        }
                    }
                }
                unset($o);
            }
        }
        return $out;
    }

    private static function load(string $name): array
    {
        $f = App::root('app/content/i18n/' . $name . '.php');
        return is_file($f) ? (array)require $f : [];
    }
}
