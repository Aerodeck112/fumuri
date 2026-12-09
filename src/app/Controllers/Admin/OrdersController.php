<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Services\Notifications;
use Fumuri\Services\OrderException;
use Fumuri\Services\Orders;

final class OrdersController extends AdminController
{
    private const PER_PAGE = 40;

    /** Construieste filtrul SQL comun listei si exportului. @return array{0:string,1:array,2:array} */
    private function filter(Request $req): array
    {
        $f = [
            'q' => trim((string)$req->get('q', '')),
            'status' => (string)$req->get('status', ''),
            'plata' => (string)$req->get('plata', ''),
            'zi' => $this->date((string)$req->get('zi', '')) ?? '',
            'de_la' => $this->date((string)$req->get('de_la', '')) ?? '',
            'pana_la' => $this->date((string)$req->get('pana_la', '')) ?? '',
            'predare' => (string)$req->get('predare', ''),
            'campanie' => (int)$req->get('campanie', 0),
        ];
        $w = ['1=1'];
        $p = [];
        if ($f['q'] !== '') {
            $w[] = '(o.number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.customer_email LIKE ?)';
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $f['q']) . '%';
            array_push($p, $like, $like, $like, $like);
        }
        if ($f['status'] === 'active') {
            $w[] = "o.status IN ('new','confirmed','preparing','ready')";
        } elseif ($f['status'] === 'preparing') {
            $w[] = "o.status IN ('confirmed','preparing')";
        } elseif (isset(Orders::STATUSES[$f['status']])) {
            $w[] = 'o.status = ?';
            $p[] = $f['status'];
        }
        if ($f['plata'] === 'paid') {
            $w[] = "o.payment_status IN ('paid','deposit_paid')";
        } elseif (isset(Orders::PAYMENT_STATUSES[$f['plata']])) {
            $w[] = 'o.payment_status = ?';
            $p[] = $f['plata'];
        }
        if ($f['zi'] !== '') {
            $w[] = 'o.pickup_day = ?';
            $p[] = $f['zi'];
        }
        if ($f['de_la'] !== '') {
            $w[] = 'o.pickup_day >= ?';
            $p[] = $f['de_la'];
        }
        if ($f['pana_la'] !== '') {
            $w[] = 'o.pickup_day <= ?';
            $p[] = $f['pana_la'];
        }
        if (in_array($f['predare'], ['pickup', 'delivery'], true)) {
            $w[] = 'o.fulfillment = ?';
            $p[] = $f['predare'];
        }
        if ($f['campanie'] > 0) {
            $w[] = 'o.campaign_id = ?';
            $p[] = $f['campanie'];
        }
        return [implode(' AND ', $w), $p, $f];
    }

    public function index(Request $req): string
    {
        Orders::expireHolds(10);
        [$where, $params, $f] = $this->filter($req);
        $db = App::db();
        $page = max(1, min(100000, (int)$req->get('pagina', 1)));
        $total = (int)$db->val("SELECT COUNT(*) FROM orders o WHERE $where", $params);
        $rows = $db->all(
            "SELECT o.*, (SELECT GROUP_CONCAT(CONCAT(TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM i.qty)), IF(i.unit_type = 'kg', ' kg', ''), ' × ', i.name) ORDER BY i.id SEPARATOR ', ') FROM order_items i WHERE i.order_id = o.id) AS items_text
             FROM orders o WHERE $where ORDER BY o.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
            $params
        );
        return $this->view('orders/index', [
            'title' => 'Comenzi',
            'rows' => $rows,
            'f' => $f,
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int)ceil($total / self::PER_PAGE)),
            'sum' => (int)$db->val("SELECT COALESCE(SUM(o.total_cents),0) FROM orders o WHERE $where AND o.status NOT IN ('cancelled','expired','pending_payment')", $params),
            'campaigns' => $db->all('SELECT id, name FROM campaigns ORDER BY sort'),
            'query' => array_filter($f, static fn($v) => $v !== '' && $v !== 0),
        ]);
    }

    public function show(Request $req): string
    {
        $o = Orders::find((int)$req->params['id']);
        if (!$o) {
            $this->fail('comenzi', 'Comanda nu există.');
        }
        return $this->view('orders/show', [
            'title' => 'Comanda ' . $o['number'],
            'o' => $o,
            'items' => Orders::items((int)$o['id']),
            'history' => Orders::history((int)$o['id']),
            'payments' => Orders::payments((int)$o['id']),
            'emails' => App::db()->all('SELECT * FROM email_log WHERE order_id = ? ORDER BY id DESC LIMIT 20', [(int)$o['id']]),
            'next' => Orders::TRANSITIONS[$o['status']] ?? [],
            'customerOrders' => (int)App::db()->val("SELECT COUNT(*) FROM orders WHERE customer_email = ? AND status IN ('new','confirmed','preparing','ready','completed')", [$o['customer_email']]),
        ]);
    }

    public function status(Request $req): never
    {
        $id = (int)$req->params['id'];
        $to = $req->str('status', 20);
        $note = $req->str('note', 500);
        try {
            $o = Orders::changeStatus($id, $to, $note !== '' ? $note : null, Auth::id(), $req->bool('notify') || $to === 'ready');
        } catch (OrderException $e) {
            $this->fail('comenzi/' . $id, $e->getMessage());
        }
        $this->audit('order.status', 'order', $id, ['to' => $to]);
        $back = $req->str('back', 100);
        $this->to(preg_match('#^[a-z/0-9?=&-]+$#', $back) ? $back : 'comenzi/' . $id, 'Comanda ' . $o['number'] . ' este acum: ' . Orders::STATUSES[$to] . '.');
    }

    /** Inregistrarea manuala a unei incasari (numerar / POS la ridicare). */
    public function payment(Request $req): never
    {
        $id = (int)$req->params['id'];
        $o = Orders::find($id);
        if (!$o) {
            $this->fail('comenzi', 'Comanda nu există.');
        }
        $amount = to_cents($req->str('amount', 20));
        $rest = (int)$o['total_cents'] - (int)$o['paid_cents'];
        if ($amount <= 0 || $amount > $rest) {
            $this->fail('comenzi/' . $id, 'Suma trebuie să fie între 0,01 și ' . money($rest) . '.');
        }
        if (in_array($o['status'], ['cancelled', 'expired'], true)) {
            $this->fail('comenzi/' . $id, 'Nu se pot înregistra plăți pe o comandă anulată sau expirată.');
        }
        $method = in_array($req->str('method', 10), ['cash', 'pos', 'transfer'], true) ? $req->str('method', 10) : 'cash';
        $labels = ['cash' => 'numerar', 'pos' => 'card la POS', 'transfer' => 'transfer bancar'];
        Orders::markPaid($id, $amount, 'manual', 'manual-' . $id . '-' . bin2hex(random_bytes(6)), false, 'Încasare ' . $labels[$method] . ($req->str('note', 200) !== '' ? ': ' . $req->str('note', 200) : ''), Auth::id());
        $this->audit('order.payment_recorded', 'order', $id, ['amount' => $amount, 'method' => $method]);
        $this->to('comenzi/' . $id, 'Am înregistrat încasarea de ' . money($amount) . '.');
    }

    public function refund(Request $req): never
    {
        $id = (int)$req->params['id'];
        $o = Orders::find($id);
        $amount = to_cents($req->str('amount', 20));
        if (!$o || $amount <= 0 || $amount > (int)$o['paid_cents']) {
            $this->fail('comenzi/' . $id, 'Suma rambursată trebuie să fie cel mult ' . money((int)($o['paid_cents'] ?? 0)) . '.');
        }
        Orders::recordRefund($id, $amount, 'manual', 'refund-' . $id . '-' . bin2hex(random_bytes(6)), $req->str('note', 200) ?: null, Auth::id());
        $this->audit('order.refund_recorded', 'order', $id, ['amount' => $amount]);
        $this->to('comenzi/' . $id, 'Am înregistrat rambursarea de ' . money($amount) . '. Pentru plățile cu cardul, efectuează rambursarea și în contul Stripe.', 'warning');
    }

    public function note(Request $req): never
    {
        $id = (int)$req->params['id'];
        App::db()->update('orders', ['internal_notes' => $req->str('internal_notes', 3000) ?: null, 'updated_at' => now()], 'id = ?', [$id]);
        $this->to('comenzi/' . $id, 'Nota internă a fost salvată.');
    }

    public function resend(Request $req): never
    {
        $id = (int)$req->params['id'];
        $o = Orders::find($id);
        if (!$o) {
            $this->fail('comenzi', 'Comanda nu există.');
        }
        $ok = Notifications::resendConfirmation($o);
        $this->to('comenzi/' . $id, $ok ? 'Confirmarea a fost retrimisă la ' . $o['customer_email'] . '.' : 'Emailul nu a putut fi trimis. Verifică setările de email.', $ok ? 'success' : 'error');
    }

    /** Export CSV al comenzilor filtrate (se deschide direct in Excel). */
    public function export(Request $req): never
    {
        [$where, $params] = $this->filter($req);
        $rows = App::db()->all("SELECT o.* FROM orders o WHERE $where ORDER BY o.pickup_day, o.slot_start, o.id LIMIT 5000", $params);
        $items = [];
        if ($rows) {
            $ids = array_map(static fn($r) => (int)$r['id'], $rows);
            foreach (App::db()->all('SELECT order_id, name, qty, unit_type, options FROM order_items WHERE order_id IN (' . implode(',', $ids) . ') ORDER BY id') as $it) {
                $opts = array_column((json_decode((string)$it['options'], true) ?: [])['items'] ?? [], 'name');
                $items[(int)$it['order_id']][] = qty_label($it['qty'], $it['unit_type'] ?? null) . ' x ' . $it['name'] . ($opts ? ' (+ ' . implode(', ', $opts) . ')' : '');
            }
        }
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Numar', 'Plasata la', 'Status', 'Plata', 'Metoda de plata', 'Predare', 'Zi', 'Interval', 'Client', 'Telefon', 'Email', 'Adresa livrare', 'Produse', 'Subtotal', 'Reducere', 'Livrare', 'Total', 'Achitat', 'Rest de plata', 'Cupon', 'Observatii client'], ';');
        foreach ($rows as $o) {
            $num = static fn(int $c) => number_format($c / 100, 2, ',', '');
            fputcsv($out, array_map([self::class, 'csvSafe'], [
                $o['number'], dmy($o['created_at']), Orders::STATUSES[$o['status']] ?? $o['status'], Orders::PAYMENT_STATUSES[$o['payment_status']] ?? $o['payment_status'],
                Orders::METHODS[$o['payment_method']] ?? $o['payment_method'], $o['fulfillment'] === 'delivery' ? 'Livrare' : 'Ridicare', date('d.m.Y', strtotime($o['pickup_day'])),
                time_hm($o['slot_start']) . '-' . time_hm($o['slot_end']), $o['customer_name'], $o['customer_phone'], $o['customer_email'],
                trim((string)$o['delivery_address'] . ' ' . (string)$o['delivery_city']), implode(' | ', $items[(int)$o['id']] ?? []),
                $num((int)$o['subtotal_cents']), $num((int)$o['discount_cents']), $num((int)$o['delivery_fee_cents']), $num((int)$o['total_cents']),
                $num((int)$o['paid_cents']), $num((int)$o['total_cents'] - (int)$o['paid_cents']), (string)$o['coupon_code'], (string)$o['notes'],
            ]), ';');
        }
        rewind($out);
        $this->audit('orders.export', 'order', null, ['rows' => count($rows)]);
        Response::download((string)stream_get_contents($out), 'comenzi-fumuri-' . date('Y-m-d-Hi') . '.csv', 'text/csv; charset=utf-8');
    }

    /** Previne "CSV injection": celulele care incep cu = + - @ sunt prefixate. */
    public static function csvSafe(mixed $v): string
    {
        $s = (string)$v;
        return $s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true) && !preg_match('/^[+-]?\d[\d\s.,]*$/', $s) ? "'" . $s : $s;
    }

    /** Lista de productie pentru bucatarie: cantitati totale pe produs, pentru o zi. */
    public function production(Request $req): string
    {
        $db = App::db();
        $day = $this->date((string)$req->get('zi', '')) ?? ($db->val("SELECT MIN(pickup_day) FROM orders WHERE pickup_day >= ? AND status IN ('new','confirmed','preparing','ready')", [date('Y-m-d')]) ?: date('Y-m-d'));
        $statuses = "('new','confirmed','preparing','ready')";
        $totals = $db->all(
            "SELECT i.name, i.unit_label, i.weight_grams, i.options, SUM(i.qty) AS qty, COUNT(DISTINCT o.id) AS orders
             FROM order_items i JOIN orders o ON o.id = i.order_id
             WHERE o.pickup_day = ? AND o.status IN $statuses
             GROUP BY i.product_id, i.name, i.unit_label, i.weight_grams, i.options ORDER BY qty DESC, i.name",
            [$day]
        );
        foreach ($totals as &$t) {
            $o = json_decode((string)$t['options'], true) ?: [];
            $t['category'] = (string)($o['category'] ?? '');
            $t['option_names'] = array_column($o['items'] ?? [], 'name');
        }
        unset($t);
        $bySlot = $db->all(
            "SELECT o.slot_start, o.slot_end, i.name, MAX(i.unit_type) AS unit_type, SUM(i.qty) AS qty
             FROM order_items i JOIN orders o ON o.id = i.order_id
             WHERE o.pickup_day = ? AND o.status IN $statuses
             GROUP BY o.slot_start, o.slot_end, i.product_id, i.name ORDER BY o.slot_start, qty DESC",
            [$day]
        );
        $slots = [];
        foreach ($bySlot as $r) {
            $slots[time_hm($r['slot_start']) . '–' . time_hm($r['slot_end'])][] = $r;
        }
        return $this->view('orders/production', [
            'title' => 'Listă de producție',
            'day' => $day,
            'totals' => $totals,
            'slots' => $slots,
            'orders' => (int)$db->val("SELECT COUNT(*) FROM orders WHERE pickup_day = ? AND status IN $statuses", [$day]),
            'days' => $db->all("SELECT pickup_day, COUNT(*) AS n FROM orders WHERE pickup_day >= ? AND status IN $statuses GROUP BY pickup_day ORDER BY pickup_day LIMIT 14", [date('Y-m-d')]),
        ]);
    }

    /** Centralizator zilnic: toate comenzile unei zile, in ordinea intervalelor, gata de tiparit. */
    public function daily(Request $req): string
    {
        $db = App::db();
        $day = $this->date((string)$req->get('zi', '')) ?? date('Y-m-d');
        $orders = $db->all("SELECT * FROM orders WHERE pickup_day = ? AND status IN ('new','confirmed','preparing','ready','completed') ORDER BY slot_start, id", [$day]);
        $items = [];
        foreach ($orders as $o) {
            $items[(int)$o['id']] = Orders::items((int)$o['id']);
        }
        return $this->view('orders/daily', [
            'title' => 'Centralizator zilnic',
            'day' => $day,
            'orders' => $orders,
            'items' => $items,
            'total' => array_sum(array_map(static fn($o) => (int)$o['total_cents'], $orders)),
            'paid' => array_sum(array_map(static fn($o) => (int)$o['paid_cents'], $orders)),
        ]);
    }
}
