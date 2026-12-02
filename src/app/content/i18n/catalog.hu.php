<?php
/**
 * FUMURI - traducerile implicite in maghiara pentru catalogul initial
 * (categorii, produse, optiuni, campanii, texte alternative ale fotografiilor).
 * Chei: categorii / produse / campanii dupa slug, optiuni dupa numele in romana, fotografii dupa cale.
 * Un camp care lipseste ramane ca in romana (nume proprii: Southern Combo, Mojito etc.).
 * Listele de ingrediente pastreaza ordinea, cantitatile si unitatile din textul sursa.
 */
$faq = json_encode([
    ['q' => 'Hogyan adhatok le előrendelést?', 'a' => 'Kiválasztod a termékeket, a kosárba teszed őket, majd megadod az átvétel napját és idősávját. A visszaigazolást e-mailben kapod meg, amint a rendelést rögzítettük.'],
    ['q' => 'Kell fiókot létrehoznom?', 'a' => 'Nem. Vendégként rendelsz, csak a nevedet, a telefonszámodat és az e-mail-címedet kérjük.'],
    ['q' => 'Módosíthatom vagy lemondhatom a rendelést?', 'a' => 'Hívj minket minél hamarabb a honlapon feltüntetett telefonszámon. A részletes feltételeket a „Lemondás és visszatérítés” oldalon találod.'],
    ['q' => 'Mit tegyek, ha allergiás vagyok?', 'a' => 'Nézd meg az egyes termékek összetevőinek listáját és az „Allergének” oldalt. Ha bármi nem világos, hívj minket rendelés előtt.'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

return [
    'category' => [
        'platouri' => ['name' => 'Tálak', 'description' => 'FUMURI tálak megosztásra: füstölt húsok, köretek és házi készítésű szószok.'],
        'burgers-sandwiches-si-co' => ['note' => '+ hasábburgonya — 11 lej'],
        'aperitive' => ['name' => 'Előételek'],
        'garnituri' => ['name' => 'Köretek'],
        'sosuri' => ['name' => 'Szószok'],
        'desert' => ['name' => 'Desszert'],
        'racoritoare' => ['name' => 'Üdítők'],
        'cafea' => ['name' => 'Kávé', 'note' => 'Növényi tej — 3 lej. Szirup (vanília, karamell, mandula) — 3 lej.'],
        'bauturi-calde' => ['name' => 'Forró italok'],
        'limonade' => ['name' => 'Limonádék'],
        'bere' => ['name' => 'Sör'],
        'bere-draft' => ['name' => 'Csapolt sör'],
    ],

    'product' => [
        // Platouri
        'southern-combo' => [
            'short_description' => 'A ház tála két személyre: pulled pork, füstölt oldalas, csirkeszárny, mac & cheese és köretek.',
            'ingredients' => 'Cheesy Pulled Pork 410 g, Smoked BBQ Ribs 400 g, Buffalo Hot Wings 320 g, Garlic Fries hasábburgonya 200 g, Mac & Cheese 340 g, Coleslaw saláta 180 g, Fumuri szósz 80 g, BBQ szósz 80 g',
        ],
        'kentucky-combo' => ['ingredients' => 'Buffalo Hot Wings 120 g, ropogós csirkecomb 150 g, hasábburgonya 180 g, Green Garlic szósz 50 g, Fumuri szósz'],
        // Mains
        'smoked-bbq-ribs-memphis' => [
            'short_description' => 'Lassan füstölt sertésoldalas Memphis módra, hasábburgonyával és coleslaw salátával.',
            'ingredients' => 'Sertésoldalas 400 g, friss burgonyából sült hasábburgonya fokhagymaszósszal 200 g, coleslaw saláta 100 g, BBQ szósz 20 g, Fumuri fűszerkeverék 10 g',
        ],
        'buffalo-chicken-wings' => ['ingredients' => 'Csirkeszárny 300 g, Buffalo szósz, Velvet White szósz'],
        'mediterranean-octopus' => ['ingredients' => 'Polip 200 g, burgonya spenóttal, olívabogyóval és kapribogyóval 230 g, romesco szósz 50 g, citrom'],
        'chicken-parmigiana' => ['ingredients' => 'Ropogós csirkecomb 200 g, fokhagymás hasábburgonya 180 g, paradicsomszósz 120 g, mozzarella 80 g, parmezán 20 g'],
        'creveti-saganaki' => ['name' => 'Garnélarák Saganaki', 'ingredients' => 'Garnélarák 180 g, Saganaki paradicsomszósz 180 g, feta 70 g, görög pita 100 g'],
        'caracatita-saganaki' => ['name' => 'Polip Saganaki', 'ingredients' => 'Polip 200 g, saganaki szósz 180 g, feta 70 g, görög pita 100 g'],
        // Burgers, Sandwiches & Co.
        'pulled-pork-tennessee' => ['ingredients' => 'Pulled pork 150 g, coleslaw saláta 100 g, glazúrozott zsemle 80 g, savanyú uborka 20 g, BBQ szósz 20 g'],
        'cheesy-pulled-pork' => ['ingredients' => 'Pulled pork 150 g, coleslaw saláta 100 g, glazúrozott zsemle 80 g, cheddar szósz 40 g, savanyú uborka 20 g, BBQ szósz 20 g'],
        'sweet-si-heat-pulled-pork' => ['ingredients' => 'Pulled pork 150 g, coleslaw saláta 100 g, glazúrozott zsemle 80 g, savanyú uborka 20 g, BBQ szósz 20 g, ropogós hagyma 20 g, jalapeño 10 g'],
        'sweet-smoke' => ['ingredients' => 'Darált hús 160 g, zsemle 80 g, cheddar 20 g, BBQ szósz 20 g, Fumuri szósz 20 g, savanyú uborka 20 g, karamellizált hagyma 20 g, mustár 15 g'],
        'original-oklahoma-smash' => ['ingredients' => 'Darált hús 160 g, zsemle 80 g, fehér hagyma 40 g, cheddar 20 g, savanyú uborka 20 g, mustár 15 g'],
        'smash-and-pull' => ['ingredients' => 'Darált hús 80 g, zsemle 80 g, pulled pork 70 g, cheddar 20 g, savanyú uborka 20 g, karamellizált hagyma 20 g, titkos szósz 20 g, BBQ szósz 10 g'],
        'classic-burrito' => ['ingredients' => 'Chili con carne 100 g, tortillalap 60 g, pico de gallo 50 g, vörösbabkonzerv 50 g, mozzarella 40 g'],
        'quesabirria' => ['ingredients' => 'Pulled beef 120 g, tortillalap 60 g, mozzarella 60 g, pico de gallo 50 g, marhahús-consommé 120 g'],
        'kentucky-crispy' => ['ingredients' => 'Ropogós csirkecomb 150 g, coleslaw saláta 100 g, glazúrozott zsemle 80 g, cheddar szósz 40 g, Buffalo szósz 30 g, Velvet White szósz 20 g, savanyú uborka 20 g'],
        // Loaded Fries
        'csf-loaded-fries' => ['ingredients' => '200 g hasábburgonya, 80 g cheddar szósz, 40 g bacon, 20 g jalapeño'],
        'chili-cheese-fries' => ['ingredients' => '100 g chili con carne, 200 g hasábburgonya, 50 g Monterey Jack, 20 g Mexican Crema, 20 g Green Garlic szósz, 10 g jalapeño, 3 g Fumuri fűszerkeverék'],
        'octo-load' => ['ingredients' => 'Hasábburgonya 200 g, polip 100 g, Green Garlic szósz 40 g, Romesco szósz 40 g, újhagyma 10 g, citrom'],
        'pulled-pork-feast' => ['ingredients' => '200 g hasábburgonya, 80 g cheddar szósz, 70 g pulled pork, 40 g BBQ szósz, 20 g Green Garlic szósz'],
        'truffle-shrimp-noblesse-fries' => ['ingredients' => '200 g hasábburgonya, 108 g főtt garnélarák, 40 g Velvet White szósz, 20 g bacon, 20 g Green Garlic, 10 g szarvasgombapaszta, 3 g Fumuri fűszerkeverék'],
        'mad-cow-fries' => ['ingredients' => '200 g hasábburgonya, 70 g birria, 40 g Monterey Jack, 20 g Mexican Crema, 20 g jalapeño, 20 g Green Garlic, 3 g Fumuri fűszerkeverék'],
        'buffalo-kotkodak' => ['ingredients' => '150 g ropogós csirkecomb, 200 g hasábburgonya, 40 g Velvet White szósz, 20 g Buffalo szósz, 20 g Green Garlic, 3 g Fumuri fűszerkeverék'],
        'southern-style-kotkodak' => ['ingredients' => '150 g ropogós csirkecomb, 200 g hasábburgonya, 40 g Velvet White szósz, 40 g cheddar szósz, 20 g Green Garlic, 3 g Fumuri fűszerkeverék'],
        'texas-kotkodak' => ['ingredients' => '150 g ropogós csirkecomb, 200 g hasábburgonya, 40 g BBQ szósz, 40 g Velvet White szósz, 20 g Green Garlic szósz, 20 g bacon, 3 g Fumuri fűszerkeverék'],
        'transilvanene' => ['ingredients' => '200 g hasábburgonya, 100 g zsírban eltett hús, 40 g burduf túróból készült krém (erdélyi juhtúró), 40 g sült paprika, 20 g Green Garlic, 3 g Fumuri fűszerkeverék, újhagyma 10 g'],
        // Mac 'n' Cheese & Pasta
        'mac-clasic' => ['name' => 'Klasszikus', 'ingredients' => 'Cheddar szósz 200 g, főtt tészta 200 g, mozzarella 50 g'],
        'mac-smoky-pork' => ['ingredients' => 'Cheddar szósz 200 g, főtt tészta 200 g, pulled pork 70 g, mozzarella 40 g, BBQ szósz 40 g, ropogós hagyma 10 g'],
        'mac-mad-cow' => ['ingredients' => 'Cheddar szósz 200 g, tészta 200 g, birria 70 g, mozzarella 40 g, jalapeño 20 g'],
        'mac-truffle-shrimp-noblesse' => ['ingredients' => 'Cheddar szósz 200 g, garnélarák 90 g, tészta 200 g, mozzarella 50 g, szarvasgombapaszta 5 g'],
        'mac-kentucky' => ['ingredients' => 'Cheddar szósz 200 g, tészta 200 g, ropogós csirkecomb 150 g, mozzarella 50 g, Velvet White szósz 40 g'],
        'mac-texas-chicken' => ['ingredients' => 'Cheddar szósz 200 g, tészta 200 g, ropogós csirkecomb 150 g, mozzarella 50 g, BBQ szósz 40 g, bacon 20 g'],
        'mac-buffalo-chicken' => ['ingredients' => 'Cheddar szósz 200 g, tészta 200 g, ropogós csirkecomb 150 g, mozzarella 50 g, jalapeño 20 g, Buffalo szósz 20 g'],
        'mac-csf' => ['ingredients' => 'Cheddar szósz 200 g, tészta 200 g, mozzarella 50 g, bacon 40 g, jalapeño 20 g'],
        'little-sicily' => ['ingredients' => 'Spagetti 240 g, polip 120 g, szardella 15 g, kapribogyó 15 g, olívabogyó 40 g, paradicsom 180 g, fokhagyma 10 g'],
        'baked-ziti' => ['ingredients' => 'Spirál tészta 240 g, darált marhahús 100 g, paradicsomszósz 100 g, főzőtejszín 60 g, krémsajt 40 g, mozzarella 60 g, parmezán 30 g'],
        'spaghetti-a-o-p-cu-creveti' => ['name' => 'Spaghetti A.O.P. garnélarákkal', 'ingredients' => 'Spagetti 240 g, garnélarák 120 g, koktélparadicsom 60 g, fokhagyma, petrezselyem, peperoncino'],
        // Aperitive
        'onion-rings' => ['ingredients' => 'Hagyma 100 g, liszt 22 g, zsemlemorzsa 28 g, cheddar szósz 50 g'],
        'loaded-nachos' => ['ingredients' => 'Nachos 120 g, cheddar szósz 80 g, ropogós bacon 40 g, pico de gallo 50 g, újhagyma 10 g, jalapeño 20 g'],
        'chili-loaded-nachos' => ['ingredients' => 'Nachos 120 g, chili con carne 90 g, mozzarella 60 g, Mexican crema 40 g, jalapeño 20 g, újhagyma 10 g'],
        'jalapeno-poppers' => ['ingredients' => 'Krémsajttal töltött rántott jalapeño 180 g, ranch szósz 50 g'],
        'seafood-skillet' => ['ingredients' => 'Burgonya 150 g, polip 100 g, garnélarák 100 g, citrom, fokhagyma, petrezselyem'],
        'salata-cobb' => ['name' => 'Cobb saláta', 'ingredients' => 'Csirkemell 120 g, salátamix 100 g, ropogós bacon 40 g, főtt tojás 50 g, koktélparadicsom 60 g, avokádó 60 g, cheddar 30 g, ranch öntet 50 g'],
        // Breakfast
        'breakfast-burrito' => ['ingredients' => 'Tortillalap 80 g, tojás 100 g, bacon 60 g, vörösbab 60 g, cheddar 40 g, pico de gallo 40 g, mexican crema 30 g, hasábburgonya 100 g'],
        'bbq-omelette' => ['ingredients' => 'Tojás 100 g, bacon 60 g, cheddar 50 g, pirítós 120 g, BBQ szósz 30 g'],
        'huevos-rancheros' => ['ingredients' => 'Paradicsomszósz 220 g, tojás 100 g, avokádó 60 g, feta 25 g, pirítós 120 g'],
        'huevos-con-carne' => ['ingredients' => 'Chili con carne 250 g, tojás 100 g, savanyított jalapeño 20 g, mexican crema 30 g, pirítós 120 g'],
        'american-breakfast' => ['ingredients' => 'Tojás 100 g, bacon 80 g, pirítós 120 g, paprika 50 g, gomba 50 g'],
        // Garnituri
        'cartofi-prajiti' => ['name' => 'Hasábburgonya', 'ingredients' => 'Friss burgonya 180 g, Green Garlic 20 g, Fumuri fűszerkeverék 5 g'],
        'truffle-parmesan-fries' => ['ingredients' => 'Burgonya 200 g, Green Garlic 20 g, parmezán 20 g, Fumuri fűszerkeverék 5 g, szarvasgombakrém 5 g'],
        'mac-and-cheese-garnitura' => ['ingredients' => 'Tészta 140 g, cheddar szósz 150 g, mozzarella 30 g'],
        'salata-coleslaw' => ['name' => 'Coleslaw saláta'],
        'salata-de-castraveti-murati-cu-ceapa-murata' => ['name' => 'Savanyú uborkasaláta savanyított hagymával'],
        'salata-verde-cu-rosii-cherry-si-dressing-de-otet-balsamic' => ['name' => 'Zöldsaláta koktélparadicsommal és balzsamecetes öntettel'],
        'onion-rings-garnitura' => ['ingredients' => 'Rántott hagymakarikák 130 g'],
        // Sosuri
        'sos-bbq-memphis' => ['name' => 'Memphis BBQ szósz'],
        'sos-romesco-ardei-copt' => ['name' => 'Romesco szósz (sült paprika)'],
        'sos-green-garlic' => ['name' => 'Green Garlic szósz'],
        'sos-velvet-white' => ['name' => 'Velvet White szósz'],
        'sos-irish-cheddar' => ['name' => 'Irish Cheddar szósz'],
        'sos-fumuri' => ['name' => 'Fumuri szósz'],
        'sos-buffalo' => ['name' => 'Buffalo szósz'],
        'sos-secret' => ['name' => 'Titkos szósz'],
        'sos-ranch' => ['name' => 'Ranch szósz'],
        // Desert
        'banana-split' => ['ingredients' => 'Banán, vanília-, csokoládé- és eperfagylalt, tejszínhab, csokoládészósz'],
        'fumuri-delight' => ['ingredients' => 'Választható milkshake (vanília, csokoládé vagy snickers) tejszínhabbal, waffle, kit kat, topping'],
        'brownie-cu-inghetata-de-vanilie' => ['name' => 'Brownie vaníliafagylalttal'],
        // Racoritoare
        'apa-plata-minerala' => ['name' => 'Szénsavmentes / szénsavas ásványvíz'],
        'apa-plata-minerala-750-ml' => ['name' => 'Szénsavmentes / szénsavas ásványvíz 750 ml'],
        'cappy-portocale-piersica' => ['name' => 'Cappy narancs / őszibarack'],
        // Bauturi calde
        'ceai-teatales' => ['name' => 'Teatales tea', 'ingredients' => 'Lemon-mint / zöld / fekete / gyümölcs / rooibos / ginger honey / exotic dreams / blueberry cream / herbal chai / red orange'],
        'ciocolata-calda' => ['name' => 'Forró csokoládé', 'ingredients' => 'Fehér / étcsokoládés'],
        // Limonade
        'limonada-clasica' => ['name' => 'Klasszikus limonádé', 'ingredients' => 'Frissen facsart citromlé, szénsavmentes / szénsavas víz, menta, citrom, jég, méz'],
        'oak-si-pear' => ['ingredients' => 'Körtepüré, frissen facsart citromlé, méz, gyömbér, menta, Sprite'],
        'pit-stop-green' => ['ingredients' => 'Kivipüré, frissen facsart citromlé, mézes főzet gyömbérrel és babérlevéllel, menta, Sprite'],
        'fire-si-passion' => ['ingredients' => 'Maracujapüré, frissen facsart citromlé, méz, menta, szénsavas ásványvíz'],
        'black-smoke-berry' => ['ingredients' => 'Erdeigyümölcs-püré, frissen facsart citromlé, méz, menta, szénsavas ásványvíz'],
        // Shake & Smoothie
        'banana-shake' => ['ingredients' => 'Tej, banán, növényi tejszín'],
        'passion-fruit-vanilla-shake' => ['ingredients' => 'Tej, növényi tejszín, vaníliaszirup, maracujapüré'],
        'cherry-si-passion-fruit-slushie' => ['ingredients' => 'Almalé, narancslé, cseresznyepüré, maracujapüré'],
        // Bere
        'leffe-blonda-bruna' => ['name' => 'Leffe világos / barna'],
        'franziskaner-nefiltrata' => ['name' => 'Franziskaner szűretlen'],
        'madri-draft' => ['name' => 'Madri csapolt'],
        'stella-draft' => ['name' => 'Stella csapolt'],
        // Cocktails
        'hugo' => ['ingredients' => 'Prosecco, bodzaszörp, szénsavas ásványvíz, menta, díszítés'],
        'mojito' => ['ingredients' => 'Fehér rum, cukorszirup, lime, szénsavas ásványvíz'],
        'espresso-martini' => ['ingredients' => 'Vodka, Kahlúa, cukorszirup, 1 shot kávé'],
        'pornstar-martini' => ['ingredients' => 'Vodka, maracujapüré, lime'],
        'amaretto-sour' => ['ingredients' => 'Amaretto, frissen facsart citromlé, cukorszirup, tojásfehérje'],
        'margarita-spice-one' => ['ingredients' => 'Tequila, lime, cukorszirup / chilipehely'],
        'burbon-trail' => ['ingredients' => 'Bourbon whiskey, cukorszirup, frissen facsart citromlé, tojásfehérje'],
        'old-trail' => ['ingredients' => 'Whiskey, cukor, Angostura bitter, narancs bitter'],
        'backyard-bbq' => ['ingredients' => 'Fehér rum, barna rum, mandulaszirup, frissen facsart limelé, agávészirup'],
        // Long Drinks
        'jagermeister-mix' => ['ingredients' => 'Jäger, kóla / Santal alma / vörösáfonya / narancs / Hell'],
        'cuba-libre' => ['ingredients' => 'Fűszeres rum, lime, kóla'],
        'vodka-mix' => ['ingredients' => 'Vodka, Santal narancs / alma / vörösáfonya / Hell'],
        'gin-tonic-pink-tonic' => ['ingredients' => 'Gin, Schweppes tonik / pink tonik, rozmaring, lime, díszítés'],
        'aperol-spritz' => ['ingredients' => 'Aperol, prosecco, szénsavas ásványvíz'],
        // Shots
        'rom' => ['name' => 'Rum'],
        // Campanii
        'ciolan-afumat' => ['name' => 'Füstölt csülök'],
    ],

    'option_group' => [
        'Adaugă la sandwich' => ['name' => 'Kérd a szendvicsed mellé'],
    ],

    'option' => [
        'Cartofi prăjiți' => ['name' => 'Hasábburgonya'],
    ],

    'campaign' => [
        'platouri-craciun' => [
            'hero_title' => 'Karácsonykor mi rakjuk a tüzet. Te az asztal köré gyűjtöd a családot.',
            'hero_subtitle' => 'FUMURI tálak és füstölt húsok, smokerben elkészítve, készen arra, hogy az asztal közepére kerüljenek. Rendeld meg előre online, és vedd át az általad választott időpontban.',
            'intro_title' => 'Karácsonyi asztal, konyhában elvesztegetett órák nélkül',
            'intro_text' => 'A hús sok órán át áll a füstben, mielőtt hozzád kerül. Neked csak a tálakat, a napot és az átvétel időpontját kell kiválasztanod.',
            'faq' => $faq,
            'seo_title' => 'Karácsonyi tálak Marosvásárhelyen – előrendelés online',
            'seo_description' => 'Karácsonyi tálak FUMURI füstölt húsokkal: oldalas, pulled pork, csirkeszárny és köretek. Rendeld meg előre online, és vedd át Marosvásárhely központjában.',
        ],
        'platouri-revelion' => [
            'name' => 'Szilveszter lassú tűzön 2026',
            'hero_kicker' => 'Szilveszter 2027',
            'hero_title' => 'Te a másodperceket számolod éjfélig. Mi az órákat számoltuk a smoker mellett.',
            'hero_subtitle' => 'FUMURI tálak a szilveszteri bulira: füstölt húsok, köretek és szószok, tálalásra készen. Rendeld meg előre online, és vedd át az általad választott időpontban.',
            'intro_title' => 'A te bulid, a mi tálaink',
            'intro_text' => 'Válaszd ki a tálakat, tegyél hozzá köreteket és szószokat, majd add meg az átvétel napját és időpontját. A többit mi intézzük.',
            'faq' => $faq,
            'seo_title' => 'Szilveszteri tálak Marosvásárhelyen – előrendelés online',
            'seo_description' => 'Szilveszteri tálak FUMURI füstölt húsokkal. Rendeld meg előre online, és válaszd ki az átvétel napját és időpontját Marosvásárhely központjában.',
        ],
    ],

    'media' => [
        'catalog/southern-combo.jpg' => ['alt' => 'FUMURI Southern Combo tál két személyre'],
        'catalog/kentucky-combo.jpg' => ['alt' => 'Kentucky Combo csirkeszárnnyal és ropogós csirkecombbal'],
        'catalog/smoked-bbq-ribs-memphis.jpg' => ['alt' => 'Füstölt sertésoldalas Memphis módra, hasábburgonyával'],
        'catalog/buffalo-chicken-wings.jpg' => ['alt' => 'Buffalo csirkeszárny'],
        'catalog/quesabirria.jpg' => ['alt' => 'Quesabirria marhahús-consomméval'],
        'catalog/mac-buffalo-chicken.jpg' => ['alt' => 'Buffalo Chicken mac and cheese'],
        'catalog/buffalo-kotkodak.jpg' => ['alt' => 'Buffalo Kotkodak loaded fries'],
        'catalog/mac-clasic.jpg' => ['alt' => 'Klasszikus mac and cheese'],
        'catalog/csf-loaded-fries.jpg' => ['alt' => 'CSF loaded fries cheddarral, baconnel és jalapeñóval'],
        'catalog/cheesy-pulled-pork.jpg' => ['alt' => 'Cheesy Pulled Pork szendvics'],
        'catalog/classic-burrito.jpg' => ['alt' => 'Classic Burrito chili con carnéval'],
        'catalog/mac-kentucky.jpg' => ['alt' => 'Kentucky mac and cheese ropogós csirkével'],
        'catalog/mac-mad-cow.jpg' => ['alt' => 'Mad Cow mac and cheese birriával és jalapeñóval'],
        'catalog/original-oklahoma-smash.jpg' => ['alt' => 'Original Oklahoma Smash burger'],
        'catalog/pulled-pork-feast.jpg' => ['alt' => 'Pulled Pork Feast loaded fries'],
        'catalog/pulled-pork-tennessee.jpg' => ['alt' => 'Pulled Pork Tennessee szendvics'],
        'catalog/smash-and-pull.jpg' => ['alt' => 'Smash and Pull burger'],
        'catalog/sweet-and-heat-pulled-pork.jpg' => ['alt' => 'Sweet & Heat Pulled Pork szendvics'],
        'catalog/sweet-smoke.jpg' => ['alt' => 'Sweet Smoke burger'],
        'catalog/mac-texas-chicken.jpg' => ['alt' => 'Texas Chicken mac and cheese'],
        'catalog/texas-kotkodak.jpg' => ['alt' => 'Texas Kotkodak loaded fries'],
        'catalog/transilvanene.jpg' => ['alt' => 'TransilvaNene loaded fries'],
        'catalog/truffle-shrimp-noblesse.jpg' => ['alt' => 'Truffle Shrimp Noblesse loaded fries'],
        'catalog/kentucky-crispy.jpg' => ['alt' => 'Kentucky Crispy szendvics'],
        'catalog/brownie.jpg' => ['alt' => 'Brownie vaníliafagylalttal'],
        'catalog/ciolan-afumat.jpg' => ['alt' => 'Füstölt csülök babágyon'],
        'site/smoker-pulpa.jpg' => ['alt' => 'Lassan füstölt hús a FUMURI smokerében'],
        'site/smoker-coaste.jpg' => ['alt' => 'Sertésoldalas a smoker rácsán'],
        'site/pitmaster.jpg' => ['alt' => 'A FUMURI pitmastere megfordítja az oldalast a smokerben'],
        'site/afumaturi-blat.jpg' => ['alt' => 'A FUMURI-ban füstölt marhalábszár és pulykacomb'],
        'site/ciolan.jpg' => ['alt' => 'FUMURI füstölt csülök'],
        'site/burger-ambient.jpg' => ['alt' => 'Pulled pork szendvics az étterem meleg fényében'],
        'site/firma-fumuri.jpg' => ['alt' => 'A FUMURI világító cégére - No smoke, no fun'],
        'site/bar-interior.jpg' => ['alt' => 'A FUMURI étterem bárja'],
        'site/masa-burgeri.jpg' => ['alt' => 'Asztal burgerekkel a FUMURI-ban'],
        'site/mac-selectie.jpg' => ['alt' => 'FUMURI mac and cheese válogatás'],
        'site/loaded-fries-selectie.jpg' => ['alt' => 'FUMURI loaded fries válogatás'],
        'site/burgeri-platou.jpg' => ['alt' => 'FUMURI burgerek fatálon'],
        'site/terasa.jpg' => ['alt' => 'A FUMURI étterem terasza'],
        'site/terasa-seara.jpg' => ['alt' => 'A FUMURI terasza este'],
        'site/catering-bufet.jpg' => ['alt' => 'FUMURI catering büféasztal'],
        'site/catering-platou.jpg' => ['alt' => 'Catering tál felvágottakkal és sajtokkal'],
        'site/catering-sandwich.jpg' => ['alt' => 'FUMURI miniszendvicsek egy rendezvényen'],
        'site/food-truck.jpg' => ['alt' => 'FUMURI on Wheels egy fesztiválon'],
    ],
];
