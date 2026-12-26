<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Settings;
use Fumuri\Services\Campaigns;
use Fumuri\Services\Catalog;
use Fumuri\Services\Seo;

/**
 * Pagini de continut si pagini de campanie cu URL de prim nivel:
 * /platouri-craciun/, /termeni-si-conditii
 */
final class PageController extends Controller
{
    /** Rezolva URL-urile care nu au ruta fixa. */
    public static function resolve(Request $req): ?array
    {
        if ($req->method !== 'GET' && $req->method !== 'HEAD') {
            return null;
        }
        if (!preg_match('#^/([a-z0-9][a-z0-9-]{1,140})$#', $req->path, $m)) {
            return null;
        }
        $slug = $m[1];
        if (Campaigns::findVisibleBySlug($slug)) {
            if (!$req->trailingSlash) {
                $qs = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
                Response::redirect(url('/' . $slug . '/') . $qs, 301);
            }
            return [[self::class, 'campaign'], ['slug' => $slug], []];
        }
        if (App::db()->val('SELECT 1 FROM pages WHERE slug = ? AND is_published = 1', [$slug])) {
            if ($req->trailingSlash) {
                Response::redirect(url('/' . $slug), 301);
            }
            return [[self::class, 'show'], ['slug' => $slug], []];
        }
        return null;
    }

    public function campaign(Request $req): string
    {
        $c = Campaigns::findVisibleBySlug((string)$req->params['slug']);
        if (!$c) {
            Response::notFound();
        }
        $products = Campaigns::products((int)$c['id']);
        $open = Campaigns::isOpen($c);
        $path = '/' . $c['slug'] . '/';
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], [$c['name'], $path]]));
        $faq = Campaigns::faq($c);
        if ($faq) {
            Seo::addSchema(Seo::faqSchema($faq));
        }
        $list = [];
        foreach ($products as $i => $p) {
            if ((int)$p['price_cents'] > 0) {
                $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'item' => Seo::productSchema($p, abs_url('/produs/' . $p['slug']), $open && ($p['remaining'] === null || $p['remaining'] > 0))];
            }
        }
        if ($list) {
            Seo::addSchema(['@type' => 'ItemList', 'name' => $c['name'], 'itemListElement' => $list]);
        }
        return $this->render('public/campaign', [
            'c' => $c,
            'products' => $products,
            'open' => $open,
            'faq' => $faq,
            'gallery' => Campaigns::gallery($c),
            'extras' => $open ? Catalog::extras() : [],
            'pickupDays' => Campaigns::pickupDays($c),
            'seo' => [
                'title' => $c['seo_title'] ?: $c['name'],
                'description' => $c['seo_description'] ?: excerpt((string)$c['hero_subtitle'], 155),
                'path' => $path,
                'image' => $c['hero_image'],
            ],
            'bodyClass' => 'page-campaign theme-' . preg_replace('/[^a-z]/', '', (string)$c['theme']),
            'stickyOrder' => $open,
            'stickyDishes' => (bool)array_filter($products, static fn($p) => Catalog::isSeasonal($p) && (int)$p['price_cents'] > 0),
            'preloadImage' => (string)$c['hero_image'],
        ]);
    }

    public function show(Request $req): string
    {
        $p = App::db()->one('SELECT * FROM pages WHERE slug = ? AND is_published = 1', [(string)$req->params['slug']]);
        if (!$p) {
            Response::notFound();
        }
        $roBody = (string)$p['body'];
        $p = Catalog::localize($p, 'page', ['title', 'body', 'seo_title', 'seo_description']);
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], [$p['title'], '/' . $p['slug']]]));
        return $this->render('public/page', [
            'p' => $p,
            // Pe paginile juridice traduse aratam ca versiunea de referinta este cea in romana.
            'translated' => $p['kind'] === 'legal' && (string)$p['body'] !== $roBody,
            'body' => self::renderBody((string)$p['body']),
            'seo' => [
                'title' => $p['seo_title'] ?: $p['title'],
                'description' => $p['seo_description'] ?: excerpt(self::renderBody((string)$p['body']), 155),
                'path' => '/' . $p['slug'],
            ],
        ]);
    }

    /** Inlocuieste codurile [[...]] cu datele firmei din Setari. Continutul paginii este HTML scris de administrator. */
    /** Linkul de dezabonare din emailurile comerciale: pagina de confirmare (GET), apoi retragerea acordului (POST). */
    private function unsubscribeCustomer(Request $req): ?array
    {
        $id = (int)$req->params['id'];
        if (!hash_equals(\Fumuri\Services\Automation::signature($id), (string)$req->params['sig'])) {
            return null;
        }
        return App::db()->one('SELECT id, email, marketing_opt_in FROM customers WHERE id = ?', [$id]);
    }

    public function unsubscribe(Request $req): string
    {
        $c = $this->unsubscribeCustomer($req);
        if (!$c) {
            Response::notFound();
        }
        return $this->render('public/unsubscribe', [
            'c' => $c,
            'action' => url('/dezabonare/' . (int)$c['id'] . '-' . $req->params['sig']),
            'noTracking' => true,
            'seo' => ['title' => t('unsub.title'), 'path' => '/dezabonare', 'noindex' => true],
        ]);
    }

    public function unsubscribeConfirm(Request $req): never
    {
        $c = $this->unsubscribeCustomer($req);
        if (!$c) {
            Response::notFound();
        }
        App::db()->update('customers', ['marketing_opt_in' => 0, 'marketing_opt_in_at' => null], 'id = ?', [(int)$c['id']]);
        Response::redirect(url('/dezabonare/' . (int)$c['id'] . '-' . $req->params['sig']));
    }

    public static function renderBody(string $body): string
    {
        $missing = '<mark class="todo">[' . e(t('page.todo')) . ']</mark>';
        $val = static function (string $key) use ($missing): string {
            $v = trim((string)Settings::get($key, ''));
            return $v !== '' ? e($v) : $missing;
        };
        $addr = trim((string)Settings::get('business.address', ''));
        $map = [
            '[[firma]]' => $val('business.legal_name'),
            '[[cui]]' => $val('business.cui'),
            '[[reg_com]]' => $val('business.reg_com'),
            '[[sediu]]' => $val('business.legal_address'),
            '[[adresa]]' => $addr !== '' ? e($addr . ', ' . Settings::get('business.city', '')) : $missing,
            '[[telefon]]' => '<a href="' . e(tel_href((string)Settings::get('business.phone'))) . '">' . e((string)Settings::get('business.phone')) . '</a>',
            '[[email]]' => '<a href="mailto:' . e((string)Settings::get('business.email')) . '">' . e((string)Settings::get('business.email')) . '</a>',
            '[[site]]' => e((string)parse_url(App::origin(), PHP_URL_HOST)),
        ];
        $body = strtr($body, $map);
        $body = (string)preg_replace_callback('/\[\[url:([a-z0-9-]+)\]\]/', static fn($m) => e(url('/' . $m[1])), $body);
        if (str_contains($body, '[[allergen_list]]')) {
            $html = '<h2>' . e(t('allergens.list_title')) . '</h2><ol class="allergen-list">';
            foreach (App::db()->all('SELECT code, name FROM allergens ORDER BY sort') as $a) {
                $html .= '<li>' . e(Catalog::allergen($a)['name']) . '</li>';
            }
            $body = str_replace('[[allergen_list]]', $html . '</ol>', $body);
        }
        return $body;
    }
}
