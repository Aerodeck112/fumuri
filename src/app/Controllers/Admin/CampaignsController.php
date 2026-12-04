<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Session;
use Fumuri\Services\Campaigns;

/** Campanii sezoniere: lista, formular, produsele campaniei, activare. */
final class CampaignsController extends AdminController
{
    use CatalogSupport;

    public const THEMES = ['christmas', 'newyear', 'easter', 'generic'];
    /** Campuri traduse => lungime maxima. */
    public const TR_FIELDS = [
        'name' => 150, 'hero_kicker' => 150, 'hero_title' => 255, 'hero_subtitle' => 2000, 'intro_title' => 255,
        'intro_text' => 10000, 'notice' => 5000, 'delivery_info' => 5000, 'seo_title' => 190, 'seo_description' => 320,
    ];
    /** Adrese de prim nivel ocupate de rutele fixe ale site-ului. */
    private const RESERVED = [
        'meniu', 'contact', 'cos', 'comanda', 'control', 'produs', 'plata', 'api', 'install', 'hu', 'en',
        'ro', 'webhooks', 'feed', 'cron', 'uploads', 'assets', 'app', 'storage', 'vendor',
    ];
    private const MAX_FAQ = 30;

    /** Numarul produselor active, cu pret, atasate campaniei. */
    private function sellableCount(int $id): int
    {
        return (int)App::db()->val(
            'SELECT COUNT(*) FROM campaign_products cp JOIN products p ON p.id = cp.product_id
             WHERE cp.campaign_id = ? AND p.is_active = 1 AND p.price_cents > 0',
            [$id]
        );
    }

    /** Ce ar impiedica o campanie activa sa primeasca comenzi. @return string[] */
    private function warnings(array $c): array
    {
        $w = [];
        if (!$c['order_deadline']) {
            $w[] = 'nu are termen-limită pentru comenzi';
        } elseif (strtotime((string)$c['order_deadline']) < time()) {
            $w[] = 'termenul-limită pentru comenzi (' . dmy($c['order_deadline']) . ') a trecut';
        }
        if (!$c['pickup_from'] || !$c['pickup_until']) {
            $w[] = 'nu are zilele de ridicare completate';
        } elseif ((string)$c['pickup_until'] < date('Y-m-d')) {
            $w[] = 'zilele de ridicare (până la ' . dmy($c['pickup_until'], false) . ') au trecut';
        }
        if ($this->sellableCount((int)$c['id']) === 0) {
            $w[] = 'nu are niciun produs activ cu preț';
        }
        return $w;
    }

