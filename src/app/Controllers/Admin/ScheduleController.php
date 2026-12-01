<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;
use Fumuri\Services\Slots;

/**
 * Programul restaurantului, sabloanele saptamanale de intervale si capacitatea zilelor concrete.
 */
final class ScheduleController extends AdminController
{
    /** Zilele saptamanii in ordinea afisarii (luni prima); cheia = numarul zilei (0 = duminica). */
    public const WEEKDAYS = [1 => 'Luni', 2 => 'Marți', 3 => 'Miercuri', 4 => 'Joi', 5 => 'Vineri', 6 => 'Sâmbătă', 0 => 'Duminică'];
    public const FULFILLMENT = ['both' => 'Ridicare și livrare', 'pickup' => 'Doar ridicare', 'delivery' => 'Doar livrare'];

    private const NOT_COUNTED = "('cancelled','expired')";

    // ------------------------------------------------------------------ Program

    public function index(Request $req): string
    {
        $db = App::db();
        $hours = Settings::get('business.hours', []);
        $templates = [];
        foreach ($db->all('SELECT * FROM slot_templates ORDER BY start_time, end_time, id') as $t) {
            $templates[(int)$t['weekday']][] = $t;
        }
        $editId = $this->queryInt($req, 'sablon');
        return $this->view('schedule/index', [
            'title' => 'Program restaurant',
            'hours' => is_array($hours) ? $hours : [],
            'templates' => $templates,
            'edit' => $editId > 0 ? $db->one('SELECT * FROM slot_templates WHERE id = ?', [$editId]) : null,
            'rules' => [
                'min_lead_hours' => Settings::int('orders.min_lead_hours', 3),
                'max_days_ahead' => Settings::int('orders.max_days_ahead', 21),
                'hold_minutes' => Settings::int('orders.hold_minutes', 20),
            ],
            'old' => $this->old(),
        ]);
    }

    /** Salveaza orarul restaurantului sau (section = rules) regulile de comanda. */
    public function hours(Request $req): never
    {
        if ($req->str('section', 20) === 'rules') {
            $this->saveRules($req);
        }
        $in = $req->post('hours');
        if (!is_array($in)) {
            $this->fail('program', 'Formularul programului nu a fost trimis complet. Reîncarcă pagina și încearcă din nou.');
        }
        $out = [];
        foreach (self::WEEKDAYS as $wd => $label) {
            $row = is_array($in[$wd] ?? null) ? $in[$wd] : [];
            $openRaw = is_scalar($row['open'] ?? '') ? trim((string)($row['open'] ?? '')) : '';
            $closeRaw = is_scalar($row['close'] ?? '') ? trim((string)($row['close'] ?? '')) : '';
            $open = $this->time($openRaw);
            $close = $this->time($closeRaw);
            if (in_array($row['closed'] ?? '0', ['1', 'on'], true)) {
                $out[$wd] = ['open' => $open ?? '', 'close' => $close ?? '', 'closed' => true];
                continue;
            }
            if ($openRaw === '' && $closeRaw === '') {
                continue; // zi necompletata: nu se afiseaza pe site
            }
            if ($open === null || $close === null) {
                $this->fail('program', $label . ': scrie ambele ore în formatul HH:MM (de exemplu 12:00) sau bifează „Închis”.', $_POST);
            }
            if ($open === $close) {
                $this->fail('program', $label . ': ora de deschidere și ora de închidere nu pot fi identice.', $_POST);
            }
            $out[$wd] = ['open' => $open, 'close' => $close, 'closed' => false];
        }
        ksort($out);
        Settings::set('business.hours', $out);
        $this->audit('schedule.hours_saved', 'setting', 'business.hours', ['days' => count($out)]);
        $this->to('program', $out ? 'Programul restaurantului a fost salvat.' : 'Programul a fost golit. Pe site nu se mai afișează niciun orar.', $out ? 'success' : 'warning');
    }

