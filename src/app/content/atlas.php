<?php
/**
 * FUMURI Meat Atlas - bucatile de vita: unde se afla, ce caracter au si cum se gatesc.
 * Denumirile urmeaza transarea romaneasca, cu echivalentul international intre paranteze.
 * Temperaturile sunt temperaturi interne masurate cu sonda; timpii de afumare sunt orientativi.
 * Cheile: name, intl, where, character, cook, smoke (null = nu se preteaza la afumare lenta), method.
 */
return [
    'obraz' => [
        'name' => 'Obraz', 'intl' => 'beef cheek', 'method' => 'Gătire lentă',
        'where' => 'Mușchiul masticator, de pe partea laterală a capului.',
        'character' => 'Unul dintre cei mai munciți mușchi ai animalului: fibră densă și foarte mult colagen. Crud este tare; gătit lent devine mătăsos și intens la gust.',
        'cook' => 'Înăbușit sau gătit lent în lichid, 3–4 ore, până când se desface cu furculița. Bază clasică pentru barbacoa și tacos.',
        'smoke' => 'Afumat 2–3 ore la 110–120 °C, apoi învelit cu puțin lichid până la 93–96 °C în interior.',
    ],
    'gat' => [
        'name' => 'Gât', 'intl' => 'neck', 'method' => 'Gătire lentă',
        'where' => 'Între cap și greabăn.',
        'character' => 'Carne gustoasă, cu multe straturi de țesut conjunctiv, de la un mușchi care susține permanent capul.',
        'cook' => 'Tocături, supe, ciorbe și tocane lungi. Nu este o bucată pentru friptură rapidă.',
        'smoke' => 'Se poate afuma lent și desface ca pulled beef, la fel ca ceafa: 93–96 °C în interior.',
    ],
    'ceafa' => [
        'name' => 'Ceafă și spată', 'intl' => 'chuck, shoulder', 'method' => 'Afumare lentă',
        'where' => 'Partea de sus a sfertului din față: greabănul și umărul.',
        'character' => 'Marmorare bună, multe grupe de mușchi și mult colagen. Raportul dintre carne și grăsime o face bucata de bază pentru burgeri.',
        'cook' => 'Tocată pentru burgeri (în jur de 20% grăsime), înăbușită sau gătită lent. Din capătul dinspre antricot se taie chuck eye, o friptură bună la preț mic.',
        'smoke' => 'Chuck roast afumat la 110–125 °C, 6–8 ore, până la 93–96 °C: se desface în fâșii, ca pulled beef.',
    ],
    'antricot' => [
        'name' => 'Antricot', 'intl' => 'rib, ribeye', 'method' => 'Grătar la foc iute',
        'where' => 'Spinarea, în dreptul coastelor, între ceafă și vrăbioară.',
        'character' => 'Cea mai marmorată friptură. „Ochiul” de mușchi este înconjurat de capac (spinalis), partea cea mai fragedă și mai gustoasă. Cu os lung se numește tomahawk.',
        'cook' => 'Grătar sau tigaie foarte încinsă. Mediu-rar: 54–57 °C în interior, apoi 5–10 minute de odihnă.',
        'smoke' => 'Întreg (prime rib): afumat ușor la 110–120 °C până la 50–52 °C, apoi rumenit scurt la foc iute (reverse sear).',
    ],
    'vrabioara' => [
        'name' => 'Vrăbioară', 'intl' => 'striploin, sirloin', 'method' => 'Grătar la foc iute',
        'where' => 'Spinarea, în zona lombară, după ultimele coaste.',
        'character' => 'Fibră fină, gust curat de vită și o margine de grăsime pe exterior. Mai slabă decât antricotul. Cu os și mușchi file pe cealaltă parte devine T-bone sau porterhouse.',
        'cook' => 'Grătar sau tigaie, 54–57 °C în interior pentru mediu-rar. Grăsimea de pe margine se rumenește prima, ținând friptura pe cant.',
        'smoke' => 'Reverse sear: afumare scurtă la temperatură mică, apoi crustă la foc iute.',
    ],
    'muschi' => [
        'name' => 'Mușchi file', 'intl' => 'tenderloin', 'method' => 'Gătire scurtă',
        'where' => 'Sub vrăbioară, în interiorul carcasei, de-a lungul coloanei.',
        'character' => 'Cel mai fraged mușchi, pentru că aproape nu lucrează. Foarte slab, cu gust delicat. Din centru se taie chateaubriand, din capătul subțire filet mignon.',
        'cook' => 'Gătire scurtă la foc iute sau la cuptor, 52–55 °C în interior. Fiind slab, se usucă repede dacă trece de mediu.',
        'smoke' => null,
    ],
    'chilota' => [
        'name' => 'Chilotă și rumstec', 'intl' => 'rump, top sirloin, picanha', 'method' => 'Grătar și frigăruie',
        'where' => 'Șoldul, între vrăbioară și pulpă.',
        'character' => 'Carne cu gust puternic și fibră ceva mai fermă. Capacul de șold, cu stratul lui gros de grăsime, este picanha. Din partea de jos vine tri-tip.',
        'cook' => 'Picanha pe frigăruie sau friptură groasă la grătar, 54–57 °C. Întotdeauna tăiată perpendicular pe fibră.',
        'smoke' => 'Tri-tip și picanha merg foarte bine cu reverse sear: afumare până la 50 °C, apoi foc iute.',
    ],
    'pulpa' => [
        'name' => 'Pulpă', 'intl' => 'round', 'method' => 'Cuptor și feliere subțire',
        'where' => 'Piciorul din spate, deasupra rasolului.',
        'character' => 'Mușchi mari și slabi, cu puțină grăsime și fibră lungă. Gust bun, dar se întărește dacă este gătită prea mult.',
        'cook' => 'Friptură la cuptor servită roz și tăiată subțire, șnițele, carpaccio, tartar, pastramă și carne uscată.',
        'smoke' => 'Afumată la 110–120 °C doar până la 55–57 °C și feliată foarte subțire, ca roast beef. Nu se duce la temperaturi de pulled beef.',
    ],
    'piept' => [
        'name' => 'Piept', 'intl' => 'brisket', 'method' => 'Afumare lentă',
        'where' => 'Partea de jos a pieptului, între picioarele din față.',
        'character' => 'Doi mușchi suprapuși: partea plată (flat), slabă, și vârful (point), gras și marmorat. Susține o mare parte din greutatea animalului, deci are foarte mult colagen.',
        'cook' => 'Fiert sau înăbușit îndelung; sărat și condimentat devine pastramă sau corned beef.',
        'smoke' => 'Bucata-emblemă a BBQ-ului texan: 107–121 °C, 10–14 ore, până când sonda intră ca în unt, la 90–96 °C. Odihnă de cel puțin o oră înainte de feliere, perpendicular pe fibră.',
    ],
    'coaste' => [
        'name' => 'Coaste', 'intl' => 'short ribs, plate', 'method' => 'Afumare lentă',
        'where' => 'Sub antricot, pe partea de jos a cutiei toracice.',
        'character' => 'Carne groasă pe os, cu multă grăsime intramusculară și colagen. Gust foarte intens. De aici vine și skirt, fâșia subțire folosită la fajitas.',
        'cook' => 'Înăbușite în vin sau bere, 3–4 ore. Skirt: foarte scurt, la foc foarte iute, tăiat perpendicular pe fibră.',
        'smoke' => 'Beef short ribs: 120–135 °C, 6–8 ore, până la 93–96 °C. Carnea se strânge pe os și se desprinde ușor.',
    ],
    'fleica' => [
        'name' => 'Fleică', 'intl' => 'flank, bavette', 'method' => 'Grătar la foc iute',
        'where' => 'Abdomenul, sub vrăbioară, în spatele coastelor.',
        'character' => 'Mușchi plat, slab, cu fibră lungă și foarte vizibilă. Gust pronunțat de vită. Ține bine marinadele.',
        'cook' => 'Marinată și friptă scurt la foc foarte iute, cel mult mediu (55–57 °C). Feliată subțire, perpendicular pe fibră, altfel rămâne ațoasă.',
        'smoke' => null,
    ],
    'rasol' => [
        'name' => 'Rasol', 'intl' => 'shank', 'method' => 'Gătire lentă',
        'where' => 'Partea de jos a picioarelor, din față și din spate.',
        'character' => 'Mușchi foarte lucrat, plin de tendoane, în jurul unui os cu măduvă. Colagenul topit dă supei corp și sosurilor luciu.',
        'cook' => 'Fiert pentru supă și rasol, sau înăbușit 3–4 ore (osso buco), până se desprinde de pe os.',
        'smoke' => 'Întreg, pe os („thor\'s hammer”): afumat 3–4 ore, apoi înăbușit acoperit până la 95–98 °C.',
    ],
    'coada' => [
        'name' => 'Coadă', 'intl' => 'oxtail', 'method' => 'Gătire lentă',
        'where' => 'Vertebrele cozii, tăiate în segmente.',
        'character' => 'Puțină carne, mult os și foarte multă gelatină. Dă cele mai consistente sosuri și supe.',
        'cook' => 'Tocană sau supă, minimum 3–4 ore la foc mic, până când carnea cade de pe os.',
        'smoke' => 'Câteva ore de fum înainte de înăbușire adaugă profunzime sosului.',
    ],
];
