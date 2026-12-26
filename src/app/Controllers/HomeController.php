<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\Mailer;
use Fumuri\Core\RateLimiter;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Services\Campaigns;
use Fumuri\Services\Catalog;
use Fumuri\Services\Seo;

final class HomeController extends Controller
{
    public function home(Request $req): string
    {
        Seo::addSchema(Seo::restaurantSchema());
        Seo::addSchema([
            '@type' => 'WebSite', 'name' => 'FUMURI', 'url' => abs_url('/'),
            'inLanguage' => \Fumuri\Core\I18n::HREFLANG[\Fumuri\Core\I18n::locale()],
            'publisher' => ['@id' => \Fumuri\Core\App::origin() . base_path() . '/#restaurant'],
        ]);
        $faq = Seo::siteFaq();
        if ($faq) {
            Seo::addSchema(Seo::siteFaqSchema($faq));
        }
        return $this->render('public/home', [
            'faq' => $faq,
            'campaigns' => Campaigns::visible(),
            'featured' => Catalog::featured(6),
            'seo' => [
                'title' => ts('seo.home_title'),
                'description' => ts('seo.home_description'),
                'path' => '/',
                'image' => (string)Settings::get('home.hero_image', 'site/smoker-pulpa.jpg'),
                'raw_title' => true,
            ],
            'bodyClass' => 'page-home',
            'preloadImage' => (string)Settings::get('home.hero_image', 'site/smoker-pulpa.jpg'),
        ]);
    }

    public function contact(Request $req): string
    {
        Seo::addSchema(Seo::restaurantSchema());
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], [t('nav.contact'), '/contact']]));
        return $this->render('public/contact', [
            'seo' => [
                'title' => t('contact.seo_title'),
                'description' => t('contact.seo_description'),
                'path' => '/contact',
            ],
            'sent' => $req->get('trimis') === '1',
            'faq' => Seo::siteFaq(),
        ]);
    }

    public function contactSend(Request $req): never
    {
        // Camp-capcana pentru roboti + limitare de rata.
        if ($req->str('website') !== '' || !RateLimiter::hit('contact:' . $req->ip(), 5, 3600)) {
            Response::redirect(url('/contact', ['trimis' => '1']));
        }
        $name = $req->str('name', 120);
        $email = $req->str('email', 190);
        $phone = $req->str('phone', 30);
        $message = $req->str('message', 3000);
        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($message) < 10) {
            Session::flash('error', t('contact.err'));
            Session::flashInput(['name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message]);
            Response::redirect(url('/contact') . '#formular');
        }
        $to = (string)Settings::get('business.email', '');
        if ($to !== '') {
            Mailer::sendTemplate('contact_message', $to, ['name' => $name, 'email' => $email, 'phone' => $phone ?: '—', 'message' => $message], [], null, $email);
        }
        Response::redirect(url('/contact', ['trimis' => '1']) . '#formular');
    }
}