    private function saveRules(Request $req): never
    {
        $lead = $this->intIn($req, 'min_lead_hours', 0, 720);
        $ahead = $this->intIn($req, 'max_days_ahead', 0, 365);
        $hold = $this->intIn($req, 'hold_minutes', 10, 120);
        if ($lead === null) {
            $this->fail('program#reguli', 'Timpul minim de pregătire trebuie să fie un număr întreg de ore, între 0 și 720.', $_POST);
        }
        if ($ahead === null) {
            $this->fail('program#reguli', 'Numărul de zile în avans trebuie să fie un număr întreg între 0 și 365.', $_POST);
        }
        if ($hold === null) {
            $this->fail('program#reguli', 'Durata rezervării temporare trebuie să fie între 10 și 120 de minute.', $_POST);
        }
        Settings::set('orders.min_lead_hours', $lead);
        Settings::set('orders.max_days_ahead', $ahead);
        Settings::set('orders.hold_minutes', $hold);
        $this->audit('schedule.rules_saved', 'setting', 'orders', ['min_lead_hours' => $lead, 'max_days_ahead' => $ahead, 'hold_minutes' => $hold]);
        $this->to('program#reguli', 'Regulile de comandă au fost salvate.');
    }

    /** Adauga un interval in programul saptamanal (pentru una sau mai multe zile) sau modifica unul existent. */
    public function template(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $back = 'program' . ($id > 0 ? '?sablon=' . $id : '') . '#intervale';
        $start = $this->time($req->str('start_time', 8));
        $end = $this->time($req->str('end_time', 8));
        if ($start === null || $end === null) {
            $this->fail($back, 'Scrie ora de început și ora de sfârșit în formatul HH:MM (de exemplu 12:00).', $_POST);
        }
        if ($start >= $end) {
            $this->fail($back, 'Ora de sfârșit trebuie să fie după ora de început.', $_POST);
        }
        $cap = $this->intIn($req, 'capacity_orders', 1, 999);
        if ($cap === null) {
            $this->fail($back, 'Numărul maxim de comenzi pe interval trebuie să fie între 1 și 999.', $_POST);
        }
        $units = $this->units($req->str('capacity_units', 14));
        if ($units === false) {
            $this->fail($back, 'Unitățile de producție trebuie să fie un număr mai mare decât 0 (sau lasă câmpul gol pentru „nelimitat”).', $_POST);
        }
        $ful = $req->str('fulfillment', 10);
        if (!isset(self::FULFILLMENT[$ful])) {
            $this->fail($back, 'Alege pentru ce tip de predare este valabil intervalul.', $_POST);
        }
        $data = [
            'start_time' => $start . ':00',
            'end_time' => $end . ':00',
            'capacity_orders' => $cap,
            'capacity_units' => $units,
            'fulfillment' => $ful,
            'is_active' => $req->bool('is_active') ? 1 : 0,
        ];
        $label = $start . '–' . $end;

        if ($id > 0) {
            $row = $db->one('SELECT * FROM slot_templates WHERE id = ?', [$id]);
            if (!$row) {
                $this->fail('program#intervale', 'Intervalul nu mai există.');
            }
            $wd = $this->intIn($req, 'weekday', 0, 6);
            if ($wd === null) {
                $this->fail($back, 'Alege ziua săptămânii.', $_POST);
            }
            if ($db->val('SELECT id FROM slot_templates WHERE weekday = ? AND start_time = ? AND end_time = ? AND id <> ?', [$wd, $data['start_time'], $data['end_time'], $id])) {
                $this->fail($back, self::WEEKDAYS[$wd] . ' are deja intervalul ' . $label . '. Modifică-l pe acela sau alege alte ore.', $_POST);
            }
            $db->update('slot_templates', $data + ['weekday' => $wd], 'id = ?', [$id]);
            $this->audit('schedule.template_saved', 'slot_template', $id, ['weekday' => $wd, 'interval' => $label]);
            $this->to('program#intervale', 'Intervalul ' . $label . ' (' . self::WEEKDAYS[$wd] . ') a fost modificat. Zilele deja generate rămân neschimbate.');
        }

        $days = $req->post('weekdays', []);
        $days = array_values(array_unique(array_filter(
            array_map(static fn($v) => is_scalar($v) && preg_match('/^[0-6]$/', (string)$v) ? (int)$v : null, is_array($days) ? $days : []),
            static fn($v) => $v !== null
        )));
        if (!$days) {
            $this->fail($back, 'Bifează cel puțin o zi a săptămânii pentru acest interval.', $_POST);
        }
        $added = [];
        $skipped = [];
        foreach (array_keys(self::WEEKDAYS) as $wd) {
            if (!in_array($wd, $days, true)) {
                continue;
            }
            if ($db->val('SELECT id FROM slot_templates WHERE weekday = ? AND start_time = ? AND end_time = ?', [$wd, $data['start_time'], $data['end_time']])) {
                $skipped[] = self::WEEKDAYS[$wd];
                continue;
            }
            $newId = $db->insert('slot_templates', $data + ['weekday' => $wd]);
            $this->audit('schedule.template_added', 'slot_template', $newId, ['weekday' => $wd, 'interval' => $label]);
            $added[] = self::WEEKDAYS[$wd];
        }
        if (!$added) {
            $this->fail($back, 'Intervalul ' . $label . ' există deja pentru: ' . implode(', ', $skipped) . '. Nu am adăugat nimic.', $_POST);
        }
        $this->to(
            'program#intervale',
            'Am adăugat intervalul ' . $label . ' pentru: ' . implode(', ', $added) . '.' . ($skipped ? ' Exista deja pentru: ' . implode(', ', $skipped) . '.' : '') . ' Zilele deja generate rămân neschimbate.'
        );
    }