    public function index(Request $req): string
    {
        $rows = App::db()->all(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM campaign_products cp WHERE cp.campaign_id = c.id) AS product_count,
                    (SELECT COUNT(*) FROM campaign_products cp JOIN products p ON p.id = cp.product_id
                      WHERE cp.campaign_id = c.id AND p.is_active = 1 AND p.price_cents > 0) AS sellable_count,
                    (SELECT COUNT(*) FROM orders o WHERE o.campaign_id = c.id) AS order_count
             FROM campaigns c ORDER BY c.sort, c.id'
        );
        return $this->view('campaigns/index', ['title' => 'Campanii sezoniere', 'rows' => $rows]);
    }

    public function form(Request $req): string
    {
        $db = App::db();
        $id = (int)($req->params['id'] ?? 0);
        $c = null;
        if ($id > 0) {
            $c = $db->one('SELECT * FROM campaigns WHERE id = ?', [$id]);
            if (!$c) {
                $this->fail('campanii', 'Campania nu există.');
            }
        }
        $old = $this->old();
        $oldMain = ($old['_form'] ?? '') === 'campaign' && (int)($old['id'] ?? 0) === $id ? $old : [];
        $oldItems = ($old['_form'] ?? '') === 'campaign_products' && (int)($old['id'] ?? 0) === $id && is_array($old['items'] ?? null) ? $old['items'] : [];

        $faq = [];
        if ($oldMain) {
            foreach (is_array($oldMain['faq'] ?? null) ? $oldMain['faq'] : [] as $row) {
                if (is_array($row)) {
                    $faq[] = ['q' => $this->clean($row['q'] ?? '', 300), 'a' => $this->clean($row['a'] ?? '', 3000)];
                }
            }
        } elseif ($c) {
            $decoded = json_decode((string)$c['faq'], true);
            foreach (is_array($decoded) ? $decoded : [] as $row) {
                if (is_array($row)) {
                    $faq[] = ['q' => $this->clean($row['q'] ?? '', 300), 'a' => $this->clean($row['a'] ?? '', 3000)];
                }
            }
        }
        $gallery = $oldMain
            ? array_map(fn($v) => $this->clean($v, 255), is_array($oldMain['gallery'] ?? null) ? array_values($oldMain['gallery']) : [])
            : ($c ? Campaigns::gallery($c) : []);

        $products = [];
        if ($c) {
            // Preparatele active + tot ce este deja in campanie (chiar daca intre timp a fost dezactivat).
            $products = $db->all(
                "SELECT p.id, p.name, p.price_cents, p.is_active, p.stock_mode, p.stock_qty, cat.name AS category_name,
                        cp.product_id AS attached, cp.sort AS cp_sort, cp.stock_limit, cp.stock_sold, cp.is_highlight
                 FROM products p
                 LEFT JOIN categories cat ON cat.id = p.category_id
                 LEFT JOIN campaign_products cp ON cp.product_id = p.id AND cp.campaign_id = ?
                 WHERE cp.product_id IS NOT NULL OR (p.is_active = 1 AND cat.kind IN ('food', 'seasonal'))
                 ORDER BY (cp.product_id IS NULL), cp.sort, (cat.kind <> 'seasonal'), cat.sort, p.sort, p.id",
                [$id]
            );
        }
        return $this->view('campaigns/form', [
            'title' => $c ? 'Campanie: ' . $c['name'] : 'Campanie nouă',
            'c' => $c ?? ['id' => 0, 'theme' => 'generic', 'is_active' => 0, 'show_in_nav' => 1, 'sort' => (int)$db->val('SELECT COALESCE(MAX(sort), 0) + 10 FROM campaigns')],
            'old' => $oldMain,
            'oldItems' => $oldItems,
            'faq' => $faq,
            'gallery' => $gallery,
            'media' => $this->mediaPaths(),
            'tr' => $oldMain && is_array($oldMain['tr'] ?? null) ? $oldMain['tr'] : $this->translations('campaign', $id),
            'products' => $products,
            'warnings' => $c && (int)$c['is_active'] === 1 ? $this->warnings($c) : [],
            'orderCount' => $c ? (int)$db->val('SELECT COUNT(*) FROM orders WHERE campaign_id = ?', [$id]) : 0,
        ]);
    }

    public function save(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM campaigns WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('campanii', 'Campania nu există.');
            }
        }
        $back = $id ? 'campanii/' . $id : 'campanii/nou';
        $bad = fn(string $msg) => $this->fail($back, $msg, $_POST);

        $name = $req->str('name', 150);
        if ($name === '') {
            $bad('Scrie denumirea campaniei.');
        }
        $slug = trim(mb_substr(slugify($req->str('slug', 120) ?: $name), 0, 120), '-');
        if (strlen($slug) < 2) {
            $bad('Adresa (slug) trebuie să aibă cel puțin 2 caractere: litere mici, cifre și cratime.');
        }
        if (in_array($slug, self::RESERVED, true)) {
            $bad('Adresa „/' . $slug . '” este folosită deja de site. Alege altă adresă (slug).');
        }
        if ($db->val('SELECT 1 FROM campaigns WHERE slug = ? AND id <> ?', [$slug, $id])) {
            $bad('Există deja o campanie cu adresa „' . $slug . '”. Alege altă adresă (slug).');
        }
        if ($db->val('SELECT 1 FROM pages WHERE slug = ?', [$slug])) {
            $bad('Există deja o pagină de conținut cu adresa „/' . $slug . '”. Alege altă adresă (slug) pentru campanie.');
        }
        $theme = $req->str('theme', 30);
        if (!in_array($theme, self::THEMES, true)) {
            $bad('Alege tema campaniei din listă.');
        }

        // --- perioade
        $visibleFrom = $this->dtInput($req->str('visible_from', 30));
        $visibleUntil = $this->dtInput($req->str('visible_until', 30));
        $deadline = $this->dtInput($req->str('order_deadline', 30));
        $pickupFrom = $this->dateInput($req->str('pickup_from', 12));
        $pickupUntil = $this->dateInput($req->str('pickup_until', 12));
        if ($visibleFrom === false || $visibleUntil === false || $deadline === false || $pickupFrom === false || $pickupUntil === false) {
            $bad('Una dintre date nu a putut fi citită. Alege datele din calendar.');
        }
        if ($visibleFrom && $visibleUntil && $visibleUntil < $visibleFrom) {
            $bad('„Vizibilă până la” nu poate fi înainte de „Vizibilă de la”.');
        }
        if ($pickupFrom && $pickupUntil && $pickupUntil < $pickupFrom) {
            $bad('Ultima zi de ridicare nu poate fi înainte de prima zi de ridicare.');
        }
        if ($deadline && $pickupUntil && substr($deadline, 0, 10) > $pickupUntil) {
            $bad('Termenul-limită pentru comenzi nu poate fi după ultima zi de ridicare.');
        }

        // --- imagini
        $paths = $this->mediaPaths();
        $hero = $req->str('hero_image', 255);
        if ($hero !== '' && $hero !== (string)($existing['hero_image'] ?? '') && !in_array($hero, $paths, true)) {
            $bad('Imaginea principală aleasă nu există în bibliotecă. Alege alta din listă.');
        }
        $keep = $existing ? Campaigns::gallery($existing) : [];
        $gallery = [];
        foreach (is_array($req->post('gallery')) ? $req->post('gallery') : [] as $g) {
            $g = $this->clean($g, 255);
            if ($g === '' || in_array($g, $gallery, true)) {
                continue;
            }
            if (!in_array($g, $paths, true) && !in_array($g, $keep, true)) {
                $bad('O fotografie din galerie nu există în bibliotecă. Alege alta din listă.');
            }
            $gallery[] = $g;
        }
        $gallery = array_slice($gallery, 0, 3);

        // --- comanda minima
        $minOrder = $this->cents($req->str('min_order', 20));
        if ($minOrder === false || ($minOrder ?? 0) > 10000000) {
            $bad('Scrie comanda minimă în lei, de exemplu 150. Lasă gol sau 0 pentru „fără minim”.');
        }
        $sort = $this->intIn($req->str('sort', 9), -100000, 100000);
        if ($sort === false) {
            $bad('Ordinea de afișare trebuie să fie un număr întreg.');
        }

        // --- intrebari frecvente
        $faq = [];
        foreach (is_array($req->post('faq')) ? $req->post('faq') : [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $q = $this->clean($row['q'] ?? '', 300);
            $a = $this->clean($row['a'] ?? '', 3000);
            if ($q === '' && $a === '') {
                continue;
            }
            if ($q === '' || $a === '') {
                $bad('Fiecare întrebare frecventă are nevoie și de întrebare, și de răspuns. Completează-le pe amândouă sau elimină rândul.');
            }
            $faq[] = ['q' => $q, 'a' => $a];
        }
        if (count($faq) > self::MAX_FAQ) {
            $bad('Sunt permise cel mult ' . self::MAX_FAQ . ' de întrebări frecvente.');
        }

        $data = [
            'slug' => $slug,
            'name' => $name,
            'theme' => $theme,
            'is_active' => (int)$req->bool('is_active'),
            'show_in_nav' => (int)$req->bool('show_in_nav'),
            'visible_from' => $visibleFrom,
            'visible_until' => $visibleUntil,
            'order_deadline' => $deadline,
            'pickup_from' => $pickupFrom,
            'pickup_until' => $pickupUntil,
            'hero_kicker' => $req->str('hero_kicker', 150) ?: null,
            'hero_title' => $req->str('hero_title', 255) ?: null,
            'hero_subtitle' => $req->str('hero_subtitle', 2000) ?: null,
            'hero_image' => $hero !== '' ? $hero : null,
            'intro_title' => $req->str('intro_title', 255) ?: null,
            'intro_text' => $req->str('intro_text', 10000) ?: null,
            'notice' => $req->str('notice', 5000) ?: null,
            'delivery_info' => $req->str('delivery_info', 5000) ?: null,
            'faq' => $faq ? json_encode($faq, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'gallery' => $gallery ? json_encode($gallery, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'min_order_cents' => $minOrder ?? 0,
            'seo_title' => $req->str('seo_title', 190) ?: null,
            'seo_description' => $req->str('seo_description', 320) ?: null,
            'sort' => $sort ?? 0,
        ];
        $id = (int)$db->tx(function () use ($db, $id, $data): int {
            if ($id > 0) {
                $db->update('campaigns', $data + ['updated_at' => now()], 'id = ?', [$id]);
            } else {
                $id = $db->insert('campaigns', $data + ['created_at' => now()]);
            }
            $this->saveTranslations('campaign', $id, self::TR_FIELDS);
            return $id;
        });
        Campaigns::flush();
        $this->audit($existing ? 'campaign.updated' : 'campaign.created', 'campaign', $id, ['name' => $name, 'slug' => $slug, 'active' => $data['is_active']]);

        if ($data['is_active'] === 1 && (!$existing || (int)$existing['is_active'] !== 1)) {
            $w = $this->warnings($data + ['id' => $id]);
            if ($w) {
                Session::flash('warning', 'Campania este activă, dar verifică: ' . implode('; ', $w) . '.');
            }
        }
        $this->to('campanii/' . $id, $existing ? 'Campania „' . $name . '” a fost salvată.' : 'Campania „' . $name . '” a fost creată. Alege mai jos produsele ei.');
    }

    /** Activare / dezactivare rapida din lista. */
    public function toggle(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $c = $db->one('SELECT * FROM campaigns WHERE id = ?', [$id]);
        if (!$c) {
            $this->fail('campanii', 'Campania nu există.');
        }
        $on = (int)$c['is_active'] === 1 ? 0 : 1;
        $db->update('campaigns', ['is_active' => $on, 'updated_at' => now()], 'id = ?', [$id]);
        Campaigns::flush();
        $this->audit($on ? 'campaign.activated' : 'campaign.deactivated', 'campaign', $id, ['name' => $c['name']]);
        if ($on === 1) {
            $w = $this->warnings($c);
            if ($w) {
                Session::flash('warning', 'Campania „' . $c['name'] . '” a fost activată, dar verifică: ' . implode('; ', $w) . '.');
            }
        }
        $this->to('campanii', 'Campania „' . $c['name'] . '” este acum ' . ($on ? 'activă.' : 'inactivă (pagina ei nu mai este vizibilă).'));
    }

    /** Produsele campaniei: includere, ordine, stoc limitat, evidentiere. Nu modifica niciodata stock_sold. */
    public function products(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $c = $db->one('SELECT id, name FROM campaigns WHERE id = ?', [$id]);
        if (!$c) {
            $this->fail('campanii', 'Campania nu există.');
        }
        $back = 'campanii/' . $id . '#produse';
        $bad = fn(string $msg) => $this->fail($back, $msg, $_POST);
        $items = $req->post('items');
        // Campul de control de la sfarsitul formularului lipseste daca serverul a trunchiat datele (max_input_vars).
        if (!is_array($items) || $req->str('_end', 2) !== '1') {
            $bad('Lista de produse nu a fost primită complet. Reîncarcă pagina și încearcă din nou.');
        }

        $current = [];
        foreach ($db->all('SELECT product_id, stock_sold FROM campaign_products WHERE campaign_id = ?', [$id]) as $r) {
            $current[(int)$r['product_id']] = (float)$r['stock_sold'];
        }
        $names = [];
        foreach ($db->all('SELECT id, name FROM products') as $p) {
            $names[(int)$p['id']] = (string)$p['name'];
        }

        // --- validare, inainte de orice scriere
        $set = [];
        $remove = [];
        foreach ($items as $pid => $row) {
            $pid = is_int($pid) || ctype_digit((string)$pid) ? (int)$pid : 0;
            if ($pid <= 0 || !isset($names[$pid]) || !is_array($row)) {
                continue;
            }
            $on = in_array($row['on'] ?? null, ['1', 1], true);
            if (!$on) {
                if (isset($current[$pid])) {
                    $remove[] = $pid;
                }
                continue;
            }
            $sort = $this->intIn($this->clean($row['sort'] ?? '', 9), -100000, 100000);
            if ($sort === false) {
                $bad('Ordinea pentru „' . $names[$pid] . '” trebuie să fie un număr întreg.');
            }
            $limit = $this->decimal($this->clean($row['stock_limit'] ?? '', 15));
            if ($limit === false || ($limit ?? 0) > 999999) {
                $bad('Stocul limitat pentru „' . $names[$pid] . '” trebuie să fie un număr, de exemplu 20. Lasă gol pentru „nelimitat”.');
            }
            $set[$pid] = ['sort' => $sort ?? 0, 'stock_limit' => $limit, 'is_highlight' => in_array($row['highlight'] ?? null, ['1', 1], true) ? 1 : 0];
        }

        $kept = [];
        $stats = $db->tx(function () use ($db, $id, $set, $remove, $current, $names, &$kept): array {
            $kept = [];
            $added = 0;
            $removed = 0;
            foreach ($set as $pid => $row) {
                if (isset($current[$pid])) {
                    $db->update('campaign_products', $row, 'campaign_id = ? AND product_id = ?', [$id, $pid]);
                } else {
                    $db->insert('campaign_products', ['campaign_id' => $id, 'product_id' => $pid] + $row);
                    $added++;
                }
            }
            foreach ($remove as $pid) {
                // Conditia pe stock_sold este verificata din nou in SQL: o comanda poate aparea intre timp.
                if ($db->delete('campaign_products', 'campaign_id = ? AND product_id = ? AND stock_sold = 0', [$id, $pid]) > 0) {
                    $removed++;
                } else {
                    $kept[] = $names[$pid];
                }
            }
            return [$added, $removed];
        });
        Campaigns::flush();
        $this->audit('campaign.products', 'campaign', $id, ['count' => count($set) + count($kept), 'added' => $stats[0], 'removed' => $stats[1], 'kept_with_sales' => count($kept)]);
        if ($kept) {
            Session::flash('warning', 'Au rămas în campanie, pentru că au deja vânzări în ea: ' . implode(', ', $kept) . '. Dacă nu mai vrei să fie comandate, setează stocul limitat la cantitatea vândută sau dezactivează produsul.');
        }
        $this->to($back, 'Produsele campaniei „' . $c['name'] . '” au fost salvate.');
    }

    public function delete(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $c = $db->one('SELECT id, name FROM campaigns WHERE id = ?', [$id]);
        if (!$c) {
            $this->fail('campanii', 'Campania nu există.');
        }
        $orders = (int)$db->val('SELECT COUNT(*) FROM orders WHERE campaign_id = ?', [$id])
            + (int)$db->val('SELECT COUNT(*) FROM order_items WHERE campaign_id = ?', [$id]);
        if ($orders > 0) {
            $this->fail('campanii/' . $id, 'Campania „' . $c['name'] . '” are comenzi și nu poate fi ștearsă. Dezactiveaz-o ca să nu mai fie vizibilă pe site.');
        }
        $linked = (int)$db->val('SELECT COUNT(*) FROM promotions WHERE campaign_id = ?', [$id]) + (int)$db->val('SELECT COUNT(*) FROM coupons WHERE campaign_id = ?', [$id]);
        if ($linked > 0) {
            $this->fail('campanii/' . $id, 'Campania „' . $c['name'] . '” este folosită de ' . $linked . ($linked === 1 ? ' promoție sau cupon' : ' promoții sau cupoane') . '. Șterge-le sau mută-le întâi din „Promoții și cupoane”.');
        }
        $db->tx(function () use ($db, $id): void {
            // Produsele atasate (campaign_products) se sterg odata cu campania (cheie externa cu CASCADE).
            $db->delete('campaigns', 'id = ?', [$id]);
            $this->deleteTranslations('campaign', $id);
        });
        Campaigns::flush();
        $this->audit('campaign.deleted', 'campaign', $id, ['name' => $c['name']]);
        $this->to('campanii', 'Campania „' . $c['name'] . '” a fost ștearsă.');
    }
}
