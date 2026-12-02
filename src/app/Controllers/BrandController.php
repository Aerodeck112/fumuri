<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\App;
use Fumuri\Core\I18n;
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
        $lang = ['ro' => 'ro-RO', 'en' => 'en', 'hu' => 'hu-HU'][I18n::locale()] ?? 'ro-RO';
        Seo::addSchema(['@type' => 'Article', 'headline' => $headline, 'description' => $description, 'url' => abs_url($path), 'inLanguage' => $lang,
            'image' => App::origin() . upload_url($image), 'author' => ['@type' => 'Organization', 'name' => 'FUMURI'], 'publisher' => ['@id' => App::origin() . base_path() . '/#restaurant']]);
    }

    /** Titlul, descrierea si (pentru articole) titlul de articol, in limba curenta; ce lipseste vine din romana. */
    private function seoTexts(string $key): array
    {
        static $all = null;
        $all ??= (array)require App::root('app/content/brand-seo.php');
        return ($all[$key][I18n::locale()] ?? []) + ($all[$key][I18n::DEFAULT] ?? []);
    }

    /** Vederea paginii in limba curenta, daca exista (brand/<nume>.<limba>.php); altfel cea in romana. */
    private function localView(string $name): string
    {
        $loc = I18n::locale();
        return $loc !== I18n::DEFAULT && is_file(App::root('app/views/public/brand/' . $name . '.' . $loc . '.php'))
            ? 'public/brand/' . $name . '.' . $loc
            : 'public/brand/' . $name;
    }

    /** Fisier de continut in limba curenta (app/content/<nume>.<limba>.php), cu varianta in romana ca rezerva. */
    private function localContent(string $name, string $default): array
    {
        $loc = I18n::locale();
        $file = App::root('app/content/' . $name . '.' . $loc . '.php');
        return (array)require (is_file($file) ? $file : App::root('app/content/' . $default));
    }

    public function atlas(Request $req): string
    {
        $this->guard('atlas');
        $seo = $this->seoTexts('atlas');
        $this->article($seo['headline'], $seo['description'], '/meat-atlas', 'site/afumaturi-blat.jpg');
        return $this->render('public/brand/atlas', [
            'cuts' => I18n::locale() === I18n::DEFAULT ? (array)require App::root('app/content/atlas.php') : $this->localContent('atlas', 'atlas.php'),
            'txt' => $this->localContent('atlas-page', 'atlas-page.ro.php') + (array)require App::root('app/content/atlas-page.ro.php'),
            'seo' => ['title' => $seo['title'], 'description' => $seo['description'], 'path' => '/meat-atlas', 'image' => 'site/afumaturi-blat.jpg'],
        ]);
    }

    public function smokeLab(Request $req): string
    {
        $this->guard('smokelab');
        $seo = $this->seoTexts('smokelab');
        $this->article($seo['headline'], $seo['description'], '/smoke-lab', 'site/smoker-coaste.jpg');
        return $this->render($this->localView('smoke-lab'), [
            'seo' => ['title' => $seo['title'], 'description' => $seo['description'], 'path' => '/smoke-lab', 'image' => 'site/smoker-coaste.jpg'],
        ]);
    }

    public function restaurant(Request $req): string
    {
        $this->guard('restaurant');
        $seo = $this->seoTexts('restaurant');
        Seo::addSchema(Seo::restaurantSchema());
        return $this->render($this->localView('restaurant'), [
            'seo' => ['title' => $seo['title'], 'description' => $seo['description'], 'path' => '/restaurant', 'image' => 'site/terasa-seara.jpg'],
        ]);
    }

    public function wheels(Request $req): string
    {
        $this->guard('wheels');
        $seo = $this->seoTexts('wheels');
        return $this->render($this->localView('wheels'), [
            'seo' => ['title' => $seo['title'], 'description' => $seo['description'], 'path' => '/on-wheels', 'image' => 'site/food-truck.jpg'],
        ]);
    }
}
