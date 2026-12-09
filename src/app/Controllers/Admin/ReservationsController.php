<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\App;
use Fumuri\Core\Auth;
use Fumuri\Core\Request;
use Fumuri\Core\Settings;
use Fumuri\Services\OrderException;
use Fumuri\Services\Reservations;

final class ReservationsController extends AdminController
{
    public function index(Request $req): string
    {
        $db = App::db();
        $day = $this->date((string)$req->get('zi', ''));
        $status = (string)$req->get('status', '');
        if (!isset(Reservations::STATUSES[$status])) {
            $status = ''; // filtru necunoscut = fara filtru
        }
        $w = [];
        $p = [];
        if ($day) {
            $w[] = 'day = ?';
            $p[] = $day;
        } elseif ($status === '') {
            $w[] = 'day >= ?';
            $p[] = date('Y-m-d');
        }
        if (isset(Reservations::STATUSES[$status])) {
            $w[] = 'status = ?';
            $p[] = $status;
        }
        $rows = $db->all('SELECT * FROM reservations' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY day, time, id LIMIT 300', $p);
        $hours = Settings::get('reservations.hours', []);
        return $this->view('reservations', [
            'title' => 'Rezervări',
            'rows' => $rows,
            'day' => $day,
            'status' => $status,
            'pending' => (int)$db->val("SELECT COUNT(*) FROM reservations WHERE status = 'new' AND day >= ?", [date('Y-m-d')]),
            'todayGuests' => (int)$db->val("SELECT COALESCE(SUM(guests),0) FROM reservations WHERE day = ? AND status = 'confirmed'", [date('Y-m-d')]),
            'hours' => is_array($hours) ? $hours : [],
            'canSettings' => Auth::can('schedule'),
            's' => [
                'enabled' => Settings::bool('reservations.enabled'), 'events' => Settings::bool('reservations.events_enabled', true),
                'auto' => Settings::bool('reservations.auto_confirm'), 'slot' => Settings::int('reservations.slot_minutes', 30),
                'duration' => Settings::int('reservations.duration_minutes', 120), 'capacity' => Settings::int('reservations.capacity_guests', 0),
                'max_party' => Settings::int('reservations.max_party', 10), 'lead' => Settings::int('reservations.min_lead_hours', 2),
                'ahead' => Settings::int('reservations.max_days_ahead', 60), 'blocked' => implode("\n", (array)Settings::get('reservations.blocked_days', [])),
            ],
        ]);
    }

    public function status(Request $req): never
    {
        $id = (int)$req->params['id'];
        $back = 'rezervari' . ($this->date($req->str('zi', 10)) ? '?zi=' . $req->str('zi', 10) : '');
        try {
            $r = Reservations::setStatus($id, $req->str('status', 12), $req->str('note', 500) ?: null, Auth::id(), true);
        } catch (OrderException $e) {
            $this->fail($back, $e->getMessage());
        }
        $this->audit('reservation.status', 'reservation', $id, ['to' => $r['status']]);
        $this->to($back, 'Rezervarea pentru ' . $r['customer_name'] . ' este acum: ' . Reservations::STATUSES[$r['status']] . '.');
    }

    public function settings(Request $req): never
    {
        if (!Auth::can('schedule')) {
            $this->fail('rezervari', 'Nu ai dreptul să modifici setările rezervărilor.');
        }
        $hours = [];
        foreach ((array)($_POST['hours'] ?? []) as $wd => $h) {
            $wd = (int)$wd;
            $open = substr((string)($h['open'] ?? ''), 0, 5);
            $close = substr((string)($h['close'] ?? ''), 0, 5);
            if ($wd < 0 || $wd > 6 || $open === '' || $close === '') {
                continue;
            }
            if (!preg_match('/^\d{2}:\d{2}$/', $open) || !preg_match('/^\d{2}:\d{2}$/', $close) || $open >= $close) {
                $this->fail('rezervari#setari', 'Verifică orele: prima oră de rezervare trebuie să fie înaintea ultimei ore, în aceeași zi.');
            }
            $hours[$wd] = ['open' => $open, 'close' => $close];
        }
        $enabled = $req->bool('enabled');
        if ($enabled && !$hours) {
            $this->fail('rezervari#setari', 'Completează programul de rezervări pentru cel puțin o zi înainte de a activa modulul.');
        }
        $capacity = max(0, $req->int('capacity'));
        $auto = $req->bool('auto');
        if ($auto && $capacity === 0) {
            $this->fail('rezervari#setari', 'Confirmarea automată are nevoie de numărul total de locuri, ca să nu accepte mai multe rezervări decât încap.');
        }
        $blocked = [];
        foreach (preg_split('/[\s,;]+/', $req->str('blocked', 4000)) ?: [] as $d) {
            if ($this->date($d)) {
                $blocked[] = $d;
            }
        }
        Settings::set('reservations.hours', $hours);
        Settings::set('reservations.enabled', $enabled);
        Settings::set('reservations.events_enabled', $req->bool('events'));
        Settings::set('reservations.auto_confirm', $auto);
        Settings::set('reservations.slot_minutes', min(120, max(15, $req->int('slot', 30))));
        Settings::set('reservations.duration_minutes', min(480, max(30, $req->int('duration', 120))));
        Settings::set('reservations.capacity_guests', $capacity);
        Settings::set('reservations.max_party', min(100, max(1, $req->int('max_party', 10))));
        Settings::set('reservations.min_lead_hours', min(168, max(0, $req->int('lead', 2))));
        Settings::set('reservations.max_days_ahead', min(365, max(1, $req->int('ahead', 60))));
        Settings::set('reservations.blocked_days', array_values(array_unique($blocked)));
        $this->audit('reservations.settings', 'settings', null, ['enabled' => $enabled]);
        $this->to('rezervari#setari', $enabled ? 'Setările au fost salvate. Rezervările sunt active pe site.' : 'Setările au fost salvate. Rezervările sunt oprite.');
    }
}
