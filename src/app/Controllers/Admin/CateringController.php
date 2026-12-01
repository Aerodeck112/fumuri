<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;
use Fumuri\Services\Catering;
use Fumuri\Services\OrderException;

final class CateringController extends AdminController
{
    public function index(Request $req): string
    {
        $db = App::db();
        $status = (string)$req->get('status', '');
        $rows = isset(Catering::STATUSES[$status])
            ? $db->all('SELECT * FROM catering_requests WHERE status = ? ORDER BY day, id LIMIT 300', [$status])
            : $db->all("SELECT * FROM catering_requests ORDER BY FIELD(status,'new','offered','accepted','declined','completed','cancelled'), day, id LIMIT 300");
        return $this->view('catering/index', [
            'title' => 'Catering',
            'rows' => $rows,
            'status' => $status,
            'counts' => array_column($db->all('SELECT status, COUNT(*) AS n FROM catering_requests GROUP BY status'), 'n', 'status'),
            's' => ['enabled' => Settings::bool('catering.enabled'), 'min_guests' => Settings::int('catering.min_guests', 10), 'lead_days' => Settings::int('catering.lead_days', 3),
                'delivery' => Settings::bool('catering.delivery'), 'intro' => (string)Settings::get('catering.intro', '')],
            'products' => $db->all("SELECT p.id, p.name, p.price_cents, p.unit_type, p.weight_grams, p.is_catering, c.name AS category_name
                FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 AND p.price_cents > 0 AND c.kind = 'food' ORDER BY c.sort, p.sort"),
        ]);
    }

    public function show(Request $req): string
    {
        $r = Catering::find((int)$req->params['id']);
        if (!$r) {
            $this->fail('catering', 'Cererea nu există.');
        }
        return $this->view('catering/show', ['title' => 'Cerere de catering – ' . $r['customer_name'], 'r' => $r, 'items' => Catering::items($r), 'next' => Catering::TRANSITIONS[$r['status']] ?? []]);
    }

    public function offer(Request $req): never
    {
        $id = (int)$req->params['id'];
        try {
            $r = Catering::offer($id, to_cents($req->str('offer', 20)), $req->str('offer_note', 3000), Auth::id());
        } catch (OrderException $e) {
            $this->fail('catering/' . $id, $e->getMessage(), $_POST);
        }
        $this->audit('catering.offer', 'catering', $id, ['offer_cents' => (int)$r['offer_cents']]);
        $this->to('catering/' . $id, 'Oferta de ' . money((int)$r['offer_cents']) . ' a fost trimisă la ' . $r['customer_email'] . '.');
    }

    public function status(Request $req): never
    {
        $id = (int)$req->params['id'];
        try {
            $r = Catering::setStatus($id, $req->str('status', 12), Auth::id());
        } catch (OrderException $e) {
            $this->fail('catering/' . $id, $e->getMessage());
        }
        $this->audit('catering.status', 'catering', $id, ['to' => $r['status']]);
        $this->to('catering/' . $id, 'Cererea este acum: ' . Catering::STATUSES[$r['status']] . '.');
    }

    public function settings(Request $req): never
    {
        $ids = array_values(array_unique(array_map('intval', (array)($_POST['products'] ?? []))));
        if (!isset($_POST['_end'])) {
            $this->fail('catering#setari', 'Formularul nu a fost primit complet. Încearcă din nou.');
        }
        $db = App::db();
        $db->tx(static function ($db) use ($ids): void {
            $db->run('UPDATE products SET is_catering = 0 WHERE is_catering = 1');
            if ($ids) {
                $db->run('UPDATE products SET is_catering = 1 WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
            }
        });
        Settings::set('catering.enabled', $req->bool('enabled'));
        Settings::set('catering.delivery', $req->bool('delivery'));
        Settings::set('catering.min_guests', min(1000, max(1, $req->int('min_guests', 10))));
        Settings::set('catering.lead_days', min(60, max(0, $req->int('lead_days', 3))));
        Settings::set('catering.intro', $req->str('intro', 1500));
        $this->audit('catering.settings', 'settings', null, ['enabled' => $req->bool('enabled'), 'products' => count($ids)]);
        $this->to('catering#setari', 'Setările de catering au fost salvate (' . count($ids) . ' produse în configurator).');
    }
}
