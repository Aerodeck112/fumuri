<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\RateLimiter;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Services\Club;
use Fumuri\Services\OrderException;
use Fumuri\Services\Seo;

/**
 * FUMURI Club: prezentare, inscriere, intrare prin link trimis pe email, contul membrului.
 */
final class ClubController extends Controller
{
    private function guard(): void
    {
        if (!Club::enabled()) {
            Response::notFound();
        }
    }

    private function member(): array
    {
        $this->guard();
        $m = Club::current();
        if (!$m) {
            Response::redirect(url('/club') . '#intra');
        }
        return $m;
    }

    public function show(Request $req): string
    {
        $this->guard();
        // Codul de recomandare din link se pastreaza pentru inscriere (si pentru inscrierea de la comanda).
        $ref = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$req->get('r', '')) ?? '');
        if ($ref !== '' && strlen($ref) <= 20) {
            Session::set('club_ref', $ref);
        }
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], ['FUMURI Club', '/club']]));
        return $this->render('public/club', [
            'member' => Club::current(),
            'tiers' => Club::tiers(),
            'rewards' => Club::rewards(),
            'pointsPerLeu' => (float)Settings::get('club.points_per_leu', 1),
            'welcome' => Settings::int('club.welcome_points', 0),
            'referrer' => Settings::int('club.referrer_points', 0),
            'referred' => Settings::int('club.referred_points', 0),
            'ref' => $ref !== '' ? $ref : (Session::exists() ? (string)Session::get('club_ref', '') : ''),
            'old' => Session::exists() ? Session::pullOld() : [],
            'seo' => ['title' => t('club.seo_title'), 'description' => t('club.seo_description'), 'path' => '/club'],
        ]);
    }

    private function throttle(Request $req, string $email): void
    {
        if ($req->str('website') !== '' || !RateLimiter::hit('club:ip:' . $req->ip(), 10, 900) || !RateLimiter::hit('club:mail:' . hash('sha256', $email . '|' . $req->ip()), 4, 900)) {
            Session::flash('error', t('err.too_many'));
            Response::redirect(url('/club') . '#intra');
        }
    }

    public function join(Request $req): never
    {
        $this->guard();
        $email = mb_strtolower($req->str('email', 190));
        $name = $req->str('name', 150);
        $in = ['name' => $name, 'email' => $email, 'ref' => $req->str('ref', 20)];
        $this->throttle($req, $email);
        $err = null;
        if (mb_strlen($name) < 3) {
            $err = t('checkout.err.name');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = t('checkout.err.email');
        } elseif (!$req->bool('terms')) {
            $err = t('club.err.terms');
        }
        if ($err !== null) {
            Session::flash('error', $err);
            Session::flashInput($in);
            Response::redirect(url('/club') . '#inscriere');
        }
        Club::join($email, $name, null, $in['ref'] !== '' ? $in['ref'] : (string)Session::get('club_ref', ''));
        Club::sendLoginLink($email);
        Session::forget('club_ref');
        Session::flash('success', t('club.link_sent'));
        Response::redirect(url('/club') . '#intra');
    }

    public function login(Request $req): never
    {
        $this->guard();
        $email = mb_strtolower($req->str('email', 190));
        $this->throttle($req, $email);
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Club::sendLoginLink($email);
        }
        // Acelasi raspuns, indiferent daca adresa este sau nu inscrisa.
        Session::flash('success', t('club.link_sent'));
        Response::redirect(url('/club') . '#intra');
    }

    /** Pagina de confirmare a linkului: intrarea se face prin POST, ca linkul sa nu fie consumat de scanerele de email. */
    public function enter(Request $req): string
    {
        $this->guard();
        return $this->render('public/club-enter', [
            'token' => (string)$req->params['token'],
            'noTracking' => true, // adresa paginii contine tokenul: nu se incarca niciun script de masurare
            'seo' => ['title' => 'FUMURI Club', 'path' => '/club', 'noindex' => true],
        ]);
    }

    public function enterPost(Request $req): never
    {
        $this->guard();
        if (!RateLimiter::hit('club:enter:' . $req->ip(), 20, 900) || !Club::loginWithToken($req->str('token', 100))) {
            Session::flash('error', t('club.err.link'));
            Response::redirect(url('/club') . '#intra');
        }
        Response::redirect(url('/club/cont'));
    }

    public function account(Request $req): string
    {
        $m = $this->member();
        return $this->render('public/club-account', [
            'm' => $m,
            'tier' => Club::tierFor((int)$m['lifetime_points']),
            'rewards' => Club::rewards(),
            'coupons' => Club::memberCoupons((int)$m['id']),
            'history' => Club::history((int)$m['id'], 40),
            'referrer' => Settings::int('club.referrer_points', 0),
            'referred' => Settings::int('club.referred_points', 0),
            'seo' => ['title' => t('club.account_title'), 'path' => '/club/cont', 'noindex' => true],
        ]);
    }

    public function redeem(Request $req): never
    {
        $m = $this->member();
        try {
            $code = Club::redeemReward((int)$m['id'], $req->int('reward_id'));
            Session::flash('success', t('club.reward_ok', ['code' => $code]));
        } catch (OrderException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect(url('/club/cont') . '#recompense');
    }

    public function giftCard(Request $req): never
    {
        $m = $this->member();
        if (!RateLimiter::hit('club:gift:' . (int)$m['id'], 8, 3600) || !RateLimiter::hit('club:gift:ip:' . $req->ip(), 15, 3600)) {
            Session::flash('error', t('err.too_many'));
            Response::redirect(url('/club/cont') . '#card-cadou');
        }
        try {
            $amount = Club::redeemGiftCard((int)$m['id'], $req->str('code', 40));
            Session::flash('success', t('club.gift_ok', ['amount' => money($amount)]));
        } catch (OrderException $e) {
            Session::flash('error', $e->getMessage());
        }
        Response::redirect(url('/club/cont') . '#card-cadou');
    }

    public function logout(Request $req): never
    {
        Club::logout();
        Response::redirect(url('/club'));
    }
}
