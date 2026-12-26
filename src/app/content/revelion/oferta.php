<?php
/**
 * Oferta de Revelion, asa cum a fost transmisa de restaurant (decembrie 2026): raman toate preparatele
 * din oferta de Craciun (aceleasi preturi, la bucata si la kilogram - vezi ../craciun/oferta.php) si se
 * adauga trei garnituri, la 200 g / portie.
 *
 * Restaurantul a transmis doar denumirile, gramajul si preturile garniturilor: nu au descriere si nici
 * fotografie, iar alergenii raman neconfirmati pana ii completeaza restaurantul.
 */
return [
    'campaign' => 'platouri-revelion',
    // [slug, denumire, ordine]
    'category' => ['garnituri-sarbatori', 'Garnituri de sărbători', 340],
    'portion_grams' => 200,
    // [slug, denumire, pret in lei / portie]
    'sides' => [
        ['iahnie-de-fasole-in-stil-chicago', 'Iahnie de fasole în stil Chicago', 19],
        ['varza-calita-cu-bacon', 'Varză călită cu bacon', 19],
        ['piure-de-cartofi-cu-usturoi-copt-si-afumat', 'Piure de cartofi cu usturoi copt și afumat', 17],
    ],
    'review_note' => 'Garnitură adăugată din oferta de Revelion, fără fotografie și fără descriere. Completează-le din pagina produsului și confirmă alergenii.',
    // Produsele puse provizoriu in campanie la instalare (cu sau fara "Ciolan afumat", scos de actualizarea 1.9.0).
    'placeholder_lists' => [
        ['buffalo-chicken-wings', 'kentucky-combo', 'smoked-bbq-ribs-memphis', 'southern-combo'],
        ['buffalo-chicken-wings', 'ciolan-afumat', 'kentucky-combo', 'smoked-bbq-ribs-memphis', 'southern-combo'],
    ],
    // Textele campaniei care vorbeau despre platouri: [text instalat initial, text nou]
    'campaign_texts' => [
        'hero_subtitle' => [
            'Platouri FUMURI pentru petrecerea de Revelion: afumături, garnituri și sosuri, gata de servit. Precomandă online și ridici la ora aleasă de tine.',
            'Vită, porc, pasăre și pește, gătite la fum în afumătoarea FUMURI, plus garnituri pentru masa de Revelion. Precomandă online și ridici la ora aleasă de tine.',
        ],
        'intro_title' => [
            'Petrecerea ta, platourile noastre',
            'Petrecerea ta, preparatele noastre',
        ],
        'intro_text' => [
            'Alege platourile, adaugă garnituri și sosuri, apoi stabilește ziua și ora de ridicare. De restul ne ocupăm noi.',
            'Alege preparatele, adaugă garniturile, apoi stabilește ziua și ora de ridicare. De restul ne ocupăm noi.',
        ],
        'seo_title' => [
            'Platouri de Revelion în Târgu Mureș – precomandă online',
            'Preparate de Revelion în Târgu Mureș – precomandă online',
        ],
        'seo_description' => [
            'Platouri de Revelion cu afumături FUMURI. Precomandă online, alegi ziua și ora de ridicare din centrul Târgu Mureșului.',
            'Preparate de Revelion gătite la fum, în afumătoarea FUMURI: vită, porc, pasăre și pește, plus garnituri. Precomandă online și ridici din centrul Târgu Mureșului.',
        ],
    ],
];
