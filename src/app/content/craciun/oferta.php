<?php
/**
 * Oferta "Preparate de Crăciun | FUMURI", asa cum a fost transmisa de restaurant (decembrie 2026):
 * denumirile, preturile, unitatile de vanzare si descrierile sunt cele din document, nemodificate.
 * Fotografiile sunt in acelasi director (<slug>.jpg) si ajung in biblioteca media la instalare.
 *
 * Documentul nu precizeaza cantitatea minima pentru preparatele vandute la kilogram: pornim de la
 * 0,5 kg, in pasi de 0,5 kg (se schimba din Produse -> Cantitati). Alergenii nu sunt precizati,
 * asa ca raman neconfirmati pana ii completeaza restaurantul.
 */
return [
    // slug => [denumire, ordine]
    'categories' => [
        'craciun-vita' => ['Vită', 300],
        'craciun-porc' => ['Porc', 310],
        'craciun-pasare' => ['Pasăre', 320],
        'craciun-peste' => ['Pește', 330],
    ],
    'kg' => ['min_qty' => 0.5, 'qty_step' => 0.5],
    // [categorie, slug, denumire, unitate, pret in lei, descriere, text alternativ fotografie, alergeni cunoscuti]
    'products' => [
        ['craciun-vita', 'antricot-de-vita-cu-os', 'Antricot de vită cu os', 'kg', 199, 'Friptură de vită gătită pe os, cu felii suculente și o aromă ușoară de fum.', 'Antricot de vită cu os, feliat', []],
        ['craciun-vita', 'brisket', 'Brisket (piept de vită afumat)', 'kg', 219, 'Piept de vită afumat ore întregi, cu o crustă de condimente la exterior și carne fragedă la interior.', 'Brisket: piept de vită afumat, feliat', []],
        ['craciun-vita', 'obrajori-de-vita', 'Obrăjori de vită', 'kg', 239, 'Gătiți încet, până când carnea devine atât de fragedă încât se desface cu furculița.', 'Obrăjori de vită afumați, feliați', []],
        ['craciun-vita', 'thors-hammer', 'Thor\'s Hammer (ciolan de vită, aprox. 1,8 kg)', 'bucata', 399, 'Ciolan de vită cu os lung, gătit la fum până când carnea se desprinde ușor. Se servește întreg, în mijlocul mesei, pentru a fi împărțit.', 'Thor\'s Hammer: ciolan de vită cu os lung, gătit la fum', []],
        ['craciun-porc', 'ciolan-de-porc', 'Ciolan de porc', 'bucata', 89, 'Ciolan gătit întreg la fum, cu carne fragedă până lângă os.', 'Ciolan de porc gătit întreg la fum', []],
        ['craciun-porc', 'coaste-de-porc-bbq', 'Coaste de porc BBQ', 'kg', 129, 'Coaste cărnoase, afumate lent în stil american, rumenite la exterior și suculente la interior.', 'Coaste de porc BBQ afumate', []],
        ['craciun-porc', 'porchetta', 'Porchetta (ruladă de porc)', 'kg', 150, 'Ruladă de porc în stil italian, cu condimente între straturi și o aromă ușoară de fum.', 'Porchetta: ruladă de porc gătită la fum', []],
        ['craciun-porc', 'ceafa-de-porc', 'Ceafă de porc', 'kg', 129, 'Ceafă gătită încet, cu margini rumenite și carne suculentă. Se servește în felii groase, ca o friptură de sărbători.', 'Ceafă de porc gătită la fum, feliată', []],
        ['craciun-pasare', 'pulpa-de-curcan', 'Pulpă de curcan', 'bucata', 75, 'Pulpă de curcan gătită pe os, la fum, cu carne fragedă și suculentă.', 'Pulpă de curcan gătită la fum', []],
        ['craciun-pasare', 'pui-intreg', 'Pui întreg (aprox. 1 kg)', 'bucata', 69, 'Pui cu piele rumenită, piept suculent și pulpe fragede, de porționat la masa de familie.', 'Pui întreg gătit la fum', []],
        ['craciun-peste', 'dorada', 'Doradă (400–600 g)', 'bucata', 54, 'Doradă gătită întreagă la fum, cu carne albă, fină și gust delicat.', 'Doradă întreagă gătită la fum', ['peste']],
        ['craciun-peste', 'pastrav', 'Păstrăv (300–400 g)', 'bucata', 34, 'Păstrăv întreg, cu carne care se desprinde ușor de pe oase și o aromă discretă de fum.', 'Păstrăv întreg gătit la fum', ['peste']],
        ['craciun-peste', 'somon', 'Somon', 'kg', 219, 'Somon gătit la fum, cu carne suculentă care se desface ușor în bucăți mari.', 'Somon gătit la fum', ['peste']],
    ],
    // Campania de Craciun instalata odata cu site-ul: produsele puse provizoriu in ea.
    'placeholder_products' => ['buffalo-chicken-wings', 'ciolan-afumat', 'kentucky-combo', 'smoked-bbq-ribs-memphis', 'southern-combo'],
    // Textele campaniei care vorbeau despre platouri: [text instalat initial, text nou]
    'campaign_texts' => [
        'hero_subtitle' => [
            'Platouri și afumături FUMURI, pregătite la smoker și gata de pus în mijlocul mesei. Precomandă online și ridici la ora aleasă de tine.',
            'Vită, porc, pasăre și pește, gătite la fum în afumătoarea FUMURI și gata de pus în mijlocul mesei. Precomandă online și ridici la ora aleasă de tine.',
        ],
        'intro_text' => [
            'Carnea stă la fum cu multe ore înainte să ajungă la tine. Tu doar alegi platourile, ziua și ora de ridicare.',
            'Toate preparatele sunt gătite la fum, în afumătoarea FUMURI. Tu doar alegi ce pui pe masă, ziua și ora de ridicare.',
        ],
        'seo_title' => [
            'Platouri de Crăciun în Târgu Mureș – precomandă online',
            'Preparate de Crăciun în Târgu Mureș – precomandă online',
        ],
        'seo_description' => [
            'Platouri de Crăciun cu afumături FUMURI: coaste, pulled pork, aripioare și garnituri. Precomandă online și ridici din centrul Târgu Mureșului.',
            'Preparate de Crăciun gătite la fum, în afumătoarea FUMURI: brisket, antricot de vită, coaste de porc, porchetta, curcan, pui, doradă, păstrăv și somon. Precomandă online și ridici din centrul Târgu Mureșului.',
        ],
    ],
];