    public function deleteTemplate(Request $req): never
    {
        $id = (int)$req->params['id'];
        $row = App::db()->one('SELECT * FROM slot_templates WHERE id = ?', [$id]);
        if (!$row) {
            $this->fail('program#intervale', 'Intervalul nu mai există.');
        }
        App::db()->delete('slot_templates', 'id = ?', [$id]);
        $label = time_hm($row['start_time']) . '–' . time_hm($row['end_time']);
        $this->audit('schedule.template_deleted', 'slot_template', $id, ['weekday' => (int)$row['weekday'], 'interval' => $label]);
        $this->to('program#intervale', 'Intervalul ' . $label . ' (' . (self::WEEKDAYS[(int)$row['weekday']] ?? '') . ') a fost șters din program. Zilele deja generate rămân neschimbate.');
    }

    // --------------------------------------------------------------- Capacitate

    public function capacity(Request $req): string
    {
        $db = App::db();
        $today = date('Y-m-d');
        $get = $req->get('zi', '');
        $day = $this->date(is_scalar($get) ? (string)$get : '')
            ?? ((string)$db->val('SELECT MIN(pickup_day) FROM orders WHERE pickup_day >= ? AND status NOT IN ' . self::NOT_COUNTED, [$today]) ?: $today);

        $dayRow = $db->one('SELECT * FROM order_days WHERE day = ?', [$day]);
        $blocked = $dayRow !== null && (int)$dayRow['is_blocked'] === 1;
        // Intervalele se genereaza din programul saptamanal doar pentru zile viitoare neblocate.
        $generates = $day >= $today && $day <= date('Y-m-d', strtotime('+2 years')) && !$blocked;
        if ($generates) {
            Slots::ensureDay($day);
        }
        $slots = $db->all('SELECT * FROM slots WHERE day = ? ORDER BY start_time, end_time', [$day]);
        $perSlot = [];
        foreach ($db->all('SELECT slot_id, COUNT(*) AS n FROM orders WHERE pickup_day = ? AND status NOT IN ' . self::NOT_COUNTED . ' GROUP BY slot_id', [$day]) as $r) {
            $perSlot[(int)$r['slot_id']] = (int)$r['n'];
        }
        $overview = $db->all(
            'SELECT d.day,
                (SELECT COUNT(*) FROM slots s WHERE s.day = d.day) AS slots,
                (SELECT COALESCE(SUM(s.capacity_orders), 0) FROM slots s WHERE s.day = d.day AND s.is_blocked = 0) AS cap,
                (SELECT COALESCE(SUM(s.reserved_orders), 0) FROM slots s WHERE s.day = d.day) AS reserved,
                (SELECT COUNT(*) FROM orders o WHERE o.pickup_day = d.day AND o.status NOT IN ' . self::NOT_COUNTED . ') AS orders,
                COALESCE((SELECT od.is_blocked FROM order_days od WHERE od.day = d.day), 0) AS blocked
             FROM (
                SELECT day FROM slots WHERE day >= ?
                UNION SELECT pickup_day FROM orders WHERE pickup_day >= ? AND status NOT IN ' . self::NOT_COUNTED . '
                UNION SELECT day FROM order_days WHERE day >= ? AND is_blocked = 1
             ) d ORDER BY d.day LIMIT 21',
            [$today, $today, $today]
        );
        return $this->view('schedule/capacity', [
            'title' => 'Capacitate și intervale',
            'day' => $day,
            'today' => $today,
            'dayRow' => $dayRow ?? ['day' => $day, 'is_blocked' => 0, 'capacity_units' => null, 'reserved_units' => 0, 'note' => null],
            'blocked' => $blocked,
            'isPast' => $day < $today,
            'slots' => $slots,
            'perSlot' => $perSlot,
            'ordersCount' => array_sum($perSlot),
            'overview' => $overview,
            'old' => $this->old(),
        ]);
    }

