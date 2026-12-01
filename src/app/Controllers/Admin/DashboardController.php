<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Services\LaunchChecklist;
use Fumuri\Services\Orders;
use Fumuri\Services\Slots;

final class DashboardController extends AdminController
{
    public function index(Request $req): string
    {
        if (!Auth::can('dashboard')) {
            // Personalul restaurantului ajunge direct la comenzile zilei.
            Response::redirect(admin_url(Auth::can('staff') ? 'azi' : 'profil'));
        }
        Orders::expireHolds(10);
        $db = App::db();
        $today = date('Y-m-d');
        $active = "('new','confirmed','preparing','ready','completed')";

        $counts = [];
        foreach ($db->all('SELECT status, COUNT(*) AS n FROM orders GROUP BY status') as $r) {
            $counts[$r['status']] = (int)$r['n'];
        }
        $stats = [
            'new' => $counts['new'] ?? 0,
            'preparing' => ($counts['preparing'] ?? 0) + ($counts['confirmed'] ?? 0),
            'pending' => $counts['pending_payment'] ?? 0,
            'pickup_today' => (int)$db->val("SELECT COUNT(*) FROM orders WHERE pickup_day = ? AND status IN ('new','confirmed','preparing','ready')", [$today]),
            'paid' => (int)$db->val("SELECT COUNT(*) FROM orders WHERE payment_status IN ('paid','deposit_paid') AND status IN $active"),
            'sales_today' => (int)$db->val("SELECT COALESCE(SUM(total_cents),0) FROM orders WHERE DATE(created_at) = ? AND status IN $active", [$today]),
            'orders_today' => (int)$db->val("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = ? AND status IN $active", [$today]),
            'sales_30' => (int)$db->val("SELECT COALESCE(SUM(total_cents),0) FROM orders WHERE created_at >= ? AND status IN $active", [date('Y-m-d 00:00:00', strtotime('-29 days'))]),
            'orders_30' => (int)$db->val("SELECT COUNT(*) FROM orders WHERE created_at >= ? AND status IN $active", [date('Y-m-d 00:00:00', strtotime('-29 days'))]),
            'collected' => (int)$db->val("SELECT COALESCE(SUM(paid_cents),0) FROM orders WHERE status IN $active"),
            'to_collect' => (int)$db->val("SELECT COALESCE(SUM(total_cents - paid_cents),0) FROM orders WHERE status IN ('new','confirmed','preparing','ready')"),
        ];

        // Vanzari pe zile (ultimele 14 zile)
        $daily = [];
        for ($i = 13; $i >= 0; $i--) {
            $daily[date('Y-m-d', strtotime("-$i day"))] = ['n' => 0, 'total' => 0];
        }
        foreach ($db->all("SELECT DATE(created_at) AS d, COUNT(*) AS n, SUM(total_cents) AS total FROM orders WHERE created_at >= ? AND status IN $active GROUP BY DATE(created_at)", [date('Y-m-d 00:00:00', strtotime('-13 days'))]) as $r) {
            $daily[$r['d']] = ['n' => (int)$r['n'], 'total' => (int)$r['total']];
        }

        $products = $db->all(
            "SELECT i.name, SUM(i.qty) AS qty, SUM(i.line_total_cents) AS total
             FROM order_items i JOIN orders o ON o.id = i.order_id
             WHERE o.status IN $active AND o.created_at >= ?
             GROUP BY i.product_id, i.name ORDER BY total DESC LIMIT 10",
            [date('Y-m-d 00:00:00', strtotime('-29 days'))]
        );

        // Capacitate: zilele urmatoare care au comenzi sau fac parte dintr-o campanie activa
        $days = $db->col("SELECT DISTINCT pickup_day FROM orders WHERE pickup_day >= ? AND holds_capacity = 1", [$today]);
        foreach ($db->all('SELECT pickup_from, pickup_until FROM campaigns WHERE is_active = 1 AND pickup_until >= ?', [$today]) as $c) {
            for ($d = max(strtotime($c['pickup_from']), strtotime($today)); $d <= strtotime($c['pickup_until']); $d += 86400) {
                $days[] = date('Y-m-d', $d);
            }
        }
        $days = array_slice(array_values(array_unique($days)), 0, 31);
        sort($days);
        $capacity = [];
        foreach (array_slice($days, 0, 10) as $d) {
            Slots::ensureDay($d);
            $slots = $db->all('SELECT * FROM slots WHERE day = ? ORDER BY start_time', [$d]);
            $day = $db->one('SELECT * FROM order_days WHERE day = ?', [$d]);
            $capacity[] = [
                'day' => $d,
                'blocked' => $day && (int)$day['is_blocked'] === 1,
                'slots' => $slots,
                'orders' => array_sum(array_column($slots, 'reserved_orders')),
                'cap' => array_sum(array_map(static fn($s) => (int)$s['is_blocked'] ? 0 : (int)$s['capacity_orders'], $slots)),
                'units' => $day ? (float)$day['reserved_units'] : 0.0,
                'units_cap' => $day && $day['capacity_units'] !== null ? (float)$day['capacity_units'] : null,
            ];
        }

        return $this->view('dashboard', [
            'title' => 'Panou principal',
            'stats' => $stats,
            'daily' => $daily,
            'products' => $products,
            'capacity' => $capacity,
            'recent' => $db->all('SELECT * FROM orders ORDER BY id DESC LIMIT 8'),
            'checklist' => LaunchChecklist::items(),
        ]);
    }
}
