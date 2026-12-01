<?php
/**
 * FUMURI v1.0.0 - date initiale.
 * Sursa: "Meniu_Digital_FUMURI.pdf" (preturi, gramaje, ingrediente) si fotografiile furnizate.
 * Nu contine date inventate: ce lipseste din materiale este marcat "needs_review"
 * si se completeaza din Control Center inainte de publicare.
 */
declare(strict_types=1);

use Fumuri\Core\App;
use Fumuri\Core\Db;
use Fumuri\Core\Settings;

return static function (Db $db): void {
    $now = now();

    // ---------------------------------------------------------------- Setari
    $defaults = [
        'business.name' => 'FUMURI',
        'business.tagline' => 'No smoke, no fun',
        'business.description' => 'BBQ Bar cu suflet american, în inima Târgu Mureșului. Carne fragedă la smoker, loaded fries și atmosferă americană.',
        'business.phone' => '+40749841894',
        'business.email' => 'office@restaurantfumuri.ro',
        'business.city' => 'Târgu Mureș',
        'business.county' => 'Mureș',
        'business.country' => 'RO',
        'business.address' => '',
        'business.postal_code' => '',
        'business.geo_lat' => '',
        'business.geo_lng' => '',
        'business.maps_url' => '',
        'business.legal_name' => '',
        'business.cui' => '',
        'business.reg_com' => '',
        'business.legal_address' => '',
        'business.hours' => [],
        'business.facebook' => '',
        'business.instagram' => '',
        'business.tiktok' => '',
        'shop.menu_ordering' => false,
        'shop.show_bar_menu' => true,
        'orders.hold_minutes' => 20,
        'orders.number_prefix' => 'FM',
        'orders.min_lead_hours' => 3,
        'orders.max_days_ahead' => 21,
        'orders.min_order_cents' => 0,
        'orders.notify_emails' => ['office@restaurantfumuri.ro'],
        'pickup.enabled' => true,
        'delivery.enabled' => false,
        'delivery.fee_cents' => 0,
        'delivery.free_over_cents' => 0,
        'delivery.min_order_cents' => 0,
        'delivery.zone_note' => '',
        'pay.pickup.enabled' => true,
        'pay.cod.enabled' => false,
        'pay.card.enabled' => false,
        'pay.mode' => 'full',
        'pay.deposit_percent' => 30,
        'stripe.mode' => 'test',
        'promo.stacking' => 'stack',
        'mail.driver' => 'mail',
        'mail.from_name' => 'FUMURI',
        'mail.from_email' => 'office@restaurantfumuri.ro',
        'i18n.locales' => ['ro'],
        'security.require_2fa' => false,
        'seo.title_suffix' => ' | FUMURI Târgu Mureș',
        'seo.home_title' => 'FUMURI – Restaurant BBQ & Smokehouse în centrul Târgu Mureșului',
        'seo.home_description' => 'Carne afumată lent la smoker, coaste, pulled pork, burgeri și platouri. Restaurant BBQ în centrul Târgu Mureșului – comandă online cu ridicare personală.',
        'tracking.gtm_id' => '',
        'tracking.ga4_id' => '',
        'tracking.ads_id' => '',
        'tracking.ads_purchase_label' => '',
        'tracking.meta_pixel_id' => '',
        'tracking.gsc_verification' => '',
        'home.hero_title' => 'Foc mocnit. Fum de lemn. Carne care se desface singură.',
        'home.hero_text' => 'BBQ american făcut cu răbdare, în inima Târgu Mureșului.',
        'home.hero_image' => 'site/smoker-pulpa.jpg',
        'home.story_title' => 'Aici nu se grăbește nimeni. Mai ales carnea.',
        'home.story_text' => "La FUMURI, coastele, pulled pork-ul și pieptul stau ore întregi în smoker, la foc mic, până când fumul își face treaba.\nRestul e simplu: chifle glazurate, sosuri făcute în casă și cartofi care nu ajung niciodată reci la masă.",
        'home.story_image' => 'site/pitmaster.jpg',
    ];
    foreach ($defaults as $k => $v) {
        Settings::setDefault($k, $v);
    }
    Settings::setDefault('cron.key', random_token(16));

    // ------------------------------------------------------------- Alergeni
    // Lista celor 14 alergeni din Regulamentul (UE) nr. 1169/2011, Anexa II.
    $allergens = [
        ['gluten', 'Cereale care conțin gluten'], ['crustacee', 'Crustacee'], ['oua', 'Ouă'], ['peste', 'Pește'],
        ['arahide', 'Arahide'], ['soia', 'Soia'], ['lapte', 'Lapte (inclusiv lactoză)'], ['fructe-coaja', 'Fructe cu coajă lemnoasă'],
        ['telina', 'Țelină'], ['mustar', 'Muștar'], ['susan', 'Semințe de susan'], ['sulfiti', 'Dioxid de sulf și sulfiți'],
        ['lupin', 'Lupin'], ['moluste', 'Moluște'],
    ];
    foreach ($allergens as $i => [$code, $name]) {
        $db->run('INSERT IGNORE INTO allergens (code, name, sort) VALUES (?,?,?)', [$code, $name, $i + 1]);
    }

    // ---------------------------------------------------------------- Media
    $mediaFile = App::root('app/seed/media.json');
    if (is_file($mediaFile)) {
        foreach (json_decode((string)file_get_contents($mediaFile), true) ?: [] as $m) {
            $db->run(
                'INSERT IGNORE INTO media (path, mime, width, height, size_bytes, alt, folder, created_at) VALUES (?,?,?,?,?,?,?,?)',
                [$m['path'], $m['mime'], $m['width'], $m['height'], $m['size'], $m['alt'], $m['folder'], $now]
            );
        }
    }

    // ------------------------------------------------------------- Catalog
    if ((int)$db->val('SELECT COUNT(*) FROM products') > 0) {
        return; // catalog deja existent - nu suprascriem nimic
    }

    $catId = [];
    $addCat = static function (string $name, string $kind, int $orderable, ?string $note = null, ?string $desc = null) use ($db, &$catId, $now): int {
        static $sort = 0;
        $sort += 10;
        $id = $db->insert('categories', [
            'slug' => slugify($name), 'name' => $name, 'kind' => $kind, 'is_orderable' => $orderable,
            'note' => $note, 'description' => $desc, 'is_active' => 1, 'sort' => $sort, 'created_at' => $now,
        ]);
        return $catId[$name] = $id;
    };

    $psort = 0;
    /** @param array $x campuri suplimentare */
    $add = static function (int $cat, string $name, ?int $grams, int $priceRon, ?string $ingredients = null, array $x = []) use ($db, &$psort, $now): int {
        $psort += 10;
        $slug = $x['slug'] ?? slugify($name);
        while ($db->val('SELECT id FROM products WHERE slug = ?', [$slug])) {
            $slug .= '-' . ($x['slug_suffix'] ?? 'fumuri');
        }
        unset($x['slug'], $x['slug_suffix']);
        return $db->insert('products', array_merge([
            'category_id' => $cat,
            'slug' => $slug,
            'name' => $name,
            'ingredients' => $ingredients,
            'weight_grams' => $grams,
            'price_cents' => $priceRon * 100,
            'unit_type' => 'portie',
            'is_active' => 1,
            'is_orderable' => 1,
            'sort' => $psort,
            'created_at' => $now,
        ], $x));
    };

    // ---- Meniu restaurant
    $c = $addCat('Platouri', 'food', 1, null, 'Platouri FUMURI de împărțit: afumături, garnituri și sosuri făcute în casă.');
    $southern = $add($c, 'Southern Combo', null, 175, 'Cheesy Pulled Pork 410 g, Smoked BBQ Ribs 400 g, Buffalo Hot Wings 320 g, Cartofi Garlic Fries 200 g, Mac & Cheese 340 g, Salată Coleslaw 180 g, Sos Fumuri 80 g, Sos BBQ 80 g', [
        'image' => 'catalog/southern-combo.jpg', 'unit_type' => 'platou', 'serves_min' => 2, 'serves_max' => 2, 'is_featured' => 1,
        'short_description' => 'Platoul casei pentru două persoane: pulled pork, coaste afumate, aripioare, mac & cheese și garnituri.',
    ]);
    $kentuckyCombo = $add($c, 'Kentucky Combo', 500, 51, 'Buffalo Hot Wings 120 g, pulpă crocantă de pui 150 g, cartofi prăjiți 180 g, sos Green Garlic 50 g, sos Fumuri', [
        'image' => 'catalog/kentucky-combo.jpg', 'unit_type' => 'platou', 'serves_min' => 1, 'serves_max' => 1,
    ]);

    $c = $addCat('Mains', 'food', 1);
    $ribs = $add($c, 'Smoked BBQ Ribs (Memphis)', 400, 75, 'Coaste de porc 400 g, cartofi prăjiți naturali cu sos de usturoi 200 g, salată coleslaw 100 g, sos BBQ 20 g, condiment Fumuri 10 g', [
        'image' => 'catalog/smoked-bbq-ribs-memphis.jpg', 'is_featured' => 1,
        'short_description' => 'Coaste de porc afumate lent, în stil Memphis, cu cartofi și coleslaw.',
    ]);
    $wings = $add($c, 'Buffalo Chicken Wings', 350, 35, 'Aripioare de pui 300 g, sos Buffalo, sos Velvet White', ['image' => 'catalog/buffalo-chicken-wings.jpg', 'is_featured' => 1]);
    $add($c, 'Mediterranean Octopus', 500, 129, 'Caracatiță 200 g, cartofi cu spanac, măsline și capere 230 g, sos romesco 50 g, lămâie');
    $add($c, 'Chicken Parmigiana', 600, 55, 'Pulpă de pui crocantă 200 g, cartofi prăjiți cu usturoi 180 g, sos de roșii 120 g, mozzarella 80 g, parmezan 20 g');
    $add($c, 'Creveți Saganaki', 530, 79, 'Creveți 180 g, sos de roșii Saganaki 180 g, feta 70 g, pita grecească 100 g');
    $add($c, 'Caracatiță Saganaki', 550, 125, 'Caracatiță 200 g, sos saganaki 180 g, feta 70 g, pita grecească 100 g');

    $c = $addCat('Burgers, Sandwiches & Co.', 'food', 1, '+ cartofi prăjiți — 11 lei');
    $add($c, 'Pulled Pork Tennessee', 370, 40, 'Pulled pork 150 g, salată coleslaw 100 g, chiflă glazurată 80 g, castraveți murați 20 g, sos BBQ 20 g', ['image' => 'catalog/pulled-pork-tennessee.jpg', 'is_featured' => 1]);
    $add($c, 'Cheesy Pulled Pork', 410, 41, 'Pulled pork 150 g, salată coleslaw 100 g, chiflă glazurată 80 g, sos cheddar 40 g, castraveți murați 20 g, sos BBQ 20 g', ['image' => 'catalog/cheesy-pulled-pork.jpg']);
    $add($c, 'Sweet & Heat Pulled Pork', 400, 41, 'Pulled pork 150 g, salată coleslaw 100 g, chiflă glazurată 80 g, castraveți murați 20 g, sos BBQ 20 g, ceapă crocantă 20 g, jalapeño 10 g', ['image' => 'catalog/sweet-and-heat-pulled-pork.jpg']);
    $add($c, 'Sweet Smoke', 325, 46, 'Carne tocată 160 g, chiflă 80 g, cheddar 20 g, sos BBQ 20 g, sos Fumuri 20 g, castraveți murați 20 g, ceapă caramelizată 20 g, muștar 15 g', ['image' => 'catalog/sweet-smoke.jpg']);
    $add($c, 'Original Oklahoma Smash', 275, 44, 'Carne tocată 160 g, chiflă 80 g, ceapă albă 40 g, cheddar 20 g, castraveți murați 20 g, muștar 15 g', ['image' => 'catalog/original-oklahoma-smash.jpg']);
    $add($c, 'Smash and Pull', 340, 48, 'Carne tocată 80 g, chiflă 80 g, pulled pork 70 g, cheddar 20 g, castraveți murați 20 g, ceapă caramelizată 20 g, sos secret 20 g, sos BBQ 10 g', ['image' => 'catalog/smash-and-pull.jpg', 'is_featured' => 1]);
    $add($c, 'Classic Burrito', 300, 42, 'Chili con carne 100 g, lipie 60 g, pico de gallo 50 g, fasole roșie conservă 50 g, mozzarella 40 g', ['image' => 'catalog/classic-burrito.jpg']);
    $add($c, 'Quesabirria', 500, 52, 'Pulled beef 120 g, lipie 60 g, mozzarella 60 g, pico de gallo 50 g, consommé de vită 120 g', ['image' => 'catalog/quesabirria.jpg']);
    $add($c, 'Kentucky Crispy', 440, 39, 'Pulpă de pui crocantă 150 g, salată coleslaw 100 g, chiflă glazurată 80 g, sos cheddar 40 g, sos Buffalo 30 g, sos Velvet White 20 g, castraveți murați 20 g', ['image' => 'catalog/kentucky-crispy.jpg']);

    $c = $addCat('Loaded Fries', 'food', 1);
    $add($c, 'CSF (Cheesy Spicy Fatty)', 340, 32, '200 g cartofi prăjiți, 80 g sos cheddar, 40 g bacon, 20 g jalapeño', ['image' => 'catalog/csf-loaded-fries.jpg', 'slug' => 'csf-loaded-fries']);
    $add($c, 'Chili Cheese Fries', 400, 45, '100 g chili con carne, 200 g cartofi prăjiți, 50 g Monterey Jack, 20 g Mexican Crema, 20 g sos Green Garlic, 10 g jalapeño, 3 g condiment Fumuri');
    $add($c, 'Octo Load', 370, 55, 'Cartofi prăjiți 200 g, caracatiță 100 g, sos Green Garlic 40 g, sos Romesco 40 g, ceapă verde 10 g, lămâie');
    $add($c, 'Pulled Pork Feast', 430, 47, '200 g cartofi prăjiți, 80 g sos cheddar, 70 g pulled pork, 40 g sos BBQ, 20 g sos Green Garlic', ['image' => 'catalog/pulled-pork-feast.jpg', 'is_featured' => 1]);
    $add($c, 'Truffle Shrimp Noblesse', 390, 52, '200 g cartofi prăjiți, 108 g creveți gătiți, 40 g sos Velvet White, 20 g bacon, 20 g Green Garlic, 10 g pastă de trufe, 3 g condiment Fumuri', ['image' => 'catalog/truffle-shrimp-noblesse.jpg', 'slug' => 'truffle-shrimp-noblesse-fries']);
    $add($c, 'Mad Cow', 370, 50, '200 g cartofi prăjiți, 70 g birria, 40 g Monterey Jack, 20 g Mexican Crema, 20 g jalapeño, 20 g Green Garlic, 3 g condiment Fumuri', ['slug' => 'mad-cow-fries']);
    $add($c, 'Buffalo Kotkodak', 410, 40, '150 g pulpă de pui crocantă, 200 g cartofi prăjiți, 40 g sos Velvet White, 20 g sos Buffalo, 20 g Green Garlic, 3 g condiment Fumuri', ['image' => 'catalog/buffalo-kotkodak.jpg']);
    $add($c, 'Southern Style Kotkodak', 450, 40, '150 g pulpă de pui crocantă, 200 g cartofi prăjiți, 40 g sos Velvet White, 40 g sos cheddar, 20 g Green Garlic, 3 g condiment Fumuri');
    $add($c, 'Texas Kotkodak', 470, 40, '150 g pulpă de pui crocantă, 200 g cartofi prăjiți, 40 g sos BBQ, 40 g sos Velvet White, 20 g sos Green Garlic, 20 g bacon, 3 g condiment Fumuri', ['image' => 'catalog/texas-kotkodak.jpg']);
    $add($c, 'TransilvaNene', 400, 47, '200 g cartofi prăjiți, 100 g carne la garniță, 40 g cremă de brânză de burduf, 40 g ardei copt, 20 g Green Garlic, 3 g condiment Fumuri, ceapă verde 10 g', ['image' => 'catalog/transilvanene.jpg']);

    $c = $addCat("Mac 'n' Cheese & Pasta", 'food', 1);
    $add($c, 'Clasic', 450, 35, 'Sos cheddar 200 g, paste gătite 200 g, mozzarella 50 g', ['image' => 'catalog/mac-clasic.jpg', 'slug' => 'mac-clasic']);
    $add($c, 'Smoky Pork', 550, 50, 'Sos cheddar 200 g, paste gătite 200 g, pulled pork 70 g, mozzarella 40 g, sos BBQ 40 g, ceapă crocantă 10 g', ['slug' => 'mac-smoky-pork']);
    $add($c, 'Mad Cow', 530, 52, 'Sos cheddar 200 g, paste 200 g, birria 70 g, mozzarella 40 g, jalapeño 20 g', ['image' => 'catalog/mac-mad-cow.jpg', 'slug' => 'mac-mad-cow']);
    $add($c, 'Truffle Shrimp Noblesse', 540, 56, 'Sos cheddar 200 g, creveți 90 g, paste 200 g, mozzarella 50 g, pastă de trufe 5 g', ['slug' => 'mac-truffle-shrimp-noblesse']);
    $add($c, 'Kentucky', 640, 42, 'Sos cheddar 200 g, paste 200 g, pulpă de pui crocantă 150 g, mozzarella 50 g, sos Velvet White 40 g', ['image' => 'catalog/mac-kentucky.jpg', 'slug' => 'mac-kentucky']);
    $add($c, 'Texas Chicken', 660, 42, 'Sos cheddar 200 g, paste 200 g, pulpă de pui crocantă 150 g, mozzarella 50 g, sos BBQ 40 g, bacon 20 g', ['image' => 'catalog/mac-texas-chicken.jpg', 'slug' => 'mac-texas-chicken']);
    $add($c, 'Buffalo Chicken', 640, 43, 'Sos cheddar 200 g, paste 200 g, pulpă de pui crocantă 150 g, mozzarella 50 g, jalapeño 20 g, sos Buffalo 20 g', ['image' => 'catalog/mac-buffalo-chicken.jpg', 'slug' => 'mac-buffalo-chicken']);
    $add($c, 'CSF (Cheesy Spicy Fatty)', 510, 37, 'Sos cheddar 200 g, paste 200 g, mozzarella 50 g, bacon 40 g, jalapeño 20 g', ['slug' => 'mac-csf']);
    $add($c, 'Little Sicily', 480, 73, 'Spaghetti 240 g, caracatiță 120 g, ansoa 15 g, capere 15 g, măsline 40 g, roșii 180 g, usturoi 10 g');
    $add($c, 'Baked Ziti', 540, 46, 'Melcișori spiralați 240 g, carne tocată de vită 100 g, sos de roșii 100 g, smântână de gătit 60 g, cremă de brânză 40 g, mozzarella 60 g, parmezan 30 g');
    $add($c, 'Spaghetti A.O.P. cu creveți', 420, 49, 'Spaghetti 240 g, creveți 120 g, roșii cherry 60 g, usturoi, pătrunjel, peperoncino');

    $c = $addCat('Aperitive', 'food', 1);
    $add($c, 'Onion Rings', 200, 21, 'Ceapă 100 g, făină 22 g, pesmet 28 g, sos cheddar 50 g');
    $add($c, 'Loaded Nachos', 320, 32, 'Nachos 120 g, sos cheddar 80 g, bacon crocant 40 g, pico de gallo 50 g, ceapă verde 10 g, jalapeño 20 g');
    $add($c, 'Chili Loaded Nachos', 350, 35, 'Nachos 120 g, chili con carne 90 g, mozzarella 60 g, Mexican crema 40 g, jalapeño 20 g, ceapă verde 10 g');
    $add($c, 'Jalapeño Poppers', 230, 35, 'Jalapeño pane umpluți cu cremă de brânză 180 g, sos ranch 50 g');
    $add($c, 'Seafood Skillet', 440, 65, 'Cartofi 150 g, caracatiță 100 g, creveți 100 g, lămâie, usturoi, pătrunjel');
    $add($c, 'Salată Cobb', 520, 45, 'Piept de pui 120 g, mix salată 100 g, bacon crocant 40 g, ou fiert 50 g, roșii cherry 60 g, avocado 60 g, cheddar 30 g, dressing ranch 50 g');

    $c = $addCat('Breakfast', 'food', 1);
    $add($c, 'Breakfast Burrito', 510, 39, 'Lipie 80 g, ouă 100 g, bacon 60 g, fasole roșie 60 g, cheddar 40 g, pico de gallo 40 g, mexican crema 30 g, cartofi prăjiți 100 g');
    $add($c, 'BBQ Omelette', 360, 31, 'Ouă 100 g, bacon 60 g, cheddar 50 g, pâine prăjită 120 g, sos BBQ 30 g');
    $add($c, 'Huevos Rancheros', 525, 35, 'Sos de roșii 220 g, ouă 100 g, avocado 60 g, feta 25 g, pâine prăjită 120 g');
    $add($c, 'Huevos con Carne', 520, 39, 'Chili con carne 250 g, ouă 100 g, jalapeño murat 20 g, mexican crema 30 g, pâine prăjită 120 g');
    $add($c, 'American Breakfast', 400, 31, 'Ouă 100 g, bacon 80 g, pâine prăjită 120 g, ardei 50 g, ciuperci 50 g');

    $c = $addCat('Garnituri', 'food', 1);
    $fries = $add($c, 'Cartofi prăjiți', 220, 15, 'Cartofi naturali 180 g, Green Garlic 20 g, condiment Fumuri 5 g', ['is_extra' => 1]);
    $add($c, 'Truffle Parmesan Fries', 245, 24, 'Cartofi 200 g, Green Garlic 20 g, parmezan 20 g, condiment Fumuri 5 g, cremă de trufe 5 g', ['is_extra' => 1]);
    $mac = $add($c, 'Mac & Cheese', 320, 29, 'Paste 140 g, sos cheddar 150 g, mozzarella 30 g', ['is_extra' => 1, 'slug' => 'mac-and-cheese-garnitura']);
    $coleslaw = $add($c, 'Salată Coleslaw', 150, 15, null, ['is_extra' => 1]);
    $add($c, 'Salată de castraveți murați cu ceapă murată', null, 12, null, ['is_extra' => 1]);
    $add($c, 'Salată verde cu roșii cherry și dressing de oțet balsamic', null, 13, null, ['is_extra' => 1]);
    $add($c, 'Onion Rings', 130, 20, 'Rondele de ceapă pane 130 g', ['is_extra' => 1, 'slug' => 'onion-rings-garnitura']);

    $c = $addCat('Sosuri', 'food', 1);
    $sauces = [];
    foreach ([['Sos BBQ Memphis', 7], ['Sos Romesco (ardei copt)', 7], ['Sos Green Garlic', 8], ['Sos Velvet White', 7], ['Sos Irish Cheddar', 8], ['Sos Fumuri', 8], ['Sos Buffalo', 7], ['Sos Secret', 7], ['Sos Ranch', 7]] as [$n, $p]) {
        $sauces[] = $add($c, $n, 50, $p, null, ['is_extra' => 1, 'unit_type' => 'bucata']);
    }

    $c = $addCat('Desert', 'food', 1);
    $add($c, 'Banana Split', null, 29, 'Banană, înghețată de vanilie, ciocolată și căpșuni, frișcă, sos de ciocolată', ['is_orderable' => 0]);
    $add($c, 'Fumuri Delight', null, 41, 'Milkshake la alegere (vanilie, ciocolată sau snickers) cu frișcă, waffle, kit kat, topping', ['is_orderable' => 0]);
    $add($c, 'Brownie cu înghețată de vanilie', null, 32, null, ['image' => 'catalog/brownie.jpg', 'is_orderable' => 0]);

    // ---- Meniu bar (doar prezentare; nu se comanda online)
    $bar = static function (string $cat, array $items, ?string $note = null) use ($addCat, $add): void {
        $c = $addCat($cat, 'bar', 0, $note);
        foreach ($items as $it) {
            $add($c, $it[0], null, $it[2], $it[3] ?? null, ['volume_ml' => $it[1], 'is_orderable' => 0, 'unit_type' => 'bucata', 'slug_suffix' => 'bar']);
        }
    };
    $bar('Răcoritoare', [['Apă plată / minerală', 330, 10], ['Apă plată / minerală 750 ml', 750, 17], ['Cola / Cola Zero', 250, 12], ['Sprite', 250, 12], ['Fanta', 250, 12], ['Cappy portocale / piersică', 250, 13]]);
    $bar('Cafea', [['Espresso', 50, 10], ['Doppio', 100, 18], ['Americano', 150, 13], ['Espresso Macchiato', 100, 14], ['Cappuccino', 200, 18], ['Latte Macchiato', 250, 20], ['Iced Cherry Latte', 300, 25]], 'Lapte vegetal — 3 lei. Sirop (vanilie, caramel, migdale) — 3 lei.');
    $bar('Băuturi calde', [['Ceai Teatales', 300, 12, 'Lemon-mint / verde / negru / fructe / rooibos / ginger honey / exotic dreams / blueberry cream / herbal chai / red orange'], ['Ciocolată caldă', 300, 17, 'Albă / neagră']]);
    $bar('Limonade', [
        ['Limonadă clasică', 400, 18, 'Fresh de lămâie, apă plată / minerală, mentă, lămâie, gheață, miere'],
        ['Oak & Pear', 400, 24, 'Piure de pere, fresh de lămâie, miere, ghimbir, mentă, Sprite'],
        ['Pit Stop Green', 400, 24, 'Piure de kiwi, fresh de lămâie, infuzie de miere cu ghimbir și foi de dafin, mentă, Sprite'],
        ['Fire & Passion', 400, 24, 'Piure de fructul pasiunii, fresh de lămâie, miere, mentă, apă minerală'],
        ['Black Smoke Berry', 400, 26, 'Piure de fructe de pădure, fresh de lămâie, miere, mentă, apă minerală'],
    ]);
    $bar('Shake & Smoothie', [
        ['Banana Shake', 400, 28, 'Lapte, banane, cremă vegetală'],
        ['Passion Fruit Vanilla Shake', 400, 30, 'Lapte, cremă vegetală, sirop de vanilie, piure de fructul pasiunii'],
        ['Cherry & Passion Fruit Slushie', 400, 30, 'Suc de mere, suc de portocale, piure de cireșe, piure de fructul pasiunii'],
    ]);
    $bar('Bere', [['Madri', 330, 13], ['Stella', 330, 14], ['Staropramen', 330, 13], ["Beck's", 330, 13], ['Leffe blondă / brună', 330, 19], ['Caraiman', 330, 10], ['Franziskaner nefiltrată', 500, 19], ['Corona', 330, 17]]);
    $bar('Bere draft', [['Madri draft', 400, 15], ['Stella draft', 400, 18]]);
    $bar('Classic Cocktails', [
        ['Hugo', null, 34, 'Prosecco, sirop de soc, apă minerală, mentă, garnish'],
        ['Mojito', null, 34, 'Rom alb, sirop de zahăr, lime, apă minerală'],
        ['Espresso Martini', null, 34, 'Vodka, Kahlúa, sirop de zahăr, 1 shot de cafea'],
        ['Pornstar Martini', null, 34, 'Vodka, piure de fructul pasiunii, lime'],
        ['Classic Negroni', null, 34, 'Gin, Campari, Martini Rosso'],
        ['Amaretto Sour', null, 34, 'Amaretto, fresh de lămâie, sirop de zahăr, albuș de ou'],
        ['Margarita / Spice One', null, 34, 'Tequila, lime, sirop de zahăr / fulgi de chilli'],
    ]);
    $bar('Signature Cocktails', [
        ['Burbon Trail', null, 36, 'Whiskey bourbon, sirop de zahăr, fresh de lămâie, albuș de ou'],
        ['Old Trail', null, 36, 'Whiskey, zahăr, Angostura bitter, bitter orange'],
        ['Backyard BBQ', null, 36, 'Rom alb, rom negru, sirop de migdale, fresh de lime, miere de agave'],
    ]);
    $bar('Long Drinks', [
        ['Jägermeister Mix', 400, 31, 'Jäger, cola / Santal mere / cranberry / portocale / Hell'],
        ['Cuba Libre', 400, 31, 'Rom spiced, lime, cola'],
        ['Vodka Mix', 400, 31, 'Vodka, Santal portocale / mere / cranberry / Hell'],
        ['Gin Tonic (pink / tonic)', 400, 32, 'Gin, Schweppes tonic / pink tonic, rozmarin, lime, garnish'],
        ['Aperol Spritz', 400, 34, 'Aperol, prosecco, apă minerală'],
    ]);
    $bar('Shots', [['Jägermeister Icecold', 30, 10], ['Tequila', 30, 10], ['Vodka', 30, 10], ['Whiskey', 30, 10], ['Rom', 30, 10], ['Jack "Fire"', 30, 12]]);

    // ---- Produs in asteptare: exista fotografie, lipsesc pretul si gramajul.
    $ciolan = $add($catId['Platouri'], 'Ciolan afumat', null, 0, null, [
        'image' => 'catalog/ciolan-afumat.jpg', 'is_active' => 0, 'needs_review' => 1, 'unit_type' => 'bucata',
        'review_note' => 'Există fotografie, dar lipsesc prețul, gramajul și ingredientele. Completează-le și activează produsul.',
    ]);

    // Toate produsele: alergenii trebuie confirmati de restaurant inainte de afisare.
    $db->run("UPDATE products SET allergens_confirmed = 0");
    // Sosurile si garniturile nu consuma capacitate de productie.
    $db->run("UPDATE products SET capacity_units = 0 WHERE is_extra = 1");

    // ------------------------------------------------- Optiune suplimentara din meniu
    $g = $db->insert('option_groups', ['name' => 'Adaugă la sandwich', 'selection' => 'multi', 'is_required' => 0, 'sort' => 10]);
    $db->insert('options', ['group_id' => $g, 'name' => 'Cartofi prăjiți', 'price_cents' => 1100, 'sort' => 10]);
    foreach ($db->col('SELECT id FROM products WHERE category_id = ?', [$catId['Burgers, Sandwiches & Co.']]) as $pid) {
        $db->insert('product_option_groups', ['product_id' => (int)$pid, 'group_id' => $g]);
    }

    // -------------------------------------------------------------- Campanii
    $year = (int)date('Y');
    $faq = static fn(array $rows): string => json_encode(array_map(static fn($r) => ['q' => $r[0], 'a' => $r[1]], $rows), JSON_UNESCAPED_UNICODE);
    $commonFaq = [
        ['Cum plasez o precomandă?', 'Alegi produsele, adaugi în coș, apoi selectezi data și intervalul orar de ridicare. Primești confirmarea pe email imediat ce comanda este înregistrată.'],
        ['Trebuie să îmi fac cont?', 'Nu. Comanzi ca vizitator, doar cu numele, telefonul și adresa de email.'],
        ['Pot modifica sau anula comanda?', 'Sună-ne cât mai devreme la numărul de telefon afișat pe site. Condițiile complete sunt în pagina „Anulare și rambursare”.'],
        ['Ce fac dacă am alergii?', 'Verifică lista de ingrediente a fiecărui produs și pagina „Alergeni”. Pentru orice nelămurire, sună-ne înainte de a comanda.'],
    ];
    $xmas = $db->insert('campaigns', [
        'slug' => 'platouri-craciun', 'name' => 'Christmas Smokery ' . $year, 'theme' => 'christmas', 'is_active' => 0, 'show_in_nav' => 1,
        'order_deadline' => $year . '-12-21 20:00:00', 'pickup_from' => $year . '-12-23', 'pickup_until' => $year . '-12-24',
        'hero_kicker' => 'Christmas Smokery ' . $year,
        'hero_title' => 'De Crăciun, noi pregătim focul. Tu aduni familia la masă.',
        'hero_subtitle' => 'Platouri și afumături FUMURI, pregătite la smoker și gata de pus în mijlocul mesei. Precomandă online și ridici la ora aleasă de tine.',
        'hero_image' => 'site/afumaturi-blat.jpg',
        'intro_title' => 'Masa de Crăciun, fără ore pierdute în bucătărie',
        'intro_text' => 'Carnea stă la fum cu multe ore înainte să ajungă la tine. Tu doar alegi platourile, ziua și ora de ridicare.',
        'faq' => $faq($commonFaq),
        'gallery' => json_encode(['site/smoker-coaste.jpg', 'site/pitmaster.jpg', 'site/ciolan.jpg']),
        'seo_title' => 'Platouri de Crăciun în Târgu Mureș – precomandă online',
        'seo_description' => 'Platouri de Crăciun cu afumături FUMURI: coaste, pulled pork, aripioare și garnituri. Precomandă online și ridici din centrul Târgu Mureșului.',
        'sort' => 10, 'created_at' => $now,
    ]);
    $nye = $db->insert('campaigns', [
        'slug' => 'platouri-revelion', 'name' => 'Revelion la foc mocnit ' . $year, 'theme' => 'newyear', 'is_active' => 0, 'show_in_nav' => 1,
        'order_deadline' => $year . '-12-28 20:00:00', 'pickup_from' => $year . '-12-30', 'pickup_until' => $year . '-12-31',
        'hero_kicker' => 'Revelion ' . ($year + 1),
        'hero_title' => 'Tu numeri secundele până la miezul nopții. Noi am numărat orele la smoker.',
        'hero_subtitle' => 'Platouri FUMURI pentru petrecerea de Revelion: afumături, garnituri și sosuri, gata de servit. Precomandă online și ridici la ora aleasă de tine.',
        'hero_image' => 'site/smoker-coaste.jpg',
        'intro_title' => 'Petrecerea ta, platourile noastre',
        'intro_text' => 'Alege platourile, adaugă garnituri și sosuri, apoi stabilește ziua și ora de ridicare. De restul ne ocupăm noi.',
        'faq' => $faq($commonFaq),
        'gallery' => json_encode(['site/smoker-pulpa.jpg', 'site/burgeri-platou.jpg', 'site/catering-platou.jpg']),
        'seo_title' => 'Platouri de Revelion în Târgu Mureș – precomandă online',
        'seo_description' => 'Platouri de Revelion cu afumături FUMURI. Precomandă online, alegi ziua și ora de ridicare din centrul Târgu Mureșului.',
        'sort' => 20, 'created_at' => $now,
    ]);
    foreach ([$xmas, $nye] as $camp) {
        $i = 0;
        foreach ([[$southern, 1], [$ribs, 1], [$wings, 0], [$kentuckyCombo, 0], [$ciolan, 0]] as [$pid, $hl]) {
            $db->insert('campaign_products', ['campaign_id' => $camp, 'product_id' => $pid, 'sort' => ++$i * 10, 'is_highlight' => $hl]);
        }
    }

    // --------------------------------------------------- Promotii si intervale
    $db->insert('promotions', [
        'code' => 'pickup', 'name' => 'Reducere pentru ridicare personală', 'type' => 'percent', 'value' => 5,
        'applies_to' => 'pickup', 'stackable' => 1, 'is_active' => 1, 'sort' => 10, 'created_at' => $now,
    ]);
    // Program implicit al intervalelor (de confirmat in Control Center > Program si capacitate).
    for ($wd = 0; $wd <= 6; $wd++) {
        foreach ([['12:00', '14:00'], ['14:00', '16:00'], ['16:00', '18:00'], ['18:00', '20:00']] as [$s, $e]) {
            $db->insert('slot_templates', ['weekday' => $wd, 'start_time' => $s . ':00', 'end_time' => $e . ':00', 'capacity_orders' => 8, 'fulfillment' => 'both', 'is_active' => 1]);
        }
    }
};
