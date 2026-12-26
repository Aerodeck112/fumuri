<?php
/**
 * FUMURI v1.10.0 - oferta de Revelion: preparatele din oferta de Craciun (aceleasi preturi, la bucata si
 * la kilogram) plus trei garnituri la 200 g / portie, puse in campania de Revelion.
 *
 * - Garniturile sunt intr-o categorie de tip "sezonier": se vand doar prin campanie, nu apar in meniul zilnic.
 * - Nu suprascrie nimic: un produs care exista deja (acelasi slug) ramane cum este; produsele aflate deja in
 *   campanie raman; textele campaniei se schimba doar daca sunt inca cele instalate initial; produsele puse
 *   provizoriu in campanie sunt scoase doar daca lista nu a fost modificata si campania nu are comenzi.
 * - Activarea campaniei, termenul-limita si zilele de ridicare raman decizia administratorului.
 */
declare(strict_types=1);

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Services\Translations;

return static function (Db $db): void {
    $xmas = require App::root('app/content/craciun/oferta.php');
    $offer = require App::root('app/content/revelion/oferta.php');
    $now = now();

    // ------------------------------------------------------------ Garnituri
    [$catSlug, $catName, $catSort] = $offer['category'];
    $catId = (int)$db->val('SELECT id FROM categories WHERE slug = ?', [$catSlug]);
    $catId = $catId ?: $db->insert('categories', [
        'slug' => $catSlug, 'name' => $catName, 'kind' => 'seasonal', 'is_orderable' => 1, 'is_active' => 1, 'sort' => $catSort, 'created_at' => $now,
    ]);
    $sideId = [];
    foreach ($offer['sides'] as $i => [$slug, $name, $lei]) {
        $existing = (int)$db->val('SELECT id FROM products WHERE slug = ?', [$slug]);
        $sideId[$slug] = $existing ?: $db->insert('products', [
            'category_id' => $catId, 'slug' => $slug, 'name' => $name,
            'unit_type' => 'portie', 'weight_grams' => $offer['portion_grams'], 'price_cents' => $lei * 100,
            'min_qty' => 1, 'qty_step' => 1, 'is_active' => 1, 'is_orderable' => 1, 'allergens_confirmed' => 0,
            'needs_review' => 1, 'review_note' => $offer['review_note'],
            'sort' => 3200 + $i * 10, 'created_at' => $now,
        ]);
    }

    // ------------------------------------------------ Campania de Revelion
    $camp = $db->one('SELECT * FROM campaigns WHERE slug = ?', [$offer['campaign']]);
    if ($camp) {
        $cid = (int)$camp['id'];
        $current = $db->col('SELECT p.slug FROM campaign_products cp JOIN products p ON p.id = cp.product_id WHERE cp.campaign_id = ? ORDER BY p.slug', [$cid]);
        sort($current, SORT_STRING);
        $hasOrders = (int)$db->val('SELECT COUNT(*) FROM orders WHERE campaign_id = ?', [$cid]) > 0;
        if (in_array($current, $offer['placeholder_lists'], true) && !$hasOrders) {
            $db->run('DELETE FROM campaign_products WHERE campaign_id = ?', [$cid]);
        }
        $n = 0;
        foreach ($xmas['products'] as [, $slug]) {
            $n++;
            $pid = (int)$db->val('SELECT id FROM products WHERE slug = ?', [$slug]);
            if ($pid) {
                $db->run('INSERT IGNORE INTO campaign_products (campaign_id, product_id, sort, is_highlight) VALUES (?,?,?,0)', [$cid, $pid, $n * 10]);
            }
        }
        foreach ($offer['sides'] as [$slug]) {
            $db->run('INSERT IGNORE INTO campaign_products (campaign_id, product_id, sort, is_highlight) VALUES (?,?,?,0)', [$cid, $sideId[$slug], ++$n * 10]);
        }
        foreach ($offer['campaign_texts'] as $field => [$old, $new]) {
            if (trim((string)$camp[$field]) === $old) {
                $db->run("UPDATE campaigns SET `$field` = ?, updated_at = ? WHERE id = ?", [$new, $now, $cid]);
                // Traducerea textului vechi nu mai este valabila; cea noua vine din traducerile implicite.
                $db->run("DELETE FROM content_translations WHERE entity = 'campaign' AND entity_id = ? AND field = ?", [$cid, $field]);
            }
        }
    }

    // Traducerile in maghiara si engleza pentru garnituri si pentru textele noi.
    Translations::installDefaults($db);
};
