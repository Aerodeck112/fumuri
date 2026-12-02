<?php
/**
 * FUMURI - traducerile implicite in engleza pentru catalogul initial
 * (categorii, produse, optiuni, campanii, texte alternative ale fotografiilor).
 * Chei: categorii / produse / campanii dupa slug, optiuni dupa numele in romana, fotografii dupa cale.
 * Un camp care lipseste ramane ca in romana (nume proprii: Southern Combo, Mojito etc.).
 * Listele de ingrediente pastreaza ordinea, cantitatile si unitatile din textul sursa.
 */
$faq = json_encode([
    ['q' => 'How do I place a pre-order?', 'a' => 'Choose your products, add them to the cart, then select the pickup date and time slot. You receive a confirmation by email as soon as the order is registered.'],
    ['q' => 'Do I need to create an account?', 'a' => 'No. You order as a guest, with just your name, phone number and email address.'],
    ['q' => 'Can I change or cancel my order?', 'a' => 'Call us as early as possible at the phone number shown on the site. The full conditions are on the “Cancellation and refunds” page.'],
    ['q' => 'What if I have allergies?', 'a' => 'Check the ingredient list of each product and the “Allergens” page. If anything is unclear, call us before you order.'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

return [
    'category' => [
        'platouri' => ['name' => 'Platters', 'description' => 'FUMURI platters for sharing: smoked meats, sides and house-made sauces.'],
        'burgers-sandwiches-si-co' => ['note' => '+ fries — 11 lei'],
        'aperitive' => ['name' => 'Starters'],
        'garnituri' => ['name' => 'Sides'],
        'sosuri' => ['name' => 'Sauces'],
        'desert' => ['name' => 'Dessert'],
        'racoritoare' => ['name' => 'Soft drinks'],
        'cafea' => ['name' => 'Coffee', 'note' => 'Plant-based milk — 3 lei. Syrup (vanilla, caramel, almond) — 3 lei.'],
        'bauturi-calde' => ['name' => 'Hot drinks'],
        'limonade' => ['name' => 'Lemonades'],
        'bere' => ['name' => 'Beer'],
        'bere-draft' => ['name' => 'Draught beer'],
    ],

    'product' => [
        // Platouri
        'southern-combo' => [
            'short_description' => 'The house platter for two: pulled pork, smoked ribs, wings, mac & cheese and sides.',
            'ingredients' => 'Cheesy Pulled Pork 410 g, Smoked BBQ Ribs 400 g, Buffalo Hot Wings 320 g, Garlic Fries 200 g, Mac & Cheese 340 g, Coleslaw 180 g, Fumuri sauce 80 g, BBQ sauce 80 g',
        ],
        'kentucky-combo' => ['ingredients' => 'Buffalo Hot Wings 120 g, crispy chicken thigh 150 g, fries 180 g, Green Garlic sauce 50 g, Fumuri sauce'],
        // Mains
        'smoked-bbq-ribs-memphis' => [
            'short_description' => 'Slow-smoked pork ribs, Memphis style, with fries and coleslaw.',
            'ingredients' => 'Pork ribs 400 g, fresh-cut fries with garlic sauce 200 g, coleslaw 100 g, BBQ sauce 20 g, Fumuri seasoning 10 g',
        ],
        'buffalo-chicken-wings' => ['ingredients' => 'Chicken wings 300 g, Buffalo sauce, Velvet White sauce'],
        'mediterranean-octopus' => ['ingredients' => 'Octopus 200 g, potatoes with spinach, olives and capers 230 g, romesco sauce 50 g, lemon'],
        'chicken-parmigiana' => ['ingredients' => 'Crispy chicken thigh 200 g, garlic fries 180 g, tomato sauce 120 g, mozzarella 80 g, parmesan 20 g'],
        'creveti-saganaki' => ['name' => 'Shrimp Saganaki', 'ingredients' => 'Shrimp 180 g, Saganaki tomato sauce 180 g, feta 70 g, Greek pita 100 g'],
        'caracatita-saganaki' => ['name' => 'Octopus Saganaki', 'ingredients' => 'Octopus 200 g, saganaki sauce 180 g, feta 70 g, Greek pita 100 g'],
        // Burgers, Sandwiches & Co.
        'pulled-pork-tennessee' => ['ingredients' => 'Pulled pork 150 g, coleslaw 100 g, glazed bun 80 g, pickles 20 g, BBQ sauce 20 g'],
        'cheesy-pulled-pork' => ['ingredients' => 'Pulled pork 150 g, coleslaw 100 g, glazed bun 80 g, cheddar sauce 40 g, pickles 20 g, BBQ sauce 20 g'],
        'sweet-si-heat-pulled-pork' => ['ingredients' => 'Pulled pork 150 g, coleslaw 100 g, glazed bun 80 g, pickles 20 g, BBQ sauce 20 g, crispy onion 20 g, jalapeño 10 g'],
        'sweet-smoke' => ['ingredients' => 'Minced meat 160 g, bun 80 g, cheddar 20 g, BBQ sauce 20 g, Fumuri sauce 20 g, pickles 20 g, caramelised onion 20 g, mustard 15 g'],
        'original-oklahoma-smash' => ['ingredients' => 'Minced meat 160 g, bun 80 g, white onion 40 g, cheddar 20 g, pickles 20 g, mustard 15 g'],
        'smash-and-pull' => ['ingredients' => 'Minced meat 80 g, bun 80 g, pulled pork 70 g, cheddar 20 g, pickles 20 g, caramelised onion 20 g, secret sauce 20 g, BBQ sauce 10 g'],
        'classic-burrito' => ['ingredients' => 'Chili con carne 100 g, tortilla flatbread 60 g, pico de gallo 50 g, canned red beans 50 g, mozzarella 40 g'],
        'quesabirria' => ['ingredients' => 'Pulled beef 120 g, tortilla flatbread 60 g, mozzarella 60 g, pico de gallo 50 g, beef consommé 120 g'],
        'kentucky-crispy' => ['ingredients' => 'Crispy chicken thigh 150 g, coleslaw 100 g, glazed bun 80 g, cheddar sauce 40 g, Buffalo sauce 30 g, Velvet White sauce 20 g, pickles 20 g'],
        // Loaded Fries
        'csf-loaded-fries' => ['ingredients' => '200 g fries, 80 g cheddar sauce, 40 g bacon, 20 g jalapeño'],
        'chili-cheese-fries' => ['ingredients' => '100 g chili con carne, 200 g fries, 50 g Monterey Jack, 20 g Mexican Crema, 20 g Green Garlic sauce, 10 g jalapeño, 3 g Fumuri seasoning'],
        'octo-load' => ['ingredients' => 'Fries 200 g, octopus 100 g, Green Garlic sauce 40 g, Romesco sauce 40 g, spring onion 10 g, lemon'],
        'pulled-pork-feast' => ['ingredients' => '200 g fries, 80 g cheddar sauce, 70 g pulled pork, 40 g BBQ sauce, 20 g Green Garlic sauce'],
        'truffle-shrimp-noblesse-fries' => ['ingredients' => '200 g fries, 108 g cooked shrimp, 40 g Velvet White sauce, 20 g bacon, 20 g Green Garlic, 10 g truffle paste, 3 g Fumuri seasoning'],
        'mad-cow-fries' => ['ingredients' => '200 g fries, 70 g birria, 40 g Monterey Jack, 20 g Mexican Crema, 20 g jalapeño, 20 g Green Garlic, 3 g Fumuri seasoning'],
        'buffalo-kotkodak' => ['ingredients' => '150 g crispy chicken thigh, 200 g fries, 40 g Velvet White sauce, 20 g Buffalo sauce, 20 g Green Garlic, 3 g Fumuri seasoning'],
        'southern-style-kotkodak' => ['ingredients' => '150 g crispy chicken thigh, 200 g fries, 40 g Velvet White sauce, 40 g cheddar sauce, 20 g Green Garlic, 3 g Fumuri seasoning'],
        'texas-kotkodak' => ['ingredients' => '150 g crispy chicken thigh, 200 g fries, 40 g BBQ sauce, 40 g Velvet White sauce, 20 g Green Garlic sauce, 20 g bacon, 3 g Fumuri seasoning'],
        'transilvanene' => ['ingredients' => '200 g fries, 100 g meat preserved in lard, 40 g burduf cheese cream (Romanian sheep\'s cheese), 40 g roasted pepper, 20 g Green Garlic, 3 g Fumuri seasoning, spring onion 10 g'],
        // Mac 'n' Cheese & Pasta
        'mac-clasic' => ['name' => 'Classic', 'ingredients' => 'Cheddar sauce 200 g, cooked pasta 200 g, mozzarella 50 g'],
        'mac-smoky-pork' => ['ingredients' => 'Cheddar sauce 200 g, cooked pasta 200 g, pulled pork 70 g, mozzarella 40 g, BBQ sauce 40 g, crispy onion 10 g'],
        'mac-mad-cow' => ['ingredients' => 'Cheddar sauce 200 g, pasta 200 g, birria 70 g, mozzarella 40 g, jalapeño 20 g'],
        'mac-truffle-shrimp-noblesse' => ['ingredients' => 'Cheddar sauce 200 g, shrimp 90 g, pasta 200 g, mozzarella 50 g, truffle paste 5 g'],
        'mac-kentucky' => ['ingredients' => 'Cheddar sauce 200 g, pasta 200 g, crispy chicken thigh 150 g, mozzarella 50 g, Velvet White sauce 40 g'],
        'mac-texas-chicken' => ['ingredients' => 'Cheddar sauce 200 g, pasta 200 g, crispy chicken thigh 150 g, mozzarella 50 g, BBQ sauce 40 g, bacon 20 g'],
        'mac-buffalo-chicken' => ['ingredients' => 'Cheddar sauce 200 g, pasta 200 g, crispy chicken thigh 150 g, mozzarella 50 g, jalapeño 20 g, Buffalo sauce 20 g'],
        'mac-csf' => ['ingredients' => 'Cheddar sauce 200 g, pasta 200 g, mozzarella 50 g, bacon 40 g, jalapeño 20 g'],
        'little-sicily' => ['ingredients' => 'Spaghetti 240 g, octopus 120 g, anchovies 15 g, capers 15 g, olives 40 g, tomatoes 180 g, garlic 10 g'],
        'baked-ziti' => ['ingredients' => 'Spiral pasta 240 g, minced beef 100 g, tomato sauce 100 g, cooking cream 60 g, cream cheese 40 g, mozzarella 60 g, parmesan 30 g'],
        'spaghetti-a-o-p-cu-creveti' => ['name' => 'Spaghetti A.O.P. with shrimp', 'ingredients' => 'Spaghetti 240 g, shrimp 120 g, cherry tomatoes 60 g, garlic, parsley, peperoncino'],
        // Aperitive
        'onion-rings' => ['ingredients' => 'Onion 100 g, flour 22 g, breadcrumbs 28 g, cheddar sauce 50 g'],
        'loaded-nachos' => ['ingredients' => 'Nachos 120 g, cheddar sauce 80 g, crispy bacon 40 g, pico de gallo 50 g, spring onion 10 g, jalapeño 20 g'],
        'chili-loaded-nachos' => ['ingredients' => 'Nachos 120 g, chili con carne 90 g, mozzarella 60 g, Mexican crema 40 g, jalapeño 20 g, spring onion 10 g'],
        'jalapeno-poppers' => ['ingredients' => 'Breaded jalapeños stuffed with cream cheese 180 g, ranch sauce 50 g'],
        'seafood-skillet' => ['ingredients' => 'Potatoes 150 g, octopus 100 g, shrimp 100 g, lemon, garlic, parsley'],
        'salata-cobb' => ['name' => 'Cobb Salad', 'ingredients' => 'Chicken breast 120 g, mixed salad leaves 100 g, crispy bacon 40 g, boiled egg 50 g, cherry tomatoes 60 g, avocado 60 g, cheddar 30 g, ranch dressing 50 g'],
        // Breakfast
        'breakfast-burrito' => ['ingredients' => 'Tortilla flatbread 80 g, eggs 100 g, bacon 60 g, red beans 60 g, cheddar 40 g, pico de gallo 40 g, mexican crema 30 g, fries 100 g'],
        'bbq-omelette' => ['ingredients' => 'Eggs 100 g, bacon 60 g, cheddar 50 g, toast 120 g, BBQ sauce 30 g'],
        'huevos-rancheros' => ['ingredients' => 'Tomato sauce 220 g, eggs 100 g, avocado 60 g, feta 25 g, toast 120 g'],
        'huevos-con-carne' => ['ingredients' => 'Chili con carne 250 g, eggs 100 g, pickled jalapeño 20 g, mexican crema 30 g, toast 120 g'],
        'american-breakfast' => ['ingredients' => 'Eggs 100 g, bacon 80 g, toast 120 g, peppers 50 g, mushrooms 50 g'],
        // Garnituri
        'cartofi-prajiti' => ['name' => 'Fries', 'ingredients' => 'Fresh potatoes 180 g, Green Garlic 20 g, Fumuri seasoning 5 g'],
        'truffle-parmesan-fries' => ['ingredients' => 'Potatoes 200 g, Green Garlic 20 g, parmesan 20 g, Fumuri seasoning 5 g, truffle cream 5 g'],
        'mac-and-cheese-garnitura' => ['ingredients' => 'Pasta 140 g, cheddar sauce 150 g, mozzarella 30 g'],
        'salata-coleslaw' => ['name' => 'Coleslaw'],
        'salata-de-castraveti-murati-cu-ceapa-murata' => ['name' => 'Pickled cucumber salad with pickled onion'],
        'salata-verde-cu-rosii-cherry-si-dressing-de-otet-balsamic' => ['name' => 'Green salad with cherry tomatoes and balsamic vinegar dressing'],
        'onion-rings-garnitura' => ['ingredients' => 'Breaded onion rings 130 g'],
        // Sosuri
        'sos-bbq-memphis' => ['name' => 'Memphis BBQ sauce'],
        'sos-romesco-ardei-copt' => ['name' => 'Romesco sauce (roasted pepper)'],
        'sos-green-garlic' => ['name' => 'Green Garlic sauce'],
        'sos-velvet-white' => ['name' => 'Velvet White sauce'],
        'sos-irish-cheddar' => ['name' => 'Irish Cheddar sauce'],
        'sos-fumuri' => ['name' => 'Fumuri sauce'],
        'sos-buffalo' => ['name' => 'Buffalo sauce'],
        'sos-secret' => ['name' => 'Secret sauce'],
        'sos-ranch' => ['name' => 'Ranch sauce'],
        // Desert
        'banana-split' => ['ingredients' => 'Banana, vanilla, chocolate and strawberry ice cream, whipped cream, chocolate sauce'],
        'fumuri-delight' => ['ingredients' => 'Milkshake of your choice (vanilla, chocolate or snickers) with whipped cream, waffle, kit kat, topping'],
        'brownie-cu-inghetata-de-vanilie' => ['name' => 'Brownie with vanilla ice cream'],
        // Racoritoare
        'apa-plata-minerala' => ['name' => 'Still / sparkling water'],
        'apa-plata-minerala-750-ml' => ['name' => 'Still / sparkling water 750 ml'],
        'cappy-portocale-piersica' => ['name' => 'Cappy orange / peach'],
        // Bauturi calde
        'ceai-teatales' => ['name' => 'Teatales tea', 'ingredients' => 'Lemon-mint / green / black / fruit / rooibos / ginger honey / exotic dreams / blueberry cream / herbal chai / red orange'],
        'ciocolata-calda' => ['name' => 'Hot chocolate', 'ingredients' => 'White / dark'],
        // Limonade
        'limonada-clasica' => ['name' => 'Classic lemonade', 'ingredients' => 'Freshly squeezed lemon juice, still / sparkling water, mint, lemon, ice, honey'],
        'oak-si-pear' => ['ingredients' => 'Pear purée, freshly squeezed lemon juice, honey, ginger, mint, Sprite'],
        'pit-stop-green' => ['ingredients' => 'Kiwi purée, freshly squeezed lemon juice, honey infusion with ginger and bay leaves, mint, Sprite'],
        'fire-si-passion' => ['ingredients' => 'Passion fruit purée, freshly squeezed lemon juice, honey, mint, sparkling water'],
        'black-smoke-berry' => ['ingredients' => 'Forest fruit purée, freshly squeezed lemon juice, honey, mint, sparkling water'],
        // Shake & Smoothie
        'banana-shake' => ['ingredients' => 'Milk, bananas, plant-based cream'],
        'passion-fruit-vanilla-shake' => ['ingredients' => 'Milk, plant-based cream, vanilla syrup, passion fruit purée'],
        'cherry-si-passion-fruit-slushie' => ['ingredients' => 'Apple juice, orange juice, cherry purée, passion fruit purée'],
        // Bere
        'leffe-blonda-bruna' => ['name' => 'Leffe blonde / brown'],
        'franziskaner-nefiltrata' => ['name' => 'Franziskaner unfiltered'],
        'madri-draft' => ['name' => 'Madri draught'],
        'stella-draft' => ['name' => 'Stella draught'],
        // Cocktails
        'hugo' => ['ingredients' => 'Prosecco, elderflower syrup, sparkling water, mint, garnish'],
        'mojito' => ['ingredients' => 'White rum, sugar syrup, lime, sparkling water'],
        'espresso-martini' => ['ingredients' => 'Vodka, Kahlúa, sugar syrup, 1 shot of coffee'],
        'pornstar-martini' => ['ingredients' => 'Vodka, passion fruit purée, lime'],
        'amaretto-sour' => ['ingredients' => 'Amaretto, freshly squeezed lemon juice, sugar syrup, egg white'],
        'margarita-spice-one' => ['ingredients' => 'Tequila, lime, sugar syrup / chilli flakes'],
        'burbon-trail' => ['ingredients' => 'Bourbon whiskey, sugar syrup, freshly squeezed lemon juice, egg white'],
        'old-trail' => ['ingredients' => 'Whiskey, sugar, Angostura bitters, orange bitters'],
        'backyard-bbq' => ['ingredients' => 'White rum, dark rum, almond syrup, freshly squeezed lime juice, agave nectar'],
        // Long Drinks
        'jagermeister-mix' => ['ingredients' => 'Jäger, cola / Santal apple / cranberry / orange / Hell'],
        'cuba-libre' => ['ingredients' => 'Spiced rum, lime, cola'],
        'vodka-mix' => ['ingredients' => 'Vodka, Santal orange / apple / cranberry / Hell'],
        'gin-tonic-pink-tonic' => ['ingredients' => 'Gin, Schweppes tonic / pink tonic, rosemary, lime, garnish'],
        'aperol-spritz' => ['ingredients' => 'Aperol, prosecco, sparkling water'],
        // Shots
        'rom' => ['name' => 'Rum'],
        // Campanii
        'ciolan-afumat' => ['name' => 'Smoked pork knuckle'],
    ],

    'option_group' => [
        'Adaugă la sandwich' => ['name' => 'Add to your sandwich'],
    ],

    'option' => [
        'Cartofi prăjiți' => ['name' => 'Fries'],
    ],

    'campaign' => [
        'platouri-craciun' => [
            'hero_title' => 'This Christmas, we tend the fire. You gather the family around the table.',
            'hero_subtitle' => 'FUMURI platters and smoked meats, prepared in the smoker and ready to set in the middle of the table. Pre-order online and pick up at the time you choose.',
            'intro_title' => 'Christmas dinner, without hours lost in the kitchen',
            'intro_text' => 'The meat sits in the smoke for many hours before it reaches you. You just choose the platters, the day and the pickup time.',
            'faq' => $faq,
            'seo_title' => 'Christmas platters in Târgu Mureș – pre-order online',
            'seo_description' => 'Christmas platters with FUMURI smoked meats: ribs, pulled pork, wings and sides. Pre-order online and pick up in the centre of Târgu Mureș.',
        ],
        'platouri-revelion' => [
            'name' => 'Slow-Fire New Year\'s Eve 2026',
            'hero_kicker' => 'New Year\'s Eve 2027',
            'hero_title' => 'You count the seconds to midnight. We counted the hours at the smoker.',
            'hero_subtitle' => 'FUMURI platters for your New Year\'s Eve party: smoked meats, sides and sauces, ready to serve. Pre-order online and pick up at the time you choose.',
            'intro_title' => 'Your party, our platters',
            'intro_text' => 'Choose the platters, add sides and sauces, then set the pickup day and time. We take care of the rest.',
            'faq' => $faq,
            'seo_title' => 'New Year\'s Eve platters in Târgu Mureș – pre-order online',
            'seo_description' => 'New Year\'s Eve platters with FUMURI smoked meats. Pre-order online, choose the pickup day and time in the centre of Târgu Mureș.',
        ],
    ],

    'media' => [
        'catalog/southern-combo.jpg' => ['alt' => 'FUMURI Southern Combo platter for two'],
        'catalog/kentucky-combo.jpg' => ['alt' => 'Kentucky Combo with wings and crispy chicken thigh'],
        'catalog/smoked-bbq-ribs-memphis.jpg' => ['alt' => 'Memphis smoked pork ribs with fries'],
        'catalog/buffalo-chicken-wings.jpg' => ['alt' => 'Buffalo chicken wings'],
        'catalog/quesabirria.jpg' => ['alt' => 'Quesabirria with beef consommé'],
        'catalog/mac-buffalo-chicken.jpg' => ['alt' => 'Buffalo Chicken mac and cheese'],
        'catalog/buffalo-kotkodak.jpg' => ['alt' => 'Buffalo Kotkodak loaded fries'],
        'catalog/mac-clasic.jpg' => ['alt' => 'Classic mac and cheese'],
        'catalog/csf-loaded-fries.jpg' => ['alt' => 'CSF loaded fries with cheddar, bacon and jalapeño'],
        'catalog/cheesy-pulled-pork.jpg' => ['alt' => 'Cheesy Pulled Pork sandwich'],
        'catalog/classic-burrito.jpg' => ['alt' => 'Classic Burrito with chili con carne'],
        'catalog/mac-kentucky.jpg' => ['alt' => 'Kentucky mac and cheese with crispy chicken'],
        'catalog/mac-mad-cow.jpg' => ['alt' => 'Mad Cow mac and cheese with birria and jalapeño'],
        'catalog/original-oklahoma-smash.jpg' => ['alt' => 'Original Oklahoma Smash burger'],
        'catalog/pulled-pork-feast.jpg' => ['alt' => 'Pulled Pork Feast loaded fries'],
        'catalog/pulled-pork-tennessee.jpg' => ['alt' => 'Pulled Pork Tennessee sandwich'],
        'catalog/smash-and-pull.jpg' => ['alt' => 'Smash and Pull burger'],
        'catalog/sweet-and-heat-pulled-pork.jpg' => ['alt' => 'Sweet & Heat Pulled Pork sandwich'],
        'catalog/sweet-smoke.jpg' => ['alt' => 'Sweet Smoke burger'],
        'catalog/mac-texas-chicken.jpg' => ['alt' => 'Texas Chicken mac and cheese'],
        'catalog/texas-kotkodak.jpg' => ['alt' => 'Texas Kotkodak loaded fries'],
        'catalog/transilvanene.jpg' => ['alt' => 'TransilvaNene loaded fries'],
        'catalog/truffle-shrimp-noblesse.jpg' => ['alt' => 'Truffle Shrimp Noblesse loaded fries'],
        'catalog/kentucky-crispy.jpg' => ['alt' => 'Kentucky Crispy sandwich'],
        'catalog/brownie.jpg' => ['alt' => 'Brownie with vanilla ice cream'],
        'catalog/ciolan-afumat.jpg' => ['alt' => 'Smoked pork knuckle on a bed of beans'],
        'site/smoker-pulpa.jpg' => ['alt' => 'Slow-smoked meat in the FUMURI smoker'],
        'site/smoker-coaste.jpg' => ['alt' => 'Pork ribs on the smoker grate'],
        'site/pitmaster.jpg' => ['alt' => 'The FUMURI pitmaster turning ribs in the smoker'],
        'site/afumaturi-blat.jpg' => ['alt' => 'Beef shank and turkey thigh smoked at FUMURI'],
        'site/ciolan.jpg' => ['alt' => 'FUMURI smoked pork knuckle'],
        'site/burger-ambient.jpg' => ['alt' => 'Pulled pork sandwich in the warm light of the restaurant'],
        'site/firma-fumuri.jpg' => ['alt' => 'The FUMURI illuminated sign - No smoke, no fun'],
        'site/bar-interior.jpg' => ['alt' => 'The bar at FUMURI restaurant'],
        'site/masa-burgeri.jpg' => ['alt' => 'A table with burgers at FUMURI'],
        'site/mac-selectie.jpg' => ['alt' => 'A selection of FUMURI mac and cheese'],
        'site/loaded-fries-selectie.jpg' => ['alt' => 'A selection of FUMURI loaded fries'],
        'site/burgeri-platou.jpg' => ['alt' => 'FUMURI burgers on a wooden board'],
        'site/terasa.jpg' => ['alt' => 'The terrace of FUMURI restaurant'],
        'site/terasa-seara.jpg' => ['alt' => 'The FUMURI terrace in the evening'],
        'site/catering-bufet.jpg' => ['alt' => 'FUMURI catering buffet'],
        'site/catering-platou.jpg' => ['alt' => 'Catering platter with cold cuts and cheeses'],
        'site/catering-sandwich.jpg' => ['alt' => 'FUMURI mini sandwiches at an event'],
        'site/food-truck.jpg' => ['alt' => 'FUMURI on Wheels at a festival'],
    ],
];
