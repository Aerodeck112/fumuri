<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\RateLimiter;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Services\Catering;
use Fumuri\Services\OrderException;
use Fumuri\Services\Seo;

final class CateringController extends Controller
{
    public function show(Request $req): string
    {
        if (!Catering::enabled()) {
            Response::notFound();
        }
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], [t('nav.catering'), '/catering']]));
        return $this->render('public/catering', [
            'groups' => Catering::products(),
            'minDay' => Catering::minDay(),
            'minGuests' => max(1, Settings::int('catering.min_guests', 10)),
            'delivery' => Settings::bool('catering.delivery'),
            'intro' => (string)Settings::get('catering.intro', ''),
            'old' => Session::pullOld(),
            'seo' => ['title' => t('cat.seo_title'), 'description' => t('cat.seo_description'), 'path' => '/catering', 'image' => 'site/catering-bufet.jpg'],
        ]);
    }

    public function store(Request $req): never
    {
        $in = [];
        foreach (['event_type' => 30, 'day' => 10, 'fulfillment' => 10, 'address' => 255, 'name' => 150, 'company' => 150, 'phone' => 30, 'email' => 190, 'notes' => 2000] as $k => $max) {
            $in[$k] = $req->str($k, $max);
        }
        $in['guests'] = $req->int('guests');
        $in['terms'] = $req->bool('terms');
        $qty = is_array($_POST['qty'] ?? null) ? array_filter($_POST['qty'], 'is_scalar') : [];
        if ($req->str('website') !== '' || !RateLimiter::hit('catering:' . $req->ip(), 10, 3600)) {
            Session::flash('error', t('err.too_many'));
            Response::redirect(url('/catering') . '#formular');
        }
        try {
            $r = Catering::create($in, $qty);
        } catch (OrderException $e) {
            Session::flash('error', $e->getMessage());
            Session::flashInput($in + ['qty' => $qty]);
            Response::redirect(url('/catering') . '#formular');
        }
        Response::redirect(url('/catering/' . $r['token']));
    }

    public function view(Request $req): string
    {
        $r = Catering::findByToken((string)$req->params['token']);
        if (!$r) {
            Response::notFound();
        }
        return $this->render('public/catering-request', [
            'r' => $r,
            'items' => Catering::items($r, true),
            'seo' => ['title' => t('cat.request_title'), 'path' => '/catering/' . $r['token'], 'noindex' => true],
        ]);
    }

    /** Clientul accepta sau refuza oferta din linkul primit pe email. */
    public function answer(Request $req): never
    {
        $r = Catering::findByToken((string)$req->params['token']);
        if (!$r) {
            Response::notFound();
        }
        $to = $req->str('answer', 10) === 'accept' ? 'accepted' : 'declined';
        if ($r['status'] === 'offered') {
            try {
                Catering::setStatus((int)$r['id'], $to, null, true);
            } catch (OrderException) {
            }
        }
        Response::redirect(url('/catering/' . $r['token']));
    }
}
