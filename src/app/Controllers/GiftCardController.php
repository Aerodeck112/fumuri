<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\App;
use Fumuri\Core\RateLimiter;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Services\Club;
use Fumuri\Services\GiftCards;
use Fumuri\Services\OrderException;
use Fumuri\Services\Seo;
use Fumuri\Services\Stripe;

/** Carduri cadou cumparate online: alegerea sumei, plata cu cardul, pagina cardului (de tiparit). */
final class GiftCardController extends Controller
{
    public function show(Request $req): string
    {
        if (!GiftCards::enabled()) {
            Response::notFound();
        }
        if ($req->get('anulat')) {
            Session::flash('warning', t('pay.cancelled'));
            Response::redirect(url('/card-cadou') . '#formular');
        }
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], [t('gift.title'), '/card-cadou']]));
        return $this->render('public/gift-card', [
            'amounts' => GiftCards::amounts(),
            'months' => Settings::int('giftcards.valid_months', 12),
            'old' => Session::exists() ? Session::pullOld() : [],
            'seo' => ['title' => t('gift.seo_title'), 'description' => t('gift.seo_description'), 'path' => '/card-cadou'],
        ]);
    }

    public function buy(Request $req): never
    {
        if (!GiftCards::enabled()) {
            Response::notFound();
        }
        $in = [
            'amount' => $req->int('amount'), 'buyer_name' => $req->str('buyer_name', 150), 'buyer_email' => $req->str('buyer_email', 190),
            'recipient_name' => $req->str('recipient_name', 150), 'recipient_email' => $req->str('recipient_email', 190),
            'message' => $req->str('message', 400), 'terms' => $req->bool('terms'),
        ];
        $back = static function (string $msg) use ($in): never {
            Session::flash('error', $msg);
            Session::flashInput($in);
            Response::redirect(url('/card-cadou') . '#formular');
        };
        if ($req->str('website') !== '' || !RateLimiter::hit('gift:' . $req->ip(), 10, 3600)) {
            $back(t('err.too_many'));
        }
        try {
            $go = GiftCards::create($in);
            Response::redirect(GiftCards::checkoutUrl($go));
        } catch (OrderException $e) {
            $back($e->getMessage());
        } catch (\RuntimeException $e) {
            App::log('payments', 'Card cadou: sesiunea de plata nu a putut fi creata: ' . $e->getMessage());
            $back(t('pay.err.start'));
        }
    }

    /** Pagina cardului: dupa plata confirmata arata codul; pana atunci, starea platii. */
    public function view(Request $req): string
    {
        $go = GiftCards::findByToken((string)$req->params['token']);
        if (!$go) {
            Response::notFound();
        }
        $sid = (string)$req->get('session_id', '');
        if ($go['status'] === 'pending' && $sid !== '' && hash_equals((string)$go['stripe_session_id'], $sid)) {
            // Confirmarea reala vine din sesiunea verificata la procesator, nu din adresa paginii.
            try {
                $s = Stripe::retrieveSession($sid);
                if (($s['payment_status'] ?? '') === 'paid') {
                    GiftCards::applyPaidSession($s);
                    $go = GiftCards::findByToken($go['token']);
                }
            } catch (\Throwable $e) {
                App::log('payments', 'Card cadou: verificarea platii la intoarcere a esuat: ' . $e->getMessage());
            }
        }
        return $this->render('public/gift-card-view', [
            'go' => $go,
            'card' => $go['status'] === 'paid' ? GiftCards::card($go) : null,
            'clubOn' => Club::enabled(),
            'noTracking' => true,
            'hideCartButton' => true,
            'seo' => ['title' => t('gift.title'), 'path' => '/card-cadou', 'noindex' => true],
        ]);
    }
}
