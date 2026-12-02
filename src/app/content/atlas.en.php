<?php
/**
 * FUMURI Meat Atlas - English version. Same keys and structure as atlas.php.
 * "name" is the English cut name; "intl" shows the Romanian butcher's name of the same cut.
 * Temperatures are internal temperatures measured with a probe; smoking times are indicative.
 */
return [
    'obraz' => [
        'name' => 'Cheek', 'intl' => 'Romanian: obraz', 'method' => 'Slow cooking',
        'where' => 'The chewing muscle, on the side of the head.',
        'character' => 'One of the hardest-working muscles in the animal: dense grain and a great deal of collagen. Tough when raw; cooked slowly it turns silky and intensely flavoured.',
        'cook' => 'Braised or slow-cooked in liquid for 3–4 hours, until it pulls apart with a fork. A classic base for barbacoa and tacos.',
        'smoke' => 'Smoked for 2–3 hours at 110–120 °C, then wrapped with a little liquid until it reaches 93–96 °C inside.',
    ],
    'gat' => [
        'name' => 'Neck', 'intl' => 'Romanian: gât', 'method' => 'Slow cooking',
        'where' => 'Between the head and the withers.',
        'character' => 'Flavourful meat with many layers of connective tissue, from a muscle that holds up the head all the time.',
        'cook' => 'Mince, soups, sour soups (ciorbă) and long stews. Not a cut for a quick steak.',
        'smoke' => 'It can be smoked low and slow and pulled like pulled beef, just like chuck: 93–96 °C inside.',
    ],
    'ceafa' => [
        'name' => 'Chuck and shoulder', 'intl' => 'Romanian: ceafă și spată', 'method' => 'Low and slow smoking',
        'where' => 'The top of the forequarter: the withers and the shoulder.',
        'character' => 'Good marbling, many muscle groups and plenty of collagen. Its ratio of meat to fat makes it the staple cut for burgers.',
        'cook' => 'Minced for burgers (around 20% fat), braised or slow-cooked. The end nearest the ribeye gives chuck eye, a good steak at a low price.',
        'smoke' => 'Chuck roast smoked at 110–125 °C for 6–8 hours, to 93–96 °C: it pulls into strands, like pulled beef.',
    ],
    'antricot' => [
        'name' => 'Rib and ribeye', 'intl' => 'Romanian: antricot', 'method' => 'Hot and fast grilling',
        'where' => 'The back, alongside the ribs, between the chuck and the striploin.',
        'character' => 'The most marbled steak. The “eye” of the muscle is surrounded by the cap (spinalis), the most tender and flavourful part. With a long bone it is called a tomahawk.',
        'cook' => 'Grill or a very hot pan. Medium-rare: 54–57 °C inside, then 5–10 minutes of rest.',
        'smoke' => 'Whole (prime rib): lightly smoked at 110–120 °C to 50–52 °C, then briefly browned over a hot fire (reverse sear).',
    ],
    'vrabioara' => [
        'name' => 'Striploin (sirloin)', 'intl' => 'Romanian: vrăbioară', 'method' => 'Hot and fast grilling',
        'where' => 'The back, in the loin area, after the last ribs.',
        'character' => 'Fine grain, a clean beef flavour and a rim of fat on the outside. Leaner than ribeye. With the bone and the tenderloin on the other side it becomes a T-bone or porterhouse.',
        'cook' => 'Grill or pan, 54–57 °C inside for medium-rare. The fat on the edge is browned first, holding the steak on its side.',
        'smoke' => 'Reverse sear: a short smoke at low temperature, then a crust over a hot fire.',
    ],
    'muschi' => [
        'name' => 'Tenderloin', 'intl' => 'Romanian: mușchi file', 'method' => 'Quick cooking',
        'where' => 'Under the striploin, inside the carcass, along the spine.',
        'character' => 'The most tender muscle, because it does almost no work. Very lean, with a delicate flavour. Chateaubriand is cut from the centre, filet mignon from the thin end.',
        'cook' => 'Quick cooking over a hot fire or in the oven, 52–55 °C inside. Being lean, it dries out fast once it goes past medium.',
        'smoke' => null,
    ],
    'chilota' => [
        'name' => 'Rump, top sirloin and picanha', 'intl' => 'Romanian: chilotă și rumstec', 'method' => 'Grill and skewer',
        'where' => 'The hip, between the striploin and the round.',
        'character' => 'Meat with a strong flavour and a somewhat firmer grain. The rump cap, with its thick layer of fat, is picanha. Tri-tip comes from the lower part.',
        'cook' => 'Picanha on a skewer or a thick steak on the grill, 54–57 °C. Always sliced across the grain.',
        'smoke' => 'Tri-tip and picanha take very well to a reverse sear: smoke to 50 °C, then a hot fire.',
    ],
    'pulpa' => [
        'name' => 'Round', 'intl' => 'Romanian: pulpă', 'method' => 'Oven roasting, sliced thin',
        'where' => 'The hind leg, above the shank.',
        'character' => 'Large, lean muscles with little fat and a long grain. Good flavour, but it toughens if overcooked.',
        'cook' => 'Oven roast served pink and sliced thin, schnitzel, carpaccio, tartare, pastrami and dried meat.',
        'smoke' => 'Smoked at 110–120 °C only to 55–57 °C and sliced very thin, like roast beef. It is not taken to pulled-beef temperatures.',
    ],
    'piept' => [
        'name' => 'Brisket', 'intl' => 'Romanian: piept', 'method' => 'Low and slow smoking',
        'where' => 'The lower part of the chest, between the front legs.',
        'character' => 'Two overlapping muscles: the flat, which is lean, and the point, fatty and marbled. It carries much of the animal’s weight, so it has a great deal of collagen.',
        'cook' => 'Boiled or braised for a long time; salted and spiced it becomes pastrami or corned beef.',
        'smoke' => 'The signature cut of Texas BBQ: 107–121 °C for 10–14 hours, until the probe slides in like butter, at 90–96 °C. At least an hour of rest before slicing, across the grain.',
    ],
    'coaste' => [
        'name' => 'Short ribs and plate', 'intl' => 'Romanian: coaste', 'method' => 'Low and slow smoking',
        'where' => 'Under the ribeye, on the lower part of the rib cage.',
        'character' => 'Thick meat on the bone, with plenty of intramuscular fat and collagen. Very intense flavour. This is also where skirt comes from, the thin strip used for fajitas.',
        'cook' => 'Braised in wine or beer for 3–4 hours. Skirt: very briefly, over a very hot fire, sliced across the grain.',
        'smoke' => 'Beef short ribs: 120–135 °C for 6–8 hours, to 93–96 °C. The meat pulls back on the bone and comes away easily.',
    ],
    'fleica' => [
        'name' => 'Flank (bavette)', 'intl' => 'Romanian: fleică', 'method' => 'Hot and fast grilling',
        'where' => 'The belly, under the striploin, behind the ribs.',
        'character' => 'A flat, lean muscle with a long and very visible grain. Pronounced beef flavour. It takes marinades well.',
        'cook' => 'Marinated and seared briefly over a very hot fire, medium at most (55–57 °C). Sliced thin, across the grain, otherwise it stays stringy.',
        'smoke' => null,
    ],
    'rasol' => [
        'name' => 'Shank', 'intl' => 'Romanian: rasol', 'method' => 'Slow cooking',
        'where' => 'The lower part of the legs, front and hind.',
        'character' => 'A very hard-working muscle, full of tendons, around a marrow bone. The melted collagen gives soup body and sauces a sheen.',
        'cook' => 'Boiled for soup and boiled beef, or braised for 3–4 hours (osso buco), until it comes off the bone.',
        'smoke' => 'Whole, on the bone (“Thor’s hammer”): smoked for 3–4 hours, then braised covered to 95–98 °C.',
    ],
    'coada' => [
        'name' => 'Oxtail', 'intl' => 'Romanian: coadă', 'method' => 'Slow cooking',
        'where' => 'The tail vertebrae, cut into segments.',
        'character' => 'Little meat, a lot of bone and a great deal of gelatin. It makes the richest sauces and soups.',
        'cook' => 'Stew or soup, at least 3–4 hours over a low heat, until the meat falls off the bone.',
        'smoke' => 'A few hours of smoke before braising add depth to the sauce.',
    ],
];