    /** Setarile unei zile (blocare, capacitate totala, nota) sau recalcularea contoarelor. */
    public function day(Request $req): never
    {
        $day = $this->date($req->str('day', 10));
        if ($day === null) {
            $this->fail('capacitate', 'Ziua aleasă nu este validă.');
        }
        $back = 'capacitate?zi=' . $day;
        if ($req->str('action', 20) === 'recount') {
            Slots::recount($day);
            $this->audit('capacity.recount', 'order_day', $day);
            $this->to($back, 'Am recalculat contoarele zilei ' . date('d.m.Y', strtotime($day)) . ' din comenzile existente.');
        }
        $units = $this->units($req->str('capacity_units', 14));
        if ($units === false) {
            $this->fail($back, 'Capacitatea zilei trebuie să fie un număr mai mare decât 0 (sau lasă câmpul gol pentru „nelimitat”).', $_POST);
        }
        $blocked = $req->bool('is_blocked') ? 1 : 0;
        $note = $this->line($req->str('note', 255));
        // reserved_units este gestionat doar de comenzi: nu il atingem aici.
        App::db()->run(
            'INSERT INTO order_days (day, is_blocked, capacity_units, note) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE is_blocked = VALUES(is_blocked), capacity_units = VALUES(capacity_units), note = VALUES(note)',
            [$day, $blocked, $units, $note !== '' ? $note : null]
        );
        $this->audit('capacity.day_saved', 'order_day', $day, ['is_blocked' => $blocked, 'capacity_units' => $units]);
        $reserved = (float)App::db()->val('SELECT reserved_units FROM order_days WHERE day = ?', [$day]);
        if ($units !== null && (float)$units < $reserved) {
            $this->to($back, 'Ziua a fost salvată. Atenție: capacitatea (' . qty_fmt($units) . ') este sub ce este deja rezervat (' . qty_fmt($reserved) . '), deci ziua nu mai primește comenzi noi.', 'warning');
        }
        $this->to($back, $blocked ? 'Ziua este blocată: nu se mai pot plasa comenzi pentru ea.' : 'Setările zilei au fost salvate.');
    }

