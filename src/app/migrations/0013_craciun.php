<?php
/**
 * FUMURI v1.9.0 - oferta "Preparate de Crăciun": cele 13 preparate transmise de restaurant, cu preturile,
 * descrierile si fotografiile lor, grupate pe Vită / Porc / Pasăre / Pește si puse in campania de Craciun.
 *
 * - Categoriile sunt de tip "sezonier": preparatele se vand doar prin campanie, nu apar in meniul zilnic.
 * - Nu suprascrie nimic: un produs care exista deja (acelasi slug) ramane cum este; textele campaniei se
 *   schimba doar daca sunt inca cele instalate initial; produsele puse provizoriu in campanie sunt scoase
 *   doar daca lista nu a fost modificata si campania nu are comenzi.
 * - Activarea campaniei, termenul-limita si zilele de ridicare raman decizia administratorului.
 */
declare(strict_types=1);

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Services\Media;
use Fumuri\Services\Translations;

return static function (Db $db): void {
    $offer = require App::root('app/content/craciun/oferta.php');
    $now = now();
    @set_time_limit(180);

    // ------------------------------------------------------------ Categorii
    $catId = [];
    foreach ($offer['categories'] as $slug => [$name, $sort]) {
        $id = (int)$db->val('SELECT id FROM categories WHERE slug = ?', [$slug]);
        $catId[$slug] = $id ?: $db->insert('categories', [
            'slug' => $slug, 'name' => $name, 'kind' => 'seasonal', 'is_orderable' => 1, 'is_active' => 1, 'sort' => $sort, 'created_at' => $now,
        ]);
    }

    // -------------------------------------------------------------- Produse
    $allergenId = [];
    foreach ($db->all('SELECT id, code FROM allergens') as $a) {
        $allergenId[$a['code']] = (int)$a['id'];
    }
    $productId = [];
    foreach ($offer['products'] as $i => [$cat, $slug, $name, $unit, $lei, $text, $alt, $allergens]) {
        $existing = (int)$db->val('SELECT id FROM products WHERE slug = ?', [$slug]);
        if ($existing) {
            $productId[$slug] = $existing;
            continue;
        }
        // Fotografia: din pachet in biblioteca media (cu variantele WebP), o singura data.
        $image = null;
        $rel = 'catalog/craciun-' . $slug . '.jpg';
        $source = App::root('app/content/craciun/' . $slug . '.jpg');
        try {
            if (is_file(Media::uploadsDir($rel))) {
                $image = $rel;
            } elseif (is_file($source)) {
                $image = Media::import($source, 'catalog', 'craciun-' . $slug, $alt, false);
            }
            if ($image !== null) {
                $size = @getimagesize(Media::uploadsDir($image)) ?: [0, 0];
                $db->run(
                    'INSERT INTO media (path, mime, width, height, size_bytes, alt, folder, created_at) VALUES (?,?,?,?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE width = VALUES(width), height = VALUES(height), size_bytes = VALUES(size_bytes)',
                    [$image, 'image/jpeg', (int)$size[0], (int)$size[1], (int)@filesize(Media::uploadsDir($image)), $alt, 'catalog', $now]
                );
            }
        } catch (\Throwable) {
            $image = null; // produsul se creeaza si fara fotografie; se poate incarca din administrare
        }
        $kg = $unit === 'kg';
        $productId[$slug] = $db->insert('products', [
            'category_id' => $catId[$cat], 'slug' => $slug, 'name' => $name, 'short_description' => $text,
            'unit_type' => $unit, 'price_cents' => $lei * 100, 'image' => $image,
            'min_qty' => $kg ? $offer['kg']['min_qty'] : 1, 'qty_step' => $kg ? $offer['kg']['qty_step'] : 1,
            'is_active' => 1, 'is_orderable' => 1, 'allergens_confirmed' => 0,
            'needs_review' => $image === null ? 1 : 0,
            'review_note' => $image === null ? 'Fotografia nu a putut fi instalată automat. Încarc-o din pagina produsului.' : null,
            'sort' => 3000 + $i * 10, 'created_at' => $now,
        ]);
        // Alergenii evidenti (pestele) sunt bifati, dar raman neconfirmati pana ii verifica restaurantul.
        foreach ($allergens as $code) {
            if (isset($allergenId[$code])) {
                $db->run('INSERT IGNORE INTO product_allergens (product_id, allergen_id) VALUES (?,?)', [$productId[$slug], $allergenId[$code]]);
            }
        }
    }

    // ------------------------------------------------- Campania de Craciun
    $camp = $db->one("SELECT * FROM campaigns WHERE slug = 'platouri-craciun'");
    if ($camp) {
        $cid = (int)$camp['id'];
        $current = $db->col('SELECT p.slug FROM campaign_products cp JOIN products p ON p.id = cp.product_id WHERE cp.campaign_id = ? ORDER BY p.slug', [$cid]);
        $hasOrders = (int)$db->val('SELECT COUNT(*) FROM orders WHERE campaign_id = ?', [$cid]) > 0;
        if (array_values($current) === $offer['placeholder_products'] && !$hasOrders) {
            $db->run('DELETE FROM campaign_products WHERE campaign_id = ?', [$cid]);
        }
        $n = 0;
        foreach ($offer['products'] as [, $slug]) {
            $db->run('INSERT IGNORE INTO campaign_products (campaign_id, product_id, sort, is_highlight) VALUES (?,?,?,0)', [$cid, $productId[$slug], ++$n * 10]);
        }
        foreach ($offer['campaign_texts'] as $field => [$old, $new]) {
            if (trim((string)$camp[$field]) === $old) {
                $db->run("UPDATE campaigns SET `$field` = ?, updated_at = ? WHERE id = ?", [$new, $now, $cid]);
                // Traducerea textului vechi nu mai este valabila; cea noua vine din traducerile implicite.
                $db->run("DELETE FROM content_translations WHERE entity = 'campaign' AND entity_id = ? AND field = ?", [$cid, $field]);
            }
        }
    }

    // Produsul provizoriu "Ciolan afumat" (fara pret, inactiv) este inlocuit de "Ciolan de porc" din oferta.
    $old = $db->one("SELECT id FROM products WHERE slug = 'ciolan-afumat' AND name = 'Ciolan afumat' AND price_cents = 0 AND is_active = 0 AND needs_review = 1");
    if ($old && !(int)$db->val('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [(int)$old['id']])) {
        $db->run("DELETE FROM content_translations WHERE entity = 'product' AND entity_id = ?", [(int)$old['id']]);
        $db->run('DELETE FROM products WHERE id = ?', [(int)$old['id']]);
    }

    // Traducerile in maghiara si engleza pentru preparatele si textele noi.
    Translations::installDefaults($db);
};
