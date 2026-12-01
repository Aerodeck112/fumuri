<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Core\Settings;
use Fumuri\Services\Seo;

/** Pagini de brand: Meat Atlas, Smoke Lab, Restaurant, On Wheels. */
final class BrandController extends Controller
{
    public const PAGES = [
        'atlas' => ['/meat-atlas', 'Meat Atlas'],
        'smokelab' => ['/smoke-lab', 'Smoke Lab'],
        'restaurant' => ['/restaurant', 'Restaurant'],
        'wheels' => ['/on-wheels', 'On Wheels'],
    ];

    public static function on(string $key): bool
    {
        return Settings::bool('brand.' . $key, true);
    }

    private function guard(string $key): void
    {
        if (!self::on($key)) {
            Response::notFound();
        }
        Seo::addSchema(Seo::breadcrumbs([[t('nav.home'), '/'], ['FUMURI ' . self::PAGES[$key][1], self::PAGES[$key][0]]]));
    }

    private function article(string $headline, string $description, string $path, string $image): void
    {
        Seo::addSchema(['@type' => 'Article', 'headline' => $headline, 'description' => $description, 'url' => abs_url($path), 'inLanguage' => 'ro-RO',
            'image' => App::origin() . upload_url($image), 'author' => ['@type' => 'Organization', 'name' => 'FUMURI'], 'publisher' => ['@id' => App::origin() . base_path() . '/#restaurant']]);
    }

    public function atlas(Request $req): string
    {
        $this->guard('atlas');
        $desc = 'Atlasul bucăților de vită: unde se află fiecare, ce caracter are și cum se gătește – la grătar, la cuptor sau lent, la smoker. Cu temperaturi interne.';
        $this->article('FUMURI Meat Atlas – bucățile de vită și cum se gătesc', $desc, '/meat-atlas', 'site/afumaturi-blat.jpg');
        return $this->render('public/brand/atlas', [
            'cuts' => require App::root('app/content/atlas.php'),
            'seo' => ['title' => 'Meat Atlas – bucățile de vită, de la antricot la brisket', 'description' => $desc, 'path' => '/meat-atlas', 'image' => 'site/afumaturi-blat.jpg'],
        ]);
    }

    public function smokeLab(Request $req): string
    {
        $this->guard('smokelab');
        $desc = 'Cum funcționează afumarea lentă: lemn, temperatură, „stall”, crustă, inel de fum și odihnă. Cu temperaturile interne pentru brisket, coaste, pulled pork și pui.';
        $this->article('FUMURI Smoke Lab – știința din spatele afumării lente', $desc, '/smoke-lab', 'site/smoker-coaste.jpg');
        return $this->render('public/brand/smoke-lab', [
            'seo' => ['title' => 'Smoke Lab – cum funcționează afumarea lentă (low & slow)', 'description' => $desc, 'path' => '/smoke-lab', 'image' => 'site/smoker-coaste.jpg'],
        ]);
    }

    public function restaurant(Request $req): string
    {
        $this->guard('restaurant');
        Seo::addSchema(Seo::restaurantSchema());
        return $this->render('public/brand/restaurant', [
            'seo' => ['title' => 'Restaurant BBQ în centrul Târgu Mureșului', 'description' => 'FUMURI este un BBQ bar cu suflet american în centrul Târgu Mureșului: carne afumată la smoker, burgeri, loaded fries, bar cu cocktailuri și terasă.', 'path' => '/restaurant', 'image' => 'site/terasa-seara.jpg'],
        ]);
    }

    public function wheels(Request $req): string
    {
        $this->guard('wheels');
        return $this->render('public/brand/wheels', [
            'seo' => ['title' => 'FUMURI on Wheels – food truck BBQ Târgu Mureș', 'description' => 'FUMURI on Wheels: rulota care duce carnea afumată și loaded fries la festivaluri și evenimente. Scrie-ne pentru evenimentul tău.', 'path' => '/on-wheels', 'image' => 'site/food-truck.jpg'],
        ]);
    }
}
