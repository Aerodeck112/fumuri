<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;

/** Promotii automate, cupoane si regula de cumul a reducerilor (o singura pagina). */
final class PromotionsController extends AdminController
{
    use CatalogSupport;

    public const TYPES = ['percent' => 'Procent din valoarea produselor', 'fixed' => 'Sumă fixă, în lei'];
    public const APPLIES = ['all' => 'Ridicare și livrare', 'pickup' => 'Doar ridicare personală', 'delivery' => 'Doar livrare'];
    public const STACKING = ['stack' => 'Reducerile cumulabile se adună', 'best' => 'Se aplică doar cea mai mare reducere'];
    /** Promotia instalata odata cu aplicatia (reducerea pentru ridicare personala): se poate dezactiva, nu sterge. */
    public const PROTECTED_CODE = 'pickup';

    public function index(Request $req): string
    {
        $db = App::db();
        $promoId = (int)$this->query($req, 'promotie', 10);
        $couponId = (int)$this->query($req, 'cupon', 10);
        $promo = null;
        $coupon = null;
        if ($promoId > 0 && !($promo = $db->one('SELECT * FROM promotions WHERE id = ?', [$promoId]))) {
            $this->fail('promotii', 'Promoția nu există.');
        }
        if ($couponId > 0 && !($coupon = $db->one('SELECT * FROM coupons WHERE id = ?', [$couponId]))) {
            $this->fail('promotii', 'Cuponul nu există.');
        }
        $old = $this->old();
        $form = (string)($old['_form'] ?? '');
        $products = [];
        foreach ($db->all('SELECT p.id, p.name, p.is_active, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY (c.id IS NULL), c.sort, c.id, p.sort, p.id') as $p) {
            $products[(string)($p['category_name'] ?? 'Fără categorie')][] = $p;
        }
        return $this->view('promotions', [
            'title' => 'Promoții și cupoane',
            'stacking' => Settings::get('promo.stacking', 'stack') === 'best' ? 'best' : 'stack',
            'promos' => $db->all('SELECT p.*, c.name AS campaign_name FROM promotions p LEFT JOIN campaigns c ON c.id = p.campaign_id ORDER BY p.sort, p.id'),
            'coupons' => $db->all(
                'SELECT k.*, c.name AS campaign_name, (SELECT COUNT(*) FROM coupon_redemptions r WHERE r.coupon_id = k.id) AS redemptions
                 FROM coupons k LEFT JOIN campaigns c ON c.id = k.campaign_id ORDER BY k.is_active DESC, k.id DESC'
            ),
            'promo' => $promo ?? ['id' => 0, 'type' => 'percent', 'applies_to' => 'all', 'stackable' => 1, 'is_active' => 1, 'sort' => (int)$db->val('SELECT COALESCE(MAX(sort), 0) + 10 FROM promotions')],
            'coupon' => $coupon ?? ['id' => 0, 'type' => 'percent', 'applies_to' => 'all', 'stackable' => 1, 'is_active' => 1],
            'oldPromo' => $form === 'promotion' && (int)($old['id'] ?? 0) === $promoId ? $old : [],
            'oldCoupon' => $form === 'coupon' && (int)($old['id'] ?? 0) === $couponId ? $old : [],
            'campaigns' => $db->all('SELECT id, name, is_active FROM campaigns ORDER BY sort, id'),
            'products' => $products,
            'categories' => $db->all('SELECT id, name FROM categories ORDER BY sort, id'),
        ]);
    }

    /** Regula de cumul a reducerilor (folosita de Pricing::resolve). */
    public function rules(Request $req): never
    {
        $value = $req->str('stacking', 10);
        if (!isset(self::STACKING[$value])) {
            $this->fail('promotii', 'Alege una dintre cele două reguli.');
        }
        Settings::set('promo.stacking', $value);
        $this->audit('promotions.rules', 'settings', 'promo.stacking', ['value' => $value]);
        $this->to('promotii', 'Regula a fost salvată: ' . mb_strtolower(mb_substr(self::STACKING[$value], 0, 1)) . mb_substr(self::STACKING[$value], 1) . '.');
    }