    /** Modifica un interval concret (cu id) sau adauga unul nou (day + start + end). */
    public function slot(Request $req): never
    {
        $db = App::db();
        $id = $req->int('id');
        $day = $id > 0 ? (string)$db->val('SELECT day FROM slots WHERE id = ?', [$id]) : (string)($this->date($req->str('day', 10)) ?? '');
        if ($day === '') {
            $this->fail('capacitate', $id > 0 ? 'Intervalul nu mai există.' : 'Ziua aleasă nu este validă.');
        }
        $back = 'capacitate?zi=' . $day;
        $input = $_POST + ['_form' => $id > 0 ? 'slot-' . $id : 'slot-new'];

        $cap = $this->intIn($req, 'capacity_orders', 1, 999);
        if ($cap === null) {
            $this->fail($back, 'Numărul maxim de comenzi trebuie să fie între 1 și 999. Pentru a opri comenzile pe un interval, bifează „Blocat”.', $input);
        }
        $units = $this->units($req->str('capacity_units', 14));
        if ($units === false) {
            $this->fail($back, 'Unitățile de producție trebuie să fie un număr mai mare decât 0 (sau lasă câmpul gol pentru „nelimitat”).', $input);
        }
        $ful = $req->str('fulfillment', 10);
        if (!isset(self::FULFILLMENT[$ful])) {
            $this->fail($back, 'Alege pentru ce tip de predare este valabil intervalul.', $input);
        }
        $data = ['capacity_orders' => $cap, 'capacity_units' => $units, 'fulfillment' => $ful, 'is_blocked' => $req->bool('is_blocked') ? 1 : 0];

        if ($id > 0) {
            // Blocam randul: o comanda plasata in acelasi moment nu poate depasi noua capacitate.
            [$state, $slot] = $db->tx(static function ($db) use ($id, $data): array {
                $s = $db->one('SELECT * FROM slots WHERE id = ? FOR UPDATE', [$id]);
                if (!$s) {
                    return ['missing', null];
                }
                if ($data['capacity_orders'] < (int)$s['reserved_orders']) {
                    return ['low', $s];
                }
                $db->update('slots', $data, 'id = ?', [$id]);
                return ['ok', $s];
            });
            if ($state === 'missing') {
                $this->fail($back, 'Intervalul nu mai există.');
            }
            $label = time_hm($slot['start_time']) . '–' . time_hm($slot['end_time']);
            if ($state === 'low') {
                $n = (int)$slot['reserved_orders'];
                $this->fail($back, 'Intervalul ' . $label . ' are deja ' . $n . ($n === 1 ? ' comandă rezervată' : ' comenzi rezervate') . ', deci capacitatea nu poate fi mai mică de ' . $n . '. Ca să oprești comenzile noi, bifează „Blocat”.', $input);
            }
            $this->audit('capacity.slot_saved', 'slot', $id, ['day' => $day, 'interval' => $label] + $data);
            $this->to($back, 'Intervalul ' . $label . ' a fost salvat.');
        }

        if ($day < date('Y-m-d')) {
            $this->fail($back, 'Nu poți adăuga intervale într-o zi din trecut.', $input);
        }
        $start = $this->time($req->str('start', 8));
        $end = $this->time($req->str('end', 8));
        if ($start === null || $end === null) {
            $this->fail($back, 'Scrie ora de început și ora de sfârșit în formatul HH:MM (de exemplu 12:00).', $input);
        }
        if ($start >= $end) {
            $this->fail($back, 'Ora de sfârșit trebuie să fie după ora de început.', $input);
        }
        $label = $start . '–' . $end;
        if ($db->val('SELECT id FROM slots WHERE day = ? AND start_time = ? AND end_time = ?', [$day, $start . ':00', $end . ':00'])) {
            $this->fail($back, 'Intervalul ' . $label . ' există deja în această zi. Modifică-l în tabelul de mai sus.', $input);
        }
        try {
            $newId = $db->insert('slots', $data + ['day' => $day, 'start_time' => $start . ':00', 'end_time' => $end . ':00']);
        } catch (\PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
            $this->fail($back, 'Intervalul ' . $label . ' există deja în această zi.', $input);
        }
        $this->audit('capacity.slot_added', 'slot', $newId, ['day' => $day, 'interval' => $label] + $data);
        $this->to($back, 'Am adăugat intervalul ' . $label . '.');
    }

