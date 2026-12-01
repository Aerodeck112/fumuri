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

    /** Filtrul SQL comun listei si exportului. @return array{0:string,1:array,2:array} */
    private function filter(Request $req): array
    {
        $q = $req->get('q', '');
        $m = $req->get('marketing', '');
        $f = [
            'q' => is_scalar($q) ? mb_substr(trim((string)$q), 0, 100) : '',
            'marketing' => $m === '1' ? '1' : '',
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