    /**
     * Campurile comune promotiilor si cupoanelor (tip, valoare, conditii, perioada).
     * @param \Closure(string):never $bad
     */
    private function discountData(Request $req, \Closure $bad): array
    {
        $type = $req->str('type', 10);
        if (!isset(self::TYPES[$type])) {
            $bad('Alege tipul reducerii din listă.');
        }
        if ($type === 'percent') {
            $value = $this->intIn($req->str('value', 20), 1, 100);
            if ($value === false || $value === null) {
                $bad('Pentru o reducere procentuală, scrie un număr întreg între 1 și 100 (fără semnul %).');
            }
        } else {
            $value = $this->cents($req->str('value', 20));
            if ($value === false || $value === null || $value <= 0 || $value > 10000000) {
                $bad('Pentru o reducere în sumă fixă, scrie suma în lei, de exemplu 25 sau 12,50.');
            }
        }
        $applies = $req->str('applies_to', 10);
        if (!isset(self::APPLIES[$applies])) {
            $bad('Alege din listă la ce fel de comenzi se aplică reducerea.');
        }
        $min = $this->cents($req->str('min_order', 20));
        if ($min === false || ($min ?? 0) > 10000000) {
            $bad('Scrie comanda minimă în lei, de exemplu 150. Lasă gol pentru „fără minim”.');
        }
        $max = $this->cents($req->str('max_discount', 20));
        if ($max === false || ($max ?? 0) > 10000000) {
            $bad('Scrie reducerea maximă în lei, de exemplu 50. Lasă gol pentru „fără plafon”.');
        }
        $starts = $this->dtInput($req->str('starts_at', 30));
        $ends = $this->dtInput($req->str('ends_at', 30));
        if ($starts === false || $ends === false) {
            $bad('Una dintre date nu a putut fi citită. Alege datele din calendar.');
        }
        if ($starts && $ends && $ends < $starts) {
            $bad('Data de sfârșit nu poate fi înainte de data de început.');
        }
        $campaignId = $req->int('campaign_id');
        if ($campaignId > 0 && !App::db()->val('SELECT 1 FROM campaigns WHERE id = ?', [$campaignId])) {
            $bad('Campania aleasă nu mai există. Alege alta din listă.');
        }
        return [
            'type' => $type,
            'value' => (int)$value,
            'applies_to' => $applies,
            'min_order_cents' => $min ?? 0,
            // Plafonul are sens doar la procente; o suma fixa este deja propriul plafon.
            'max_discount_cents' => $type === 'percent' && $max ? $max : null,
            'starts_at' => $starts,
            'ends_at' => $ends,
            'stackable' => (int)$req->bool('stackable'),
            'campaign_id' => $campaignId > 0 ? $campaignId : null,
        ];
    }

