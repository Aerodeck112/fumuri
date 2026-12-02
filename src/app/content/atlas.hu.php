<?php
/**
 * FUMURI Meat Atlas - magyar valtozat. Ugyanazok a kulcsok es szerkezet, mint az atlas.php fajlban.
 * A "name" a magyar hentes-megnevezes, az "intl" a nemzetkozi (angol) megfelelo.
 * A homersekletek maghomersekletek; a fustolesi idok tajekoztato jelleguek.
 */
return [
    'obraz' => [
        'name' => 'Pofa', 'intl' => 'beef cheek', 'method' => 'Lassú főzés',
        'where' => 'A rágóizom, a fej oldalán.',
        'character' => 'Az állat egyik legtöbbet dolgozó izma: sűrű rostok és nagyon sok kollagén. Nyersen kemény; lassan elkészítve selymes és intenzív ízű lesz.',
        'cook' => 'Párolva vagy folyadékban lassan főzve, 3–4 órán át, amíg villával szétszedhető. A barbacoa és a taco klasszikus alapja.',
        'smoke' => '2–3 órán át füstölve 110–120 °C-on, majd kevés folyadékkal becsomagolva 93–96 °C-os maghőmérsékletig.',
    ],
    'gat' => [
        'name' => 'Nyak', 'intl' => 'neck', 'method' => 'Lassú főzés',
        'where' => 'A fej és a mar között.',
        'character' => 'Ízes hús, sok kötőszöveti réteggel, olyan izomból, amely folyamatosan a fejet tartja.',
        'cook' => 'Darált húsnak, levesekbe, csorbába és hosszan főtt ragukba való. Nem gyors steaknek való darab.',
        'smoke' => 'Lassan füstölhető és pulled beefként szálaira szedhető, akárcsak a tarja: 93–96 °C-os maghőmérsékletig.',
    ],
    'ceafa' => [
        'name' => 'Tarja és lapocka', 'intl' => 'chuck, shoulder', 'method' => 'Lassú füstölés',
        'where' => 'Az elülső negyed felső része: a mar és a váll.',
        'character' => 'Jó márványozottság, sok izomcsoport és sok kollagén. A hús és a zsír aránya miatt ez a burgerek alapdarabja.',
        'cook' => 'Burgerhez darálva (körülbelül 20% zsírral), párolva vagy lassan főzve. A rostélyos felőli végéből vágják a chuck eye-t, amely jó steak alacsony áron.',
        'smoke' => 'Chuck roast 110–125 °C-on füstölve, 6–8 órán át, 93–96 °C-ig: szálaira szedhető, mint a pulled beef.',
    ],
    'antricot' => [
        'name' => 'Rostélyos', 'intl' => 'rib, ribeye', 'method' => 'Grillezés nagy lángon',
        'where' => 'A hát, a bordák vonalában, a tarja és a hátszín között.',
        'character' => 'A leginkább márványozott steak. Az izom „szemét” a fedő (spinalis) veszi körül, ez a legomlósabb és legízletesebb rész. Hosszú csonttal tomahawknak hívják.',
        'cook' => 'Grillen vagy nagyon forró serpenyőben. Medium rare: 54–57 °C-os maghőmérséklet, majd 5–10 perc pihentetés.',
        'smoke' => 'Egészben (prime rib): enyhén füstölve 110–120 °C-on 50–52 °C-ig, majd röviden, nagy lángon megpirítva (reverse sear).',
    ],
    'vrabioara' => [
        'name' => 'Hátszín', 'intl' => 'striploin, sirloin', 'method' => 'Grillezés nagy lángon',
        'where' => 'A hát ágyéki része, az utolsó bordák után.',
        'character' => 'Finom rostok, tiszta marhahúsíz és zsírszegély a külső oldalon. Soványabb, mint a rostélyos. Csonttal és a túloldalon a bélszínnel együtt T-bone vagy porterhouse lesz belőle.',
        'cook' => 'Grillen vagy serpenyőben, medium rare-hez 54–57 °C-os maghőmérsékletig. Először a szélén lévő zsírt pirítjuk meg, a steaket az élére állítva.',
        'smoke' => 'Reverse sear: rövid füstölés alacsony hőmérsékleten, majd kéreg nagy lángon.',
    ],
    'muschi' => [
        'name' => 'Bélszín', 'intl' => 'tenderloin', 'method' => 'Rövid sütés',
        'where' => 'A hátszín alatt, a test belsejében, a gerinc mentén.',
        'character' => 'A legomlósabb izom, mert szinte nem dolgozik. Nagyon sovány, finom ízű. A közepéből vágják a chateaubriand-t, a vékony végéből a filet mignont.',
        'cook' => 'Rövid sütés nagy lángon vagy sütőben, 52–55 °C-os maghőmérsékletig. Mivel sovány, gyorsan kiszárad, ha túllépi a medium fokozatot.',
        'smoke' => null,
    ],
    'chilota' => [
        'name' => 'Fartő', 'intl' => 'rump, top sirloin, picanha', 'method' => 'Grill és nyárs',
        'where' => 'A csípő, a hátszín és a comb között.',
        'character' => 'Erőteljes ízű hús, valamivel feszesebb rostokkal. A fartő fedője, vastag zsírrétegével, a picanha. Az alsó részéből származik a tri-tip.',
        'cook' => 'Picanha nyárson vagy vastag steak grillen, 54–57 °C. Mindig a rostokra merőlegesen szeletelve.',
        'smoke' => 'A tri-tip és a picanha nagyon jól működik reverse searrel: füstölés 50 °C-ig, majd nagy láng.',
    ],
    'pulpa' => [
        'name' => 'Comb', 'intl' => 'round', 'method' => 'Sütő és vékony szeletelés',
        'where' => 'A hátsó láb, a lábszár fölött.',
        'character' => 'Nagy, sovány izmok, kevés zsírral és hosszú rostokkal. Jó ízű, de megkeményedik, ha túl sokáig készül.',
        'cook' => 'Sütőben sült pecsenye rózsaszínre sütve és vékonyra szeletelve, rántott szelet, carpaccio, tatár, pastrami és szárított hús.',
        'smoke' => '110–120 °C-on füstölve, de csak 55–57 °C-ig, és nagyon vékonyra szeletelve, mint a roast beef. Nem visszük fel a pulled beef hőmérsékletére.',
    ],
    'piept' => [
        'name' => 'Szegy', 'intl' => 'brisket', 'method' => 'Lassú füstölés',
        'where' => 'A mellkas alsó része, az elülső lábak között.',
        'character' => 'Két egymáson fekvő izom: a lapos rész (flat), amely sovány, és a csúcs (point), amely zsíros és márványozott. Az állat súlyának nagy részét tartja, ezért nagyon sok benne a kollagén.',
        'cook' => 'Hosszan főzve vagy párolva; besózva és fűszerezve pastrami vagy corned beef lesz belőle.',
        'smoke' => 'A texasi BBQ jelképes darabja: 107–121 °C, 10–14 óra, amíg a hőmérő tűje úgy csúszik bele, mint a vajba, 90–96 °C-on. Szeletelés előtt legalább egy óra pihentetés; a rostokra merőlegesen vágjuk.',
    ],
    'coaste' => [
        'name' => 'Oldalas', 'intl' => 'short ribs, plate', 'method' => 'Lassú füstölés',
        'where' => 'A rostélyos alatt, a mellkas alsó részén.',
        'character' => 'Vastag, csontos hús, sok izmon belüli zsírral és kollagénnel. Nagyon intenzív ízű. Innen származik a skirt is, a fajitashoz használt vékony csík.',
        'cook' => 'Borban vagy sörben párolva, 3–4 órán át. Skirt: nagyon röviden, nagyon nagy lángon, a rostokra merőlegesen szeletelve.',
        'smoke' => 'Beef short ribs: 120–135 °C, 6–8 óra, 93–96 °C-ig. A hús visszahúzódik a csonton, és könnyen leválik róla.',
    ],
    'fleica' => [
        'name' => 'Hasaalja', 'intl' => 'flank, bavette', 'method' => 'Grillezés nagy lángon',
        'where' => 'A has, a hátszín alatt, a bordák mögött.',
        'character' => 'Lapos, sovány izom, hosszú és jól látható rostokkal. Kifejezett marhahúsíz. Jól felveszi a pácot.',
        'cook' => 'Pácolva és röviden, nagyon nagy lángon sütve, legfeljebb medium fokozatig (55–57 °C). Vékonyra, a rostokra merőlegesen szeletelve, különben rágós marad.',
        'smoke' => null,
    ],
    'rasol' => [
        'name' => 'Lábszár', 'intl' => 'shank', 'method' => 'Lassú főzés',
        'where' => 'A lábak alsó része, elöl és hátul.',
        'character' => 'Sokat dolgozó izom, tele ínakkal, egy velős csont körül. A kiolvadt kollagén testet ad a levesnek és fényt a szószoknak.',
        'cook' => 'Levesnek és főtt húsnak főzve, vagy 3–4 órán át párolva (osso buco), amíg leválik a csontról.',
        'smoke' => 'Egészben, csonton („Thor’s hammer”): 3–4 órán át füstölve, majd lefedve párolva 95–98 °C-ig.',
    ],
    'coada' => [
        'name' => 'Marhafarok', 'intl' => 'oxtail', 'method' => 'Lassú főzés',
        'where' => 'A farokcsigolyák, darabokra vágva.',
        'character' => 'Kevés hús, sok csont és nagyon sok zselatin. Ebből készülnek a legsűrűbb szószok és levesek.',
        'cook' => 'Ragu vagy leves, legalább 3–4 órán át kis lángon, amíg a hús leesik a csontról.',
        'smoke' => 'Párolás előtt néhány óra füst mélységet ad a szósznak.',
    ],
];
