<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\RateLimiter;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Services\OrderException;
use Fumuri\Services\Reservations;
use Fumuri\Services\Seo;

final class ReservationController extends Controller
{
    public function show(Request $req): string
    {
        if (!Reservations::enabled()) {
            Response::notFound();
        }
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], [t('nav.reservations'), '/rezervari']]));
        return $this->render('public/reservations', [
            'calendar' => Reservations::calendar(),
            'events' => Reservations::eventsEnabled(),
            'maxParty' => max(1, Settings::int('reservations.max_party', 10)),
            'old' => Session::pullOld(),
            'seo' => ['title' => t('res.seo_title'), 'description' => t('res.seo_description'), 'path' => '/rezervari', 'image' => 'site/terasa-seara.jpg'],
        ]);
    }

    public function store(Request $req): never
    {
        $in = [
            'kind' => $req->str('kind', 10, 'table'), 'event_type' => $req->str('event_type', 30), 'day' => $req->str('day', 10), 'time' => $req->str('time', 5),
            'guests' => $req->int('guests'), 'name' => $req->str('name', 150), 'phone' => $req->str('phone', 30), 'email' => $req->str('email', 190),
            'notes' => $req->str('notes', 1000), 'terms' => $req->bool('terms'),
        ];
        // Camp-capcana pentru roboti + limitare de rata.
        if ($req->str('website') !== '' || !RateLimiter::hit('reservation:' . $req->ip(), 20, 3600)) {
            Session::flash('error', t('err.too_many'));
            Response::redirect(url('/rezervari') . '#formular');
        }
        try {
            $r = Reservations::create($in);
        } catch (OrderException $e) {
            Session::flash('error', $e->getMessage());
            Session::flashInput($in);
            Response::redirect(url('/rezervari') . '#formular');
        }
        Response::redirect(url('/rezervari/' . $r['token']));
    }

    public function view(Request $req): string
    {
        $r = Reservations::findByToken((string)$req->params['token']);
        if (!$r) {
            Response::notFound();
        }
        return $this->render('public/reservation', [
            'r' => $r,
            'canCancel' => in_array($r['status'], ['new', 'confirmed'], true) && strtotime($r['day'] . ' ' . $r['time']) > time(),
            'seo' => ['title' => t('res.title'), 'path' => '/rezervari/' . $r['token'], 'noindex' => true],
        ]);
    }

    public function cancel(Request $req): never
    {
        $r = Reservations::findByToken((string)$req->params['token']);
        if (!$r) {
            Response::notFound();
        }
        if (in_array($r['status'], ['new', 'confirmed'], true) && strtotime($r['day'] . ' ' . $r['time']) > time()) {
            Reservations::setStatus((int)$r['id'], 'cancelled', null, null, false);
        }
        Response::redirect(url('/rezervari/' . $r['token']));
    }
}
