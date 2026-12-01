<?php
/** Teste pentru paginile de brand (v1.3.0). Inclus de tests/run.php. */
declare(strict_types=1);

$section('17. Meat Atlas și pagini de brand', static function () {
    resetLimits();
    $c = new Client();
    foreach (['/meat-atlas' => 'Antricot', '/smoke-lab' => 'Inelul de fum', '/restaurant' => 'Barul', '/on-wheels' => 'rulota'] as $u => $needle) {
        $r = $c->get($u);
        T::ok($r['code'] === 200 && str_contains($r['body'], $needle) && !preg_match('/Fatal error|Warning<\/b>|Notice<\/b>/', $r['body']), "Pagina $u se încarcă și are conținutul așteptat");
    }
    $atlas = $c->get('/meat-atlas')['body'];
    $cuts = require SITE . '/app/content/atlas.php';
    $svg = substr_count($atlas, 'class="atlas__cut');
    $panels = substr_count($atlas, 'data-cut-panel=');
    T::ok(count($cuts) === 13 && $svg === 13 && $panels === 13, 'Atlasul are 13 bucăți, fiecare cu zonă în ilustrație și fișă proprie', "$svg zone, $panels fișe");
    $complete = true;
    foreach ($cuts as $id => $cut) {
        foreach (['name', 'intl', 'where', 'character', 'cook', 'method'] as $k) {
            $complete = $complete && !empty($cut[$k]);
        }
        $complete = $complete && str_contains($atlas, 'href="#' . $id . '"') && str_contains($atlas, 'id="' . $id . '"');
    }
    T::ok($complete, 'Fiecare bucată are denumire, echivalent internațional, localizare, caracter și mod de gătire; zonele duc la fișele lor');
    T::ok((bool)preg_match('/aria-label="\d+\. Antricot \(rib, ribeye\)"/', $atlas) && str_contains($atlas, 'role="group"'), 'Ilustrația este accesibilă (zone cu etichete, navigabile din tastatură)');
    T::ok(str_contains($atlas, '"@type":"Article"') && str_contains($atlas, '<link rel="canonical"') && str_contains($c->get('/sitemap.xml')['body'], '/meat-atlas</loc>'), 'Atlasul are date structurate, URL canonic și apare în sitemap');
    T::ok(str_contains($c->get('/')['body'], '/meat-atlas') && str_contains($c->get('/')['body'], '/smoke-lab'), 'Paginile de brand sunt legate din meniu și din subsol');
    $a = new Client();
    $a->login();
    $a->adminPost('/control/continut/brand', ['atlas' => '1', 'smokelab' => '0', 'restaurant' => '1', 'wheels' => '0'], '/control/continut');
    T::ok($c->get('/smoke-lab')['code'] === 404 && $c->get('/on-wheels')['code'] === 404 && $c->get('/meat-atlas')['code'] === 200 && !str_contains($c->get('/sitemap.xml')['body'], '/smoke-lab'), 'Paginile dezactivate din administrare dispar de pe site și din sitemap');
    $a->adminPost('/control/continut/brand', ['atlas' => '1', 'smokelab' => '1', 'restaurant' => '1', 'wheels' => '1'], '/control/continut');
    T::eq($c->get('/smoke-lab')['code'], 200, 'Reactivarea le face din nou publice');
});
