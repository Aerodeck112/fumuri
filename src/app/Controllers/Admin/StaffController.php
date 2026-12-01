<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Services\OrderException;
use Fumuri\Services\Orders;

/**
 * Interfata simplificata pentru personalul restaurantului:
 * comenzile zilei, pe intervale, cu butoane mari pentru schimbarea statusului.
 */
final class StaffController extends AdminController
{
    public function index(Request $req): string
    {
        Orders::expireHolds(10);
        $db = App::db();
        $day = $this->date((string)$req->get('zi', '')) ?? date('Y-m-d');
        $showDone = $req->get('toate') === '1';
        $statuses = $showDone ? "('new','confirmed','preparing','ready','completed')" : "('new','confirmed','preparing','ready')";
        $orders = $db->all("SELECT * FROM orders WHERE pickup_day = ? AND status IN $statuses ORDER BY slot_start, id", [$day]);
        $groups = [];
        foreach ($orders as $o) {
            $o['items'] = Orders::items((int)$o['id']);
            $groups[time_hm($o['slot_start']) . '–' . time_hm($o['slot_end'])][] = $o;
        }
        return $this->view('staff', [
            'title' => 'Comenzile zilei',
            'day' => $day,
            'groups' => $groups,
            'count' => count($orders),
            'showDone' => $showDone,
            'done' => (int)$db->val("SELECT COUNT(*) FROM orders WHERE pickup_day = ? AND status = 'completed'", [$day]),
            'upcoming' => $db->all("SELECT pickup_day, COUNT(*) AS n FROM orders WHERE pickup_day >= ? AND status IN ('new','confirmed','preparing','ready') GROUP BY pickup_day ORDER BY pickup_day LIMIT 7", [date('Y-m-d')]),
        ]);
    }

    public function status(Request $req): never
    {
        $id = (int)$req->params['id'];
        $to = $req->str('status', 20);
        $day = $this->date($req->str('zi', 10)) ?? date('Y-m-d');
        // Personalul poate doar avansa comanda; anularea se face din modulul Comenzi.
        if (!in_array($to, ['confirmed', 'preparing', 'ready', 'completed'], true)) {
            $this->fail('azi?zi=' . $day, 'Acțiune nepermisă.');
        }
        try {
            $o = Orders::changeStatus($id, $to, null, Auth::id(), true);
        } catch (OrderException $e) {
            $this->fail('azi?zi=' . $day, $e->getMessage());
        }
        $this->audit('order.status', 'order', $id, ['to' => $to, 'via' => 'staff']);
        $this->to('azi?zi=' . $day . '#c' . $id, $o['number'] . ': ' . Orders::STATUSES[$to] . '.');
    }
}
