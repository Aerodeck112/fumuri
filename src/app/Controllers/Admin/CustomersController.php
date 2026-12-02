<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Services\Customers;

/** Evidenta clientilor: lista, export CSV si stergerea datelor personale (GDPR). */
final class CustomersController extends AdminController
{
    private const PER_PAGE = 50;
    /** Segmente calculate din comenzi (nu se salveaza nimic in plus despre client). */
    public const SEGMENTS = [
        'noi' => 'Noi (prima comandă în ultimele 30 de zile)',
        'fideli' => 'Fideli (3 comenzi sau mai multe)',
        'inactivi' => 'Inactivi (fără comandă de 90 de zile)',
        'club' => 'Membri FUMURI Club',
    ];

    /** Filtrul SQL comun listei si exportului. @return array{0:string,1:array,2:array} */
    private function filter(Request $req): array
    {
        $q = $req->get('q', '');
        $m = $req->get('marketing', '');
        $f = [
            'q' => is_scalar($q) ? mb_substr(trim((string)$q), 0, 100) : '',
            'marketing' => $m === '1' ? '1' : '',
            'segment' => is_string($req->get('segment', '')) && isset(self::SEGMENTS[$req->get('segment', '')]) ? (string)$req->get('segment') : '',
        ];
        $w = ['1=1'];
        $p = [];
        if ($f['q'] !== '') {
            $w[] = '(c.name LIKE ? OR c.email LIKE ? OR c.phone LIKE ?)';
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $f['q']) . '%';
            array_push($p, $like, $like, $like);
        }
        if ($f['marketing'] === '1') {
            $w[] = 'c.marketing_opt_in = 1';
        }
        if ($f['segment'] === 'noi') {
            $w[] = 'c.orders_count = 1 AND c.last_order_at >= ?';
            $p[] = date('Y-m-d H:i:s', time() - 30 * 86400);
        } elseif ($f['segment'] === 'fideli') {
            $w[] = 'c.orders_count >= 3';
        } elseif ($f['segment'] === 'inactivi') {
            $w[] = 'c.orders_count >= 1 AND c.last_order_at < ?';
            $p[] = date('Y-m-d H:i:s', time() - 90 * 86400);
        } elseif ($f['segment'] === 'club') {
            $w[] = 'EXISTS (SELECT 1 FROM loyalty_accounts la WHERE la.customer_id = c.id)';
        }
        return [implode(' AND ', $w), $p, $f];
    }

    public function index(Request $req): string
    {
        [$where, $params, $f] = $this->filter($req);
        $db = App::db();
        $pg = $req->get('pagina', 1);
        $total = (int)$db->val("SELECT COUNT(*) FROM customers c WHERE $where", $params);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, is_scalar($pg) ? (int)$pg : 1));
        return $this->view('customers', [
            'title' => 'Clienți',
            'rows' => $db->all(
                "SELECT c.* FROM customers c WHERE $where ORDER BY c.last_order_at DESC, c.id DESC LIMIT " . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE),
                $params
            ),
            'f' => $f,
            'query' => array_filter($f, static fn($v) => $v !== ''),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'optIn' => (int)$db->val('SELECT COUNT(*) FROM customers WHERE marketing_opt_in = 1'),
            'all' => (int)$db->val('SELECT COUNT(*) FROM customers'),
        ]);
    }

    /** Fisa clientului: date de contact, cifre, comenzi, rezervari, cereri de catering, club, note interne. */
    public function show(Request $req): string
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $c = $db->one('SELECT * FROM customers WHERE id = ?', [$id]);
        if (!$c) {
            $this->fail('clienti', 'Clientul nu există (este posibil să fi fost șters).');
        }
        $active = "('new','confirmed','preparing','ready','completed')";
        $stats = $db->one(
            "SELECT COUNT(*) AS n, COALESCE(SUM(total_cents),0) AS total, MIN(created_at) AS first_at, MAX(created_at) AS last_at,
                    COALESCE(SUM(status = 'completed'),0) AS completed
             FROM orders WHERE customer_email = ? AND status IN $active",
            [$c['email']]
        );
        return $this->view('customers/show', [
            'title' => $c['name'],
            'c' => $c,
            'stats' => $stats,
            'cancelled' => (int)$db->val("SELECT COUNT(*) FROM orders WHERE customer_email = ? AND status = 'cancelled'", [$c['email']]),
            'orders' => $db->all('SELECT id, number, status, payment_status, total_cents, pickup_day, slot_start, slot_end, created_at FROM orders WHERE customer_email = ? ORDER BY id DESC LIMIT 60', [$c['email']]),
            'favorites' => $db->all(
                "SELECT i.name, SUM(i.qty) AS qty FROM order_items i JOIN orders o ON o.id = i.order_id WHERE o.customer_email = ? AND o.status IN $active GROUP BY i.name ORDER BY qty DESC LIMIT 6",
                [$c['email']]
            ),
            'reservations' => $db->all('SELECT id, kind, day, time, guests, status FROM reservations WHERE customer_email = ? ORDER BY day DESC, id DESC LIMIT 20', [$c['email']]),
            'catering' => $db->all('SELECT id, day, guests, status, estimate_cents, offer_cents FROM catering_requests WHERE customer_email = ? ORDER BY id DESC LIMIT 20', [$c['email']]),
            'club' => $db->one('SELECT * FROM loyalty_accounts WHERE customer_id = ?', [$id]),
            'emails' => $db->all('SELECT subject, template, status, created_at FROM email_log WHERE recipient = ? ORDER BY id DESC LIMIT 12', [$c['email']]),
        ]);
    }

    /** Nota interna despre client (vizibila doar in Control Center). */
    public function note(Request $req): never
    {
        $id = (int)$req->params['id'];
        if (!App::db()->val('SELECT 1 FROM customers WHERE id = ?', [$id])) {
            $this->fail('clienti', 'Clientul nu există.');
        }
        $note = trim((string)$req->str('notes', 2000));
        App::db()->update('customers', ['notes' => $note !== '' ? $note : null], 'id = ?', [$id]);
        $this->audit('customer.note_saved', 'customer', $id);
        $this->to('clienti/' . $id, 'Nota a fost salvată.');
    }

    /** Retragerea acordului de marketing, la cererea clientului. Acordul nu poate fi dat de administrator in locul clientului. */
    public function marketing(Request $req): never
    {
        $id = (int)$req->params['id'];
        App::db()->update('customers', ['marketing_opt_in' => 0, 'marketing_opt_in_at' => null], 'id = ?', [$id]);
        $this->audit('customer.marketing_withdrawn', 'customer', $id);
        $this->to('clienti/' . $id, 'Acordul de marketing a fost retras. Clientul nu va mai primi comunicări comerciale.');
    }

    /** Export CSV al clientilor filtrati (se deschide direct in Excel). */
    public function export(Request $req): never
    {
        [$where, $params] = $this->filter($req);
        $rows = App::db()->all("SELECT c.* FROM customers c WHERE $where ORDER BY c.name, c.id LIMIT 20000", $params);
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Nume', 'Email', 'Telefon', 'Comenzi', 'Total cheltuit (lei)', 'Ultima comanda', 'Acord marketing', 'Data acordului', 'Client din'], ';');
        foreach ($rows as $c) {
            fputcsv($out, array_map([OrdersController::class, 'csvSafe'], [
                $c['name'],
                $c['email'],
                (string)$c['phone'],
                (int)$c['orders_count'],
                number_format((int)$c['total_spent_cents'] / 100, 2, ',', ''),
                $c['last_order_at'] ? dmy($c['last_order_at']) : '',
                (int)$c['marketing_opt_in'] === 1 ? 'da' : 'nu',
                $c['marketing_opt_in_at'] ? dmy($c['marketing_opt_in_at']) : '',
                dmy($c['created_at'], false),
            ]), ';');
        }
        rewind($out);
        $this->audit('customers.export', 'customer', null, ['rows' => count($rows)]);
        Response::download((string)stream_get_contents($out), 'clienti-fumuri-' . date('Y-m-d-Hi') . '.csv', 'text/csv; charset=utf-8');
    }

    /** Cerere GDPR de stergere: datele personale dispar, comenzile raman anonimizate. */
    public function anonymize(Request $req): never
    {
        $id = (int)$req->params['id'];
        if (!App::db()->val('SELECT id FROM customers WHERE id = ?', [$id])) {
            $this->fail('clienti', 'Clientul nu mai există (este posibil să fi fost deja șters).');
        }
        Customers::anonymize($id);
        // Fara date personale in jurnal: doar identificatorul intern.
        $this->audit('customer.anonymized', 'customer', $id);
        $this->to('clienti', 'Datele personale ale clientului au fost șterse. Comenzile lui au rămas în evidență, anonimizate.');
    }
}
