<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Services\Catalog;
use Fumuri\Services\Media;

/** Catalog: produse (lista, formular, activare rapida, stergere). */
final class ProductsController extends AdminController
{
    use CatalogSupport;

    /** Campuri traduse (aceleasi pe care le localizeaza Catalog::product) => lungime maxima. */
    public const TR_FIELDS = [
        'name' => 190, 'short_description' => 500, 'description' => 10000, 'ingredients' => 5000,
        'allergens_note' => 500, 'unit_label' => 60,
    ];
    private const FILTERS = ['review', 'alergeni', 'inactive', 'campanie'];

    public function index(Request $req): string
    {
        $db = App::db();
        $filtru = $this->query($req, 'filtru', 20);
        $f = [
            'q' => $this->query($req, 'q'),
            'categorie' => (int)$this->query($req, 'categorie', 10),
            'filtru' => in_array($filtru, self::FILTERS, true) ? $filtru : '',
        ];
        $w = ['1=1'];
        $p = [];
        if ($f['q'] !== '') {
            $w[] = '(p.name LIKE ? OR p.slug LIKE ? OR p.sku LIKE ?)';
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $f['q']) . '%';
            array_push($p, $like, $like, $like);
        }
        if ($f['categorie'] > 0) {
            $w[] = 'p.category_id = ?';
            $p[] = $f['categorie'];
        }
        $w[] = match ($f['filtru']) {
            'review' => 'p.needs_review = 1',
            'alergeni' => "p.allergens_confirmed = 0 AND c.kind IN ('food', 'seasonal')",
            'inactive' => 'p.is_active = 0',
            'campanie' => 'EXISTS (SELECT 1 FROM campaign_products cp WHERE cp.product_id = p.id)',
            default => '1=1',
        };
        $rows = $db->all(
            'SELECT p.*, c.name AS category_name, c.kind AS category_kind, c.is_orderable AS category_orderable,
                    (SELECT COUNT(*) FROM campaign_products cp WHERE cp.product_id = p.id) AS campaign_count
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE ' . implode(' AND ', $w) . '
             ORDER BY (c.id IS NULL), c.sort, c.id, p.sort, p.id',
            $p
        );
        $counts = $db->one(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(p.needs_review = 1), 0) AS review,
                    COALESCE(SUM(p.allergens_confirmed = 0 AND c.kind IN ('food', 'seasonal')), 0) AS alergeni,
                    COALESCE(SUM(p.is_active = 0), 0) AS inactive,
                    COALESCE(SUM(EXISTS (SELECT 1 FROM campaign_products cp WHERE cp.product_id = p.id)), 0) AS campanie
             FROM products p LEFT JOIN categories c ON c.id = p.category_id"
        ) ?? [];
        return $this->view('products/index', [
            'title' => 'Produse',
            'rows' => $rows,
            'f' => $f,
            'counts' => array_map('intval', $counts),
            'categories' => $db->all('SELECT id, name, kind FROM categories ORDER BY sort, id'),
            'query' => array_filter($f, static fn($v) => $v !== '' && $v !== 0),
        ]);
    }

    public function form(Request $req): string
    {
        $db = App::db();
        $id = (int)($req->params['id'] ?? 0);
        $p = null;
        if ($id > 0) {
            $p = $db->one('SELECT * FROM products WHERE id = ?', [$id]);
            if (!$p) {
                $this->fail('produse', 'Produsul nu există.');
            }
        }
        $old = $this->old();
        if (($old['_form'] ?? '') !== 'product' || (int)($old['id'] ?? 0) !== $id) {
            $old = [];
        }
        $categories = $db->all('SELECT id, name, kind, is_orderable FROM categories ORDER BY sort, id');
        if (!$p) {
            $cat = (int)$this->query($req, 'categorie', 10);
            $p = [
                'id' => 0, 'category_id' => $cat ?: null, 'unit_type' => 'bucata', 'is_active' => 0, 'is_orderable' => 1,
                'stock_mode' => 'none', 'stock_qty' => 0, 'min_qty' => 1, 'qty_step' => 1, 'capacity_units' => 1,
                'lead_time_hours' => 0, 'needs_review' => 0, 'price_cents' => null,
                'sort' => (int)$db->val('SELECT COALESCE(MAX(sort), 0) + 10 FROM products'),
            ];
        }
        return $this->view('products/form', [
            'title' => $id ? 'Produs: ' . $p['name'] : 'Produs nou',
            'p' => $p,
            'old' => $old,
            'categories' => $categories,
            'allergens' => $db->all('SELECT id, name FROM allergens ORDER BY sort, id'),
            'selAllergens' => array_map('intval', $old ? (array)($old['allergens'] ?? []) : ($id ? $db->col('SELECT allergen_id FROM product_allergens WHERE product_id = ?', [$id]) : [])),
            'groups' => $db->all('SELECT g.id, g.name, g.is_active, (SELECT COUNT(*) FROM options o WHERE o.group_id = g.id AND o.is_active = 1) AS options_count FROM option_groups g ORDER BY g.sort, g.id'),
            'selGroups' => array_map('intval', $old ? (array)($old['option_groups'] ?? []) : ($id ? $db->col('SELECT group_id FROM product_option_groups WHERE product_id = ?', [$id]) : [])),
            'media' => $this->mediaPaths(),
            'maxUpload' => $this->uploadLimit(),
            'tr' => $old && is_array($old['tr'] ?? null) ? $old['tr'] : $this->translations('product', $id),
            'campaigns' => $id ? $db->all('SELECT c.id, c.name FROM campaigns c JOIN campaign_products cp ON cp.campaign_id = c.id WHERE cp.product_id = ? ORDER BY c.sort, c.id', [$id]) : [],
            'orderCount' => $id ? (int)$db->val('SELECT COUNT(DISTINCT order_id) FROM order_items WHERE product_id = ?', [$id]) : 0,
        ]);
    }

    public function save(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM products WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('produse', 'Produsul nu există.');
            }
        }
        $back = $id ? 'produse/' . $id : 'produse/nou';
        $bad = fn(string $msg) => $this->fail($back, $msg, $_POST);

        // --- date de baza
        $name = $req->str('name', 190);
        if ($name === '') {
            $bad('Scrie denumirea produsului.');
        }
        $slug = trim(mb_substr(slugify($req->str('slug', 160) ?: $name), 0, 160), '-');
        if ($slug === '') {
            $bad('Adresa (slug) nu poate fi goală. Folosește litere mici, cifre și cratime.');
        }
        if ($db->val('SELECT 1 FROM products WHERE slug = ? AND id <> ?', [$slug, $id])) {
            $bad('Există deja un produs cu adresa „' . $slug . '”. Alege altă adresă (slug).');
        }
        $categoryId = $req->int('category_id');
        if (!$db->val('SELECT 1 FROM categories WHERE id = ?', [$categoryId])) {
            $bad('Alege categoria produsului.');
        }
        $unitType = $req->str('unit_type', 20);
        if (!isset(Catalog::UNITS[$unitType])) {
            $bad('Alege unitatea de vânzare din listă.');
        }

        // --- marime si portii
        // 0 inseamna "necompletat", la fel ca un camp gol.
        $weight = $this->intIn($req->str('weight_grams', 12), 0, 1000000);
        $volume = $this->intIn($req->str('volume_ml', 12), 0, 100000);
        if ($weight === false || $volume === false) {
            $bad('Gramajul și volumul se scriu ca numere întregi (grame, mililitri), de exemplu 400.');
        }
        $servesMin = $this->intIn($req->str('serves_min', 5), 0, 200);
        $servesMax = $this->intIn($req->str('serves_max', 5), 0, 200);
        if ($servesMin === false || $servesMax === false) {
            $bad('Numărul de persoane trebuie să fie între 1 și 200.');
        }
        [$weight, $volume, $servesMin, $servesMax] = array_map(static fn($n) => $n ?: null, [$weight, $volume, $servesMin, $servesMax]);
        if ($servesMax !== null && ($servesMin === null || $servesMax < $servesMin)) {
            $bad('„Persoane (până la)” trebuie să fie cel puțin cât „Persoane (de la)”.');
        }

        // --- pret
        $price = $this->cents($req->str('price', 20));
        if ($price === false || ($price ?? 0) > 10000000) {
            $bad('Scrie prețul în lei, de exemplu 175 sau 41,50 (maximum 100.000 lei).');
        }
        $price ??= 0;
        $compare = $this->cents($req->str('compare_price', 20));
        if ($compare === false || ($compare ?? 0) > 10000000) {
            $bad('Scrie prețul vechi în lei, de exemplu 199 sau 45,50.');
        }
        if ($compare === 0) {
            $compare = null;
        }
        if ($compare !== null && $compare <= $price) {
            $bad('Prețul vechi (tăiat) trebuie să fie mai mare decât prețul de vânzare. Lasă câmpul gol dacă produsul nu are reducere.');
        }
        $vat = $this->decimal($req->str('vat_rate', 10), 2);
        if ($vat === false || ($vat ?? 0) > 100) {
            $bad('Cota de TVA trebuie să fie un procent între 0 și 100.');
        }
        $isActive = $req->bool('is_active');
        if ($isActive && $price <= 0) {
            $bad('Un produs fără preț nu poate fi activ. Scrie prețul sau debifează „Activ”.');
        }

        // --- stoc si limite
        $stockMode = $req->str('stock_mode', 12);
        if (!in_array($stockMode, ['none', 'tracked'], true)) {
            $bad('Alege modul de stoc din listă.');
        }
        $stockQty = $this->decimal($req->str('stock_qty', 15));
        $minQty = $this->decimal($req->str('min_qty', 15));
        $maxQty = $this->decimal($req->str('max_qty', 15));
        $step = $this->decimal($req->str('qty_step', 15));
        if ($stockQty === false || $minQty === false || $maxQty === false || $step === false) {
            $bad('Cantitățile se scriu ca numere cu cel mult 3 zecimale, de exemplu 1 sau 0,5.');
        }
        $stockQty ??= 0.0;
        $minQty ??= 1.0;
        $step ??= 1.0;
        if ($minQty <= 0 || $minQty > 99999 || $step <= 0 || $step > 99999) {
            $bad('Cantitatea minimă și pasul de cantitate trebuie să fie mai mari decât 0.');
        }
        if ($maxQty !== null && ($maxQty > 99999 || $maxQty < max($minQty, $step))) {
            $bad('Cantitatea maximă trebuie să fie cel puțin cât cantitatea minimă. Lasă câmpul gol pentru „fără limită”.');
        }
        $capacity = $this->decimal($req->str('capacity_units', 12), 2);
        if ($capacity === false || ($capacity ?? 0) > 9999) {
            $bad('Unitățile de capacitate se scriu ca număr cu cel mult 2 zecimale, de exemplu 1 sau 0,25.');
        }
        $lead = $this->intIn($req->str('lead_time_hours', 6), 0, 720);
        if ($lead === false) {
            $bad('Timpul de pregătire trebuie să fie între 0 și 720 de ore.');
        }
        $sort = $this->intIn($req->str('sort', 9), -100000, 100000);
        if ($sort === false) {
            $bad('Ordinea de afișare trebuie să fie un număr întreg.');
        }

        // --- fotografie
        $image = $req->str('image', 255);
        if ($image !== '' && $image !== (string)($existing['image'] ?? '') && !in_array($image, $this->mediaPaths(), true)) {
            $bad('Fotografia aleasă nu există în bibliotecă. Alege alta din listă.');
        }

        // --- alergeni si optiuni
        $allergenIds = $this->idList($req->post('allergens'), $db->col('SELECT id FROM allergens'));
        $groupIds = $this->idList($req->post('option_groups'), $db->col('SELECT id FROM option_groups'));

        // --- verificare
        $needsReview = (int)($existing['needs_review'] ?? 0);
        $reviewNote = $existing['review_note'] ?? null;
        if ($needsReview === 1) {
            if ($req->bool('review_done')) {
                $needsReview = 0;
                $reviewNote = null;
            }
        } elseif ($req->bool('needs_review')) {
            $needsReview = 1;
            $reviewNote = $req->str('review_note', 500) ?: null;
        }

        // Fotografia noua se incarca abia dupa ce toate celelalte date au fost validate.
        $upload = $_FILES['image_upload'] ?? null;
        if (is_array($upload) && !is_array($upload['error'] ?? null) && (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $image = Media::storeUpload($upload, 'catalog', $name);
            } catch (\RuntimeException $e) {
                $bad('Fotografia nu a fost încărcată: ' . $e->getMessage());
            }
        }

        $data = [
            'category_id' => $categoryId,
            'slug' => $slug,
            'sku' => $req->str('sku', 60) ?: null,
            'name' => $name,
            'short_description' => $req->str('short_description', 500) ?: null,
            'description' => $req->str('description', 10000) ?: null,
            'ingredients' => $req->str('ingredients', 5000) ?: null,
            'allergens_note' => $req->str('allergens_note', 500) ?: null,
            'allergens_confirmed' => (int)$req->bool('allergens_confirmed'),
            'unit_type' => $unitType,
            'unit_label' => $req->str('unit_label', 60) ?: null,
            'weight_grams' => $weight,
            'volume_ml' => $volume,
            'serves_min' => $servesMin,
            'serves_max' => $servesMax,
            'price_cents' => $price,
            'compare_price_cents' => $compare,
            'vat_rate' => $vat,
            'image' => $image !== '' ? $image : null,
            'is_active' => (int)$isActive,
            'is_orderable' => (int)$req->bool('is_orderable'),
            'is_featured' => (int)$req->bool('is_featured'),
            'is_extra' => (int)$req->bool('is_extra'),
            'exclude_from_promotions' => (int)$req->bool('exclude_from_promotions'),
            'stock_mode' => $stockMode,
            'stock_qty' => $stockQty,
            'min_qty' => $minQty,
            'max_qty' => $maxQty,
            'qty_step' => $step,
            'capacity_units' => $capacity ?? 1.0,
            'lead_time_hours' => $lead ?? 0,
            'needs_review' => $needsReview,
            'review_note' => $reviewNote,
            'sort' => $sort ?? 0,
            'seo_title' => $req->str('seo_title', 190) ?: null,
            'seo_description' => $req->str('seo_description', 320) ?: null,
        ];

        // Stocul scade automat la fiecare comanda: il rescriem doar daca a fost modificat in formular.
        if ($existing && $req->str('stock_qty', 15) === $req->str('stock_qty_shown', 15)) {
            unset($data['stock_qty']);
        }

        $id = (int)$db->tx(function () use ($db, $id, $data, $allergenIds, $groupIds): int {
            if ($id > 0) {
                $db->update('products', $data + ['updated_at' => now()], 'id = ?', [$id]);
            } else {
                $id = $db->insert('products', $data + ['created_at' => now()]);
            }
            $db->delete('product_allergens', 'product_id = ?', [$id]);
            foreach ($allergenIds as $aid) {
                $db->insert('product_allergens', ['product_id' => $id, 'allergen_id' => $aid]);
            }
            // Grupuri de optiuni: pastram ordinea (sort) randurilor existente.
            $have = array_map('intval', $db->col('SELECT group_id FROM product_option_groups WHERE product_id = ?', [$id]));
            foreach (array_diff($have, $groupIds) as $gid) {
                $db->delete('product_option_groups', 'product_id = ? AND group_id = ?', [$id, $gid]);
            }
            foreach (array_diff($groupIds, $have) as $gid) {
                $db->insert('product_option_groups', ['product_id' => $id, 'group_id' => $gid, 'sort' => 0]);
            }
            $this->saveTranslations('product', $id, self::TR_FIELDS);
            return $id;
        });

        $this->audit($existing ? 'product.updated' : 'product.created', 'product', $id, ['name' => $name, 'active' => (int)$isActive, 'price_cents' => $price]);
        $this->to('produse/' . $id, 'Produsul „' . $name . '” a fost salvat.');
    }

    /** Activare / dezactivare rapida din lista. */
    public function toggle(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $back = $req->str('back', 300);
        $back = preg_match('#^produse(\?[A-Za-z0-9_=&%+.\-]*)?$#', $back) ? $back : 'produse';
        $p = $db->one('SELECT id, name, is_active, price_cents FROM products WHERE id = ?', [$id]);
        if (!$p) {
            $this->fail($back, 'Produsul nu există.');
        }
        $on = (int)$p['is_active'] === 1 ? 0 : 1;
        if ($on === 1 && (int)$p['price_cents'] <= 0) {
            $this->fail($back, 'Produsul „' . $p['name'] . '” nu are preț, deci nu poate fi activat. Deschide produsul și completează prețul.');
        }
        $db->update('products', ['is_active' => $on, 'updated_at' => now()], 'id = ?', [$id]);
        $this->audit($on ? 'product.activated' : 'product.deactivated', 'product', $id, ['name' => $p['name']]);
        $this->to($back, 'Produsul „' . $p['name'] . '” este acum ' . ($on ? 'activ.' : 'inactiv (ascuns de pe site).'));
    }

    public function delete(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $p = $db->one('SELECT id, name FROM products WHERE id = ?', [$id]);
        if (!$p) {
            $this->fail('produse', 'Produsul nu există.');
        }
        $orders = (int)$db->val('SELECT COUNT(DISTINCT order_id) FROM order_items WHERE product_id = ?', [$id]);
        if ($orders > 0) {
            $this->fail('produse/' . $id, 'Produsul „' . $p['name'] . '” apare în ' . $orders . ($orders === 1 ? ' comandă' : ' comenzi') . ' și nu poate fi șters. Dezactivează-l (debifează „Activ”) ca să nu mai apară pe site.');
        }
        $db->tx(function () use ($db, $id): void {
            $db->delete('products', 'id = ?', [$id]);
            $this->deleteTranslations('product', $id);
        });
        $this->audit('product.deleted', 'product', $id, ['name' => $p['name']]);
        $this->to('produse', 'Produsul „' . $p['name'] . '” a fost șters.');
    }
}