    /** Sterge un interval concret fara comenzi. Daca ziua ramane fara intervale, este blocata. */
    public function deleteSlot(Request $req): never
    {
        $db = App::db();
        $id = (int)$req->params['id'];
        $day = (string)$db->val('SELECT day FROM slots WHERE id = ?', [$id]);
        if ($day === '') {
            $this->fail('capacitate', 'Intervalul nu mai există.');
        }
        $back = 'capacitate?zi=' . $day;
        // Aceeasi ordine de blocare ca la plasarea comenzilor: ziua, apoi intervalul.
        [$state, $slot] = $db->tx(static function ($db) use ($id, $day): array {
            $db->run('INSERT IGNORE INTO order_days (day) VALUES (?)', [$day]);
            $db->one('SELECT day FROM order_days WHERE day = ? FOR UPDATE', [$day]);
            $s = $db->one('SELECT * FROM slots WHERE id = ? FOR UPDATE', [$id]);
            if (!$s) {
                return ['missing', null];
            }
            if ((int)$s['reserved_orders'] > 0) {
                return ['busy', $s];
            }
            $db->delete('slots', 'id = ?', [$id]);
            if ((int)$db->val('SELECT COUNT(*) FROM slots WHERE day = ?', [$day]) === 0) {
                // Fara blocare, intervalele ar fi generate din nou din programul saptamanal.
                $db->run('UPDATE order_days SET is_blocked = 1 WHERE day = ?', [$day]);
                return ['last', $s];
            }
            return ['ok', $s];
        });
        if ($state === 'missing') {
            $this->fail($back, 'Intervalul nu mai există.');
        }
        $label = time_hm($slot['start_time']) . '–' . time_hm($slot['end_time']);
        if ($state === 'busy') {
            $this->fail($back, 'Intervalul ' . $label . ' are comenzi rezervate și nu poate fi șters. Blochează-l ca să nu mai primească altele.');
        }
        $this->audit('capacity.slot_deleted', 'slot', $id, ['day' => $day, 'interval' => $label, 'day_blocked' => $state === 'last']);
        if ($state === 'last') {
            $this->to($back, 'Am șters intervalul ' . $label . '. Era ultimul din zi, așa că am blocat ziua: altfel intervalele ar fi fost generate din nou din programul săptămânal.', 'warning');
        }
        $this->to($back, 'Am șters intervalul ' . $label . '.');
    }

    // ------------------------------------------------------------------ Ajutoare

    /** "9:30" / "09:30" / "09:30:00" -> "09:30"; null daca nu este o ora valida. */
    private function time(string $v): ?string
    {
        return preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', trim($v), $m) ? str_pad($m[1], 2, '0', STR_PAD_LEFT) . ':' . $m[2] : null;
    }

    /** Numar intreg dintr-un camp, in intervalul dat; null daca lipseste sau nu este valid. */
    private function intIn(Request $req, string $key, int $min, int $max): ?int
    {
        $v = $req->str($key, 12);
        return preg_match('/^\d{1,9}$/', $v) && (int)$v >= $min && (int)$v <= $max ? (int)$v : null;
    }

    /** Unitati de productie: gol -> null (nelimitat), numar > 0 -> "12.50", altfel false. */
    private function units(string $v): string|false|null
    {
        $v = str_replace(',', '.', trim($v));
        if ($v === '') {
            return null;
        }
        if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $v) || (float)$v <= 0) {
            return false;
        }
        return number_format((float)$v, 2, '.', '');
    }

    private function line(string $v): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $v));
    }

    private function queryInt(Request $req, string $key): int
    {
        $v = $req->get($key, 0);
        return is_scalar($v) && preg_match('/^\d{1,9}$/', (string)$v) ? (int)$v : 0;
    }
}
