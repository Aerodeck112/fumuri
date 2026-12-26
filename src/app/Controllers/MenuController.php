<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Settings;
use Fumuri\Services\Campaigns;
use Fumuri\Services\Cart;
use Fumuri\Services\Catalog;
use Fumuri\Services\Seo;

final class MenuController extends Controller
{
    public function index(Request $req): string
    {
        $cats = array_values(array_filter(Catalog::categories(), static fn($c) => $c['kind'] !== Catalog::SEASONAL));
        if (!Settings::bool('shop.show_bar_menu', true)) {
            $cats = array_values(array_filter($cats, static fn($c) => $c['kind'] !== 'bar'));
        }
        $products = Catalog::activeProductsByCategory();
        // Produse care pot fi comandate acum (meniu zilnic activ sau campanie deschisa).
        $orderable = [];
        $menuOn = Catalog::menuOrderingEnabled();
        $campaignProducts = [];
        foreach (Campaigns::visible() as $c) {
            if (Campaigns::isOpen($c)) {
                foreach (Campaigns::products((int)$c['id']) as $p) {
                    $campaignProducts[(int)$p['id']] = $c;
                }
            }
        }
        foreach ($cats as $c) {
            foreach ($products[(int)$c['id']] ?? [] as $p) {
                $p['category_orderable'] = $c['is_orderable'];
                if (Catalog::sellable($p) && ($menuOn || isset($campaignProducts[(int)$p['id']]))) {
                    $orderable[(int)$p['id']] = true;
                }
            }
        }
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], [t('nav.menu'), '/meniu']]));
        $sections = [];
        foreach ($cats as $c) {
            if ($c['kind'] !== 'food') {
                continue;
            }
            $items = [];
            foreach ($products[(int)$c['id']] ?? [] as $p) {
                $item = ['@type' => 'MenuItem', 'name' => $p['name'], 'offers' => ['@type' => 'Offer', 'price' => number_format((int)$p['price_cents'] / 100, 2, '.', ''), 'priceCurrency' => 'RON']];
                if ($p['ingredients']) {
                    $item['description'] = $p['ingredients'];
                }
                $items[] = $item;
            }
            $sections[] = ['@type' => 'MenuSection', 'name' => $c['name'], 'hasMenuItem' => $items];
        }
        Seo::addSchema(['@type' => 'Menu', 'name' => 'Meniu FUMURI', 'url' => abs_url('/meniu'), 'hasMenuSection' => $sections]);
        return $this->render('public/menu', [
            'cats' => $cats,
            'products' => $products,
            'orderable' => $orderable,
            'menuOn' => $menuOn,
            'seo' => [
                'title' => t('menu.seo_title'),
                'description' => t('menu.seo_description'),
                'path' => '/meniu',
                'image' => 'site/loaded-fries-selectie.jpg',
            ],
        ]);
    }

    public function product(Request $req): string
    {
        $p = Catalog::findBySlug((string)$req->params['slug']);
        if (!$p) {
            Response::notFound();
        }
        $open = Campaigns::openForProduct((int)$p['id']);
        $campaign = null;
        $wanted = (int)$req->get('c', 0) ?: Cart::campaignId();
        foreach ($open as $c) {
            if ((int)$c['id'] === $wanted) {
                $campaign = $c;
            }
        }
        $campaign ??= $open[0] ?? null;
        $seasonal = Catalog::isSeasonal($p);
        if ($seasonal && !$campaign) {
            // Preparat sezonier: are pagina doar cat timp face parte dintr-o campanie afisata pe site.
            foreach (Campaigns::visible() as $c) {
                if (Campaigns::hasProduct((int)$c['id'], (int)$p['id'])) {
                    $shown = $c;
                    break;
                }
            }
            if (empty($shown)) {
                Response::notFound();
            }
        }
        $canOrder = Catalog::sellable($p) && ($campaign || (!$seasonal && Catalog::menuOrderingEnabled()));
        $available = $canOrder ? Cart::available($p, $campaign && !Catalog::menuOrderingEnabled() ? (int)$campaign['id'] : ($campaign ? (int)$campaign['id'] : null)) : null;
        $inStock = $canOrder && ($available === null || $available > 0);
        $url = abs_url('/produs/' . $p['slug']);
        if (in_array($p['category_kind'] ?? 'food', ['food', Catalog::SEASONAL], true) && (int)$p['price_cents'] > 0) {
            Seo::addSchema(Seo::productSchema($p, $url, $inStock));
        }
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], [t('nav.menu'), '/meniu'], [$p['name'], '/produs/' . $p['slug']]]));
        $desc = (string)$p['seo_description'];
        if ($desc === '') {
            // Descriere automata: preparat + restaurant + oras, gramaj si pret, apoi descrierea sau ingredientele din fisa produsului.
            $facts = implode(', ', array_filter([
                Catalog::sizeLabel($p),
                (int)$p['price_cents'] > 0 ? money((int)$p['price_cents']) . ($p['unit_type'] === 'kg' ? ' / ' . Catalog::unitLabel($p) : '') : '',
            ]));
            $lead = t('product.seo_lead', ['name' => $p['name']]) . ($facts !== '' ? ' – ' . $facts : '') . '.';
            $text = trim(($p['short_description'] ? rtrim((string)$p['short_description'], '. ') . '. ' : '') . (string)$p['ingredients']);
            $room = 160 - mb_strlen($lead);
            $desc = $lead . ($text !== '' && $room >= 30 ? ' ' . excerpt($text, $room) : (!empty($p['category_name']) ? ' ' . $p['category_name'] . '.' : ''));
        }
        return $this->render('public/product', [
            'p' => $p,
            'groups' => Catalog::optionGroups((int)$p['id']),
            'allergens' => (int)$p['allergens_confirmed'] === 1 ? Catalog::allergens((int)$p['id']) : [],
            'campaign' => $campaign ?? ($shown ?? null),
            'canOrder' => $canOrder,
            'inStock' => $inStock,
            'available' => $available,
            'seo' => [
                'title' => $p['seo_title'] ?: $p['name'] . ' – ' . ($p['category_name'] ?? t('nav.menu')),
                'description' => $desc ?: $p['name'],
                'path' => '/produs/' . $p['slug'],
                'image' => $p['image'],
                'type' => 'product',
            ],
        ]);
    }
}
