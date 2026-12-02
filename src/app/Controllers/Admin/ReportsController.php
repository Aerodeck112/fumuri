<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Services\Reports;

/** Rapoarte de vanzari: cifre-cheie, evolutie, produse, impartiri, clienti, FUMURI Club. */
final class ReportsController extends AdminController
{
    public function index(Request $req): string
    {
        $r = Reports::range($_GET);
        $daily = Reports::daily($r);
        $now = Reports::summary($r);
        $before = Reports::summary(Reports::previous($r));
        return $this->view('reports/index', [
            'title' => 'Rapoarte',
            'r' => $r,
            'query' => array_filter(['perioada' => $r['preset'], 'dupa' => $r['basis'], 'de_la' => $r['preset'] === 'interval' ? $r['from'] : '', 'pana_la' => $r['preset'] === 'interval' ? $r['to'] : '']),
            's' => $now,
            'delta' => [
                'revenue' => Reports::delta($now['revenue'], $before['revenue']),
                'orders' => Reports::delta($now['orders'], $before['orders']),
                'average' => Reports::delta($now['average'], $before['average']),
                'customers' => Reports::delta($now['customers'], $before['customers']),
            ],
            'daily' => $daily,
            'series' => Reports::series($daily),
            'products' => Reports::products($r, 25),
            'categories' => Reports::categories($r),
            'breakdowns' => Reports::breakdowns($r),
            'discounts' => Reports::discounts($r),
            'customers' => Reports::customers($r),
            'club' => Reports::club($r),
        ]);
    }

    /** Export CSV: vanzarile pe zile sau produsele vandute, pentru intervalul ales. */
    public function export(Request $req): never
    {
        $r = Reports::range($_GET);
        $kind = $req->get('tip', 'zile') === 'produse' ? 'produse' : 'zile';
        $num = static fn(int|float $c): string => number_format($c / 100, 2, ',', '');
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        if ($kind === 'zile') {
            fputcsv($out, ['Data', 'Comenzi', 'Vanzari (lei)'], ';');
            foreach (Reports::daily($r) as $d) {
                fputcsv($out, [date('d.m.Y', strtotime($d['day'])), $d['orders'], $num($d['revenue'])], ';');
            }
        } else {
            fputcsv($out, ['Produs', 'Categorie', 'Cantitate', 'Comenzi', 'Vanzari (lei)'], ';');
            foreach (Reports::products($r, 2000) as $p) {
                fputcsv($out, array_map([OrdersController::class, 'csvSafe'], [$p['name'], $p['category'], str_replace('.', ',', (string)(float)$p['qty']), (int)$p['orders'], $num((int)$p['revenue'])]), ';');
            }
        }
        rewind($out);
        $this->audit('reports.export', 'report', null, ['kind' => $kind, 'from' => $r['from'], 'to' => $r['to']]);
        Response::download((string)stream_get_contents($out), 'raport-' . $kind . '-' . $r['from'] . '_' . $r['to'] . '.csv', 'text/csv; charset=utf-8');
    }
}