    public function savePromotion(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM promotions WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('promotii', 'Promoția nu există.');
            }
        }
        $back = ($id ? 'promotii?promotie=' . $id : 'promotii') . '#promotie';
        $bad = fn(string $msg) => $this->fail($back, $msg, $_POST);

        $name = $req->str('name', 150);
        if ($name === '') {
            $bad('Scrie denumirea promoției. Clientul o vede în coș, lângă suma redusă.');
        }
        if ($existing && $existing['code'] === self::PROTECTED_CODE) {
            $code = self::PROTECTED_CODE;
        } else {
            $code = mb_strtolower($req->str('code', 40));
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $code) || strlen($code) < 2) {
                $bad('Codul intern are 2–40 de caractere: litere mici, cifre și cratime (de exemplu „reducere-iarna”).');
            }
            if ($db->val('SELECT 1 FROM promotions WHERE code = ? AND id <> ?', [$code, $id])) {
                $bad('Există deja o promoție cu codul „' . $code . '”. Alege alt cod.');
            }
        }
        $sort = $this->intIn($req->str('sort', 9), -100000, 100000);
        if ($sort === false) {
            $bad('Ordinea trebuie să fie un număr întreg.');
        }
        $data = ['code' => $code, 'name' => $name] + $this->discountData($req, $bad) + [
            'is_active' => (int)$req->bool('is_active'),
            'sort' => $sort ?? 0,
        ];
        if ($id > 0) {
            $db->update('promotions', $data, 'id = ?', [$id]);
        } else {
            $id = $db->insert('promotions', $data + ['created_at' => now()]);
        }
        $this->audit($existing ? 'promotion.updated' : 'promotion.created', 'promotion', $id, ['code' => $code, 'type' => $data['type'], 'value' => $data['value'], 'active' => $data['is_active']]);
        $this->to('promotii', 'Promoția „' . $name . '” a fost salvată.');
    }

    public function deletePromotion(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $p = $db->one('SELECT id, code, name FROM promotions WHERE id = ?', [$id]);
        if (!$p) {
            $this->fail('promotii', 'Promoția nu există.');
        }
        if ($p['code'] === self::PROTECTED_CODE) {
            $this->fail('promotii', 'Promoția „' . $p['name'] . '” face parte din configurarea de bază și nu poate fi ștearsă. Dacă nu o mai vrei, editeaz-o și debifează „Activă”.');
        }
        $db->delete('promotions', 'id = ?', [$id]);
        $this->audit('promotion.deleted', 'promotion', $id, ['code' => $p['code'], 'name' => $p['name']]);
        $this->to('promotii', 'Promoția „' . $p['name'] . '” a fost ștearsă.');
    }

    public function saveCoupon(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $existing = null;
        if ($id > 0) {
            $existing = $db->one('SELECT * FROM coupons WHERE id = ?', [$id]);
            if (!$existing) {
                $this->fail('promotii', 'Cuponul nu există.');
            }
        }
        $back = ($id ? 'promotii?cupon=' . $id : 'promotii') . '#cupon';
        $bad = fn(string $msg) => $this->fail($back, $msg, $_POST);

        $code = mb_strtoupper($req->str('code', 40));
        if (!preg_match('/^[A-Z0-9-]{3,40}$/', $code)) {
            $bad('Codul cuponului are 3–40 de caractere: litere fără diacritice (A–Z), cifre și cratime, de exemplu „CRACIUN10”.');
        }
        if ($db->val('SELECT 1 FROM coupons WHERE code = ? AND id <> ?', [$code, $id])) {
            $bad('Există deja un cupon cu codul „' . $code . '”. Alege alt cod.');
        }
        $limit = $this->intIn($req->str('usage_limit', 9), 1, 1000000);
        $perCustomer = $this->intIn($req->str('usage_per_customer', 9), 1, 1000);
        if ($limit === false || $perCustomer === false) {
            $bad('Limitele de utilizare trebuie să fie numere întregi mai mari decât 0. Lasă gol pentru „fără limită”.');
        }
        $productIds = $this->idList($req->post('excluded_products'), $db->col('SELECT id FROM products'));
        $categoryIds = $this->idList($req->post('excluded_categories'), $db->col('SELECT id FROM categories'));

        $data = ['code' => $code, 'description' => $req->str('description', 255) ?: null] + $this->discountData($req, $bad) + [
            'usage_limit' => $limit,
            'usage_per_customer' => $perCustomer,
            'excluded_product_ids' => $productIds ? json_encode($productIds) : null,
            'excluded_category_ids' => $categoryIds ? json_encode($categoryIds) : null,
            'is_active' => (int)$req->bool('is_active'),
        ];
        if ($id > 0) {
            // used_count este actualizat doar de comenzi.
            $db->update('coupons', $data, 'id = ?', [$id]);
        } else {
            $id = $db->insert('coupons', $data + ['created_at' => now()]);
        }
        $this->audit($existing ? 'coupon.updated' : 'coupon.created', 'coupon', $id, ['code' => $code, 'type' => $data['type'], 'value' => $data['value'], 'active' => $data['is_active']]);
        $this->to('promotii#cupoane', 'Cuponul „' . $code . '” a fost salvat.');
    }

    public function deleteCoupon(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $c = $db->one('SELECT id, code, used_count FROM coupons WHERE id = ?', [$id]);
        if (!$c) {
            $this->fail('promotii#cupoane', 'Cuponul nu există.');
        }
        $used = (int)$c['used_count'] > 0
            || (int)$db->val('SELECT COUNT(*) FROM coupon_redemptions WHERE coupon_id = ?', [$id]) > 0
            || (int)$db->val('SELECT COUNT(*) FROM orders WHERE coupon_id = ?', [$id]) > 0;
        if ($used) {
            $this->fail('promotii#cupoane', 'Cuponul „' . $c['code'] . '” a fost deja folosit în comenzi și nu poate fi șters. Dacă nu mai trebuie acceptat, editează-l și debifează „Activ”.');
        }
        $db->delete('coupons', 'id = ?', [$id]);
        $this->audit('coupon.deleted', 'coupon', $id, ['code' => $c['code']]);
        $this->to('promotii#cupoane', 'Cuponul „' . $c['code'] . '” a fost șters.');
    }
}
