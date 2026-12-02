<?php
/**
 * Traducerile implicite in maghiara ale paginilor de informare si juridice instalate odata cu site-ul.
 * Cheia este slug-ul paginii. Marcajele [[...]] se pastreaza exact ca in textul in romana.
 * Textele sunt traduceri fidele ale modelelor in romana; versiunea in romana ramane cea de referinta.
 */
return [
    'termeni-si-conditii' => [
        'title' => 'Általános szerződési feltételek',
        'body' => <<<'HTML'
<p>Ezt a weboldalt a(z) <strong>[[firma]]</strong> üzemelteti, adószám (CUI): [[cui]], cégjegyzékszám: [[reg_com]], székhely: [[sediu]] (a továbbiakban: „FUMURI”). Kapcsolat: [[telefon]], [[email]].</p>
<h2>1. Mit szabályoz ez a dokumentum</h2>
<p>Az alábbi feltételek a(z) [[site]] oldalon leadott összes rendelésre és előrendelésre vonatkoznak. A rendelés leadásával megerősíted, hogy elolvastad és elfogadod ezeket a feltételeket.</p>
<h2>2. Termékek és árak</h2>
<p>Az árak lejben értendők, és tartalmazzák az áfát. A súlyok az egyes termékeknél feltüntetett értékek. A fényképek szemléltető jellegűek; az ételek megjelenése kis mértékben eltérhet.</p>
<h2>3. A rendelés leadása</h2>
<p>A rendelést online lehet leadni, fiók nélkül. A szerződés akkor tekintendő megkötöttnek, amikor e-mailben megkapod a rendelés visszaigazolását. Fenntartjuk a jogot, hogy visszautasítsuk vagy töröljük azokat a rendeléseket, amelyeket nem tudunk teljesíteni (például kapacitáshiány miatt); ilyenkor felvesszük veled a kapcsolatot, és a kifizetett összegeket teljes egészében visszatérítjük.</p>
<h2>4. Előrendelések és átvételi idősávok</h2>
<p>Előrendelésnél kiválasztod a napot és az idősávot. Az egyes idősávokra felvehető rendelések száma korlátozott. Kérjük, tartsd be a választott idősávot.</p>
<h2>5. Fizetés</h2>
<p>Az elérhető fizetési módok a rendelés véglegesítésekor jelennek meg. A bankkártyás fizetéseket a fizetési szolgáltató biztonságosan dolgozza fel; a FUMURI nem tárolja a kártyaadatokat.</p>
<h2>6. Lemondás és visszatérítés</h2>
<p>A feltételeket a <a href="[[url:anulare-si-rambursare]]">Lemondás és visszatérítés</a> oldal részletezi.</p>
<h2>7. Allergének</h2>
<p>Az ételek allergéneket vagy azok nyomait tartalmazhatják. Részletek az <a href="[[url:alergeni]]">Allergének</a> oldalon.</p>
<h2>8. Panaszok és vitarendezés</h2>
<p>Írhatsz nekünk a(z) [[email]] címre, vagy hívhatsz a(z) [[telefon]] számon. A fogyasztók az Autoritatea Națională pentru Protecția Consumatorilor (Országos Fogyasztóvédelmi Hatóság, ANPC – <a href="https://anpc.ro" rel="noopener">anpc.ro</a>) szervhez fordulhatnak, az alternatív vitarendezés (SAL) érdekében is.</p>
<h2>9. Alkalmazandó jog</h2>
<p>Ezekre a feltételekre a román jog az irányadó.</p>
HTML,
    ],
    'politica-de-confidentialitate' => [
        'title' => 'Adatvédelmi szabályzat',
        'body' => <<<'HTML'
<p>Az adatkezelő a(z) <strong>[[firma]]</strong>, adószám (CUI): [[cui]], székhely: [[sediu]]. Adatvédelmi kapcsolat: [[email]].</p>
<h2>Milyen adatokat gyűjtünk</h2>
<ul>
<li><strong>Rendelésekhez:</strong> név, telefonszám, e-mail-cím és – csak kiszállítás esetén – a szállítási cím. Ezen adatok nélkül nem tudjuk teljesíteni a rendelést.</li>
<li><strong>Online fizetéshez:</strong> a fizetést a fizetési szolgáltató dolgozza fel; mi csak a fizetés visszaigazolását kapjuk meg, a kártyaadatokat nem.</li>
<li><strong>Technikai adatok:</strong> IP-cím és munkamenet-adatok, a biztonság és a visszaélések megelőzése érdekében.</li>
<li><strong>Elemzési és marketingcélú sütik:</strong> csak akkor, ha hozzájárulsz. Részletek a <a href="[[url:politica-de-cookies]]">Sütiszabályzatban</a>.</li>
</ul>
<h2>Miért és milyen jogalapon használjuk őket</h2>
<p>A szerződés teljesítése (a rendelés felvétele és teljesítése), jogi kötelezettségek (számviteli nyilvántartások), jogos érdek (a weboldal biztonsága) és hozzájárulás (kereskedelmi közlések, nem alapvető sütik).</p>
<h2>Meddig őrizzük meg őket</h2>
<p>A rendelések adatait az adó- és számviteli jogszabályokban előírt ideig őrizzük meg. A hozzájárulás alapján használt adatokat a hozzájárulás visszavonásáig őrizzük meg.</p>
<h2>Kinek továbbítjuk őket</h2>
<p>A tárhelyszolgáltatónak, a fizetési szolgáltatónak és az e-mail-szolgáltatónak, szigorúan a szolgáltatás működéséhez. Nem adjuk el az adataidat.</p>
<h2>A jogaid</h2>
<p>Jogod van a hozzáféréshez, a helyesbítéshez, a törléshez, a korlátozáshoz, az adathordozhatósághoz és a tiltakozáshoz, valamint ahhoz, hogy panaszt nyújts be az Autoritatea Națională de Supraveghere a Prelucrării Datelor cu Caracter Personal (Személyes Adatok Feldolgozását Felügyelő Országos Hatóság, ANSPDCP – <a href="https://www.dataprotection.ro" rel="noopener">dataprotection.ro</a>) szervhez. Bármilyen kéréssel írj nekünk a(z) [[email]] címre.</p>
HTML,
    ],
    'politica-de-cookies' => [
        'title' => 'Sütiszabályzat',
        'body' => <<<'HTML'
<p>A(z) [[site]] weboldal feltétlenül szükséges sütiket, valamint – kizárólag a hozzájárulásoddal – elemzési és marketingcélú sütiket használ.</p>
<h2>Feltétlenül szükséges sütik</h2>
<ul>
<li><strong>fumuri_sid</strong> – a munkameneted (a kosár és az űrlapok biztonsága). A böngésző bezárásakor törlődik.</li>
<li><strong>fumuri_consent</strong> – megjegyzi a sütikkel kapcsolatos beállításaidat (12 hónap).</li>
</ul>
<h2>Elemzési és marketingcélú sütik (nem kötelezők)</h2>
<p>Ha hozzájárulsz, használhatjuk a Google Analytics, a Google Ads és a Meta Pixel szolgáltatásokat, hogy megértsük, hogyan használják a weboldalt, és hogy mérjük a kampányokat. Hozzájárulás nélkül ezek a szolgáltatások nem helyeznek el sütiket.</p>
<h2>Hogyan módosíthatod a beállításaidat</h2>
<p>A választásodat bármikor módosíthatod az oldal láblécében található „Sütibeállítások” hivatkozással.</p>
HTML,
    ],
    'livrare-si-ridicare' => [
        'title' => 'Kiszállítás és átvétel',
        'body' => <<<'HTML'
<h2>Személyes átvétel</h2>
<p>A rendelést a FUMURI étteremben veheted át ([[adresa]]), a rendelés véglegesítésekor választott napon és idősávban. Kérjük, legyen nálad a rendelés száma.</p>
<h2>Kiszállítás</h2>
<p>Ha a kiszállítás elérhető, a lehetőség a rendelés véglegesítésekor jelenik meg, a lefedett területtel és a díjjal együtt. Jelenleg a kiszállítás elérhetősége a rendelési oldalon látható.</p>
<h2>Késés</h2>
<p>Ha nem tudsz megérkezni a választott idősávban, hívj minket a(z) [[telefon]] számon, hogy megoldást találjunk.</p>
HTML,
    ],
    'anulare-si-rambursare' => [
        'title' => 'Lemondás és visszatérítés',
        'body' => <<<'HTML'
<p>Az ételek romlandó, rendelésre készített élelmiszerek. A távollevők között kötött szerződésekre vonatkozó jogszabályok szerint az ilyen termékekre nem vonatkozik a 14 napos elállási jog.</p>
<h2>Előrendelés lemondása</h2>
<p>A lemondást telefonon kérheted, a(z) [[telefon]] számon. Azt a határidőt, ameddig a lemondás díjmentes, valamint az esetleges visszatartott összegeket az étterem határozza meg: <strong>[az adminisztrátor tölti ki]</strong>.</p>
<h2>Visszatérítések</h2>
<p>Az online kifizetett összegeket ugyanazzal a fizetési móddal térítjük vissza. A feldolgozási idő a kártyát kibocsátó banktól függ.</p>
<h2>Probléma a rendeléssel</h2>
<p>Ha valami nincs rendben a kapott termékekkel, még aznap jelezd nekünk a(z) [[telefon]] számon vagy a(z) [[email]] címen.</p>
HTML,
    ],
    'alergeni' => [
        'title' => 'Allergének',
        'body' => <<<'HTML'
<p>A FUMURI ételei olyan konyhában készülnek, ahol a következőket használják: glutént tartalmazó gabonafélék, tojás, tej, mustár, zeller, szója, hal, rákfélék, puhatestűek, diófélék, földimogyoró, szezám és szulfitok. A keresztszennyeződést nem tudjuk kizárni.</p>
<p>Minden terméknél fel vannak tüntetve az összetevők. Ahol az étterem megerősítette az allergének listáját, az a termék oldalán jelenik meg.</p>
<p>Ha ételallergiád vagy ételintoleranciád van, rendelés előtt hívj minket a(z) [[telefon]] számon.</p>
[[allergen_list]]
HTML,
    ],
    'informatii-consumatori' => [
        'title' => 'Fogyasztói tájékoztató',
        'body' => <<<'HTML'
<h2>A kereskedő adatai</h2>
<p><strong>[[firma]]</strong><br>Adószám (CUI): [[cui]]<br>Cégjegyzékszám: [[reg_com]]<br>Székhely: [[sediu]]<br>Telephely: [[adresa]]<br>Telefon: [[telefon]]<br>E-mail: [[email]]</p>
<h2>Fogyasztóvédelem</h2>
<p>Autoritatea Națională pentru Protecția Consumatorilor (Országos Fogyasztóvédelmi Hatóság, ANPC): <a href="https://anpc.ro" rel="noopener">anpc.ro</a>. Alternatív vitarendezés (SAL): <a href="https://anpc.ro/ce-este-sal/" rel="noopener">anpc.ro/ce-este-sal</a>.</p>
<h2>Az élelmiszerekre vonatkozó információk</h2>
<p>A megnevezés, a nettó mennyiség és az összetevők minden terméknél fel vannak tüntetve. Az allergénekre vonatkozó információk az <a href="[[url:alergeni]]">Allergének</a> oldalon találhatók. A tápértékadatokat kérésre közöljük: <strong>[az adminisztrátor erősíti meg]</strong>.</p>
HTML,
    ],
    'regulament-fumuri-club' => [
        'title' => 'A FUMURI Club szabályzata',
        'body' => <<<'HTML'
<p><strong>Szabályzatminta – a klub aktiválása előtt ellenőrizni és testre szabni kell.</strong></p>
<h2>1. Szervező</h2>
<p>A FUMURI Club a FUMURI étterem hűségprogramja, amelyet a(z) <strong>[[firma]]</strong> szervez, adószám (CUI): [[cui]], cégjegyzékszám: [[reg_com]], székhely: [[sediu]]. Kapcsolat: [[telefon]], [[email]].</p>
<h2>2. Csatlakozás</h2>
<p>Bármely, legalább 18 éves személy csatlakozhat a nevével és egy érvényes e-mail-címmel. A csatlakozás ingyenes. A fiókba e-mailben küldött hivatkozással lehet belépni, jelszó nélkül. Egy tagnak csak egy fiókja lehet.</p>
<h2>3. Pontok</h2>
<p>Pontok a(z) [[site]] oldalon, a fiók e-mail-címével leadott rendelésekért járnak, miután a rendelés lezárult (átadásra került). A számítás alapja a rendelés értéke, a szállítási díj és a FUMURI Club pénztárcából fizetett összeg nélkül. Az egy lej után járó pontok száma a <a href="[[url:club]]">FUMURI Club</a> oldalon látható. A törölt rendelésekért nem jár pont.</p>
<h2>4. Szintek és cashback</h2>
<p>A tag szintjét a rendelésekből szerzett pontok határozzák meg. Az egyes szintek küszöbértékei és a cashback százaléka – ahol van ilyen – a FUMURI Club oldalon láthatók. A cashback a rendelés lezárása után kerül a tag pénztárcájába.</p>
<h2>5. Pénztárca</h2>
<p>A pénztárca egyenlege kizárólag a(z) [[site]] oldalon leadott rendelések kifizetésére használható, a bejelentkezett tag által. Az egyenleg készpénzben nem vehető fel, és nem ruházható át másik fiókra. Ha egy pénztárcából fizetett rendelést törölnek, az összeg visszakerül a pénztárcába.</p>
<h2>6. Jutalmak</h2>
<p>A pontok a fiókban megjelenített jutalmakra válthatók be. Beváltáskor a tag egyszer használatos kuponkódot kap, a megjelenített értékkel, minimális rendelési értékkel és érvényességi idővel. A felhasznált pontok nem járnak vissza.</p>
<h2>7. Ajándékkártyák</h2>
<p>Az ajándékkártya értéke a kártyán szereplő kóddal tölthető fel a pénztárcába, egyetlen alkalommal. A kártyák érvényességi ideje a kibocsátáskor közölt időtartam.</p>
<h2>8. Ajánlások</h2>
<p>Minden tagnak van egy ajánlói hivatkozása. Az ajánlásért járó bónuszok – ha vannak – a FUMURI Club oldalon láthatók, és az ajánlott személy első lezárt rendelése után járnak. Az üdvözlő bónusz és az ajánlási bónusz csak azután jár, hogy a tag megerősítette az e-mail-címét azzal, hogy a kapott hivatkozással belépett a fiókba.</p>
<h2>9. Visszaélések</h2>
<p>A szervező kijavíthatja a hibából származó egyenlegeket, és felfüggesztheti a visszaélésszerűen használt fiókokat (több fiók, fiktív rendelések, saját magának szóló ajánlások).</p>
<h2>10. A pontok érvényessége és a program módosítása</h2>
<p>A pontok és a pénztárca egyenlegének érvényessége: <strong>[az adminisztrátor tölti ki]</strong>. A szervező módosíthatja vagy megszüntetheti a programot, ha erről a tagokat e-mailben és a weboldalon legalább <strong>[az adminisztrátor tölti ki]</strong> nappal korábban értesíti.</p>
<h2>11. Személyes adatok</h2>
<p>A fiók működéséhez a nevet, az e-mail-címet, a telefonszámot (ha a rendeléskor megadták) és a pontok előzményeit kezeljük. Részletek az <a href="[[url:politica-de-confidentialitate]]">Adatvédelmi szabályzatban</a>. Bármikor kérheted a fiók megszüntetését és az adatok törlését a(z) [[email]] címen.</p>
HTML,
    ],
];
