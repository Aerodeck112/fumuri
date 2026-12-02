<?php /** FUMURI Smoke Lab: cum functioneaza afumarea lenta. Continut documentat (Texas A&M Meat Science, Modernist Cuisine, AmazingRibs). */ ?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl">Smoke Lab</h1>
    <p class="page-head__lead">A lassú füstölés varázslatnak tűnik, pedig türelemmel végzett fizika és kémia. Hat dolog történik a smokerben attól a pillanattól, hogy a nyers hús bekerül, addig, amíg magától szétesik.</p>
  </div>
</header>

<div class="wrap brand-split">
  <div data-depth><?= picture('site/smoker-coaste.jpg', 'Sertésoldalas a smoker rácsán', '(min-width: 900px) 46vw, 100vw') ?></div>
  <div>
    <h2>Low &amp; slow, röviden</h2>
    <p>Alacsony hőmérséklet, hosszú idő, tiszta füst. A hús órákon át áll egy 107–135 °C-on tartott füstkamrában, jóval a grill hőmérséklete alatt. Nem sül: lassan alakul át, kívülről befelé.</p>
    <p>A módszer éppen a kemény és olcsó darabok – szegy, tarja, oldalas – miatt született, amelyek nagy lángon rághatatlanok maradnak. A <a href="<?= e(url('/meat-atlas')) ?>">Meat Atlas</a> megmutatja, melyek ezek és miért.</p>
  </div>
</div>

<div class="wrap lab-steps">
  <section>
    <h2>A fa</h2>
    <p>A füstös íz a jól kiszárított keményfa égéséből származik. <strong>A tölgy és a bükk</strong> közepes vagy erős füstöt ad, amely a marhához illik. <strong>A gyümölcsfák</strong> – alma, cseresznye, szilva – édesebb és lágyabb füstöt adnak, amely sertéshez és csirkéhez jó; a cseresznye vöröses színt is ad. A hickory és a mesquite, az amerikai klasszikusok, a legintenzívebbek.</p>
    <p>A tűlevelűeket (jegenyefenyő, erdeifenyő) nem használjuk: a füstjük keserű, és gyantaízt hagy. A jó füst vékony és kékes. A fehér, sűrű füst tökéletlen égést jelent, és savanykás ízt ad.</p>
  </section>
  <section>
    <h2>A hőmérséklet</h2>
    <p>A sokat dolgozó darabokban a rostokat <strong>kollagén</strong> köti össze. Körülbelül 70 °C fölött a kollagén zselatinná kezd alakulni, de a folyamat órákig tart. Alacsony hőmérsékleten a húsnak van ideje végigmenni ezen az átalakuláson anélkül, hogy a külseje megégne, és anélkül, hogy minden vizét elveszítené.</p>
    <p>Közben a rostok közötti zsír megolvad, és belülről kenegeti a húst. Ezért szaftos a helyesen füstölt szegy, pedig elérte a 90–96 °C-ot, ami jóval egy steak hőmérséklete fölött van.</p>
  </section>
  <section>
    <h2>A megtorpanás („the stall”)</h2>
    <p>Úgy 65–75 °C-os maghőmérsékletnél a hús hőmérséklete megáll, néha több órára. Az ok a <strong>párolgási hűlés</strong>: a felszínre kijutó víz elpárolog, és pontosan annyira hűti a húst, amennyire a smoker melegíti – ugyanaz a mechanizmus, mint az izzadás.</p>
    <p>A megtorpanás magától elmúlik, amikor a felszín megszárad. Lerövidíthető, ha a húst hentespapírba vagy fóliába csomagoljuk („Texas crutch”), ami megállítja a párolgást. A papír jobban megőrzi a kérget, mint a fólia.</p>
  </section>
  <section>
    <h2>A kéreg („bark”)</h2>
    <p>A sötét, szinte fekete kéreg nem égés. Akkor alakul ki, amikor a felszín megszárad, és a fűszerek (só, bors, paprika) összekapcsolódnak a hús fehérjéivel és a füst részecskéivel. A Maillard-reakciók és a zsírok polimerizációja megkeményítik, és ízt adnak neki.</p>
    <p>A jó kéreghez száraz levegő és idő kell. Ezért a húst csak azután csomagoljuk be, hogy a kéreg megszilárdult, és már nem marad az ujjunkon.</p>
  </section>
  <section>
    <h2>A füstgyűrű</h2>
    <p>A kéreg alatti rózsaszín réteg a <strong>füstgyűrű</strong>. A fa égése nitrogén-monoxidot termel, amely néhány milliméter mélyen behatol a húsba, és a mioglobinhoz kötődve rögzíti annak rózsaszín színét – ugyanez a reakció adja a felvágottak színét.</p>
    <p>A gyűrű azt mutatja, hogy a hús valódi füstben állt. Saját íze nincs, és semmit sem árul el arról, mennyire készült el a hús: a füstölt hús lehet rózsaszín és teljesen átsült egyszerre.</p>
  </section>
  <section>
    <h2>A pihentetés</h2>
    <p>A smokerből kivéve a nagy darab a saját hőjétől tovább készül, a szaftja pedig még híg és mozgékony. Azonnal felvágva a vágódeszkán hagyja a levét.</p>
    <p>Ha legalább egy órán át becsomagolva tartjuk – egy egész szegyet akár két-három órán át –, a zselatin besűrűsödik, és a hús szeleteléskor megtartja a szaftját. A pihentetés a sütés része, nem elvesztegetett idő.</p>
  </section>
</div>

<section class="band band--intro">
  <div class="wrap">
    <h2 class="h-display h-display--sm">Irányadó hőmérsékletek</h2>
    <p class="band__lead">Tájékoztató értékek lassú füstöléshez. Az idő a darab vastagságától függ, nem csak a súlyától: hőmérsékletre és állagra készítjük, nem órára.</p>
    <div class="table-scroll">
      <table class="temps">
        <thead><tr><th scope="col">Étel</th><th scope="col">A smokerben</th><th scope="col">Időtartam</th><th scope="col">Kész (maghőmérséklet)</th></tr></thead>
        <tbody>
          <tr><td>Marhaszegy (brisket)</td><td>107–121 °C</td><td>10–14 óra</td><td>90–96 °C, a hőmérő tűje ellenállás nélkül csúszik bele</td></tr>
          <tr><td>Pulled pork (sertéstarja vagy -lapocka)</td><td>107–121 °C</td><td>8–12 óra</td><td>93–96 °C, a csont tisztán kihúzható</td></tr>
          <tr><td>Sertésoldalas</td><td>107–121 °C</td><td>4–6 óra</td><td>88–95 °C, a hús visszahúzódott a csontról</td></tr>
          <tr><td>Marhaoldalas (short ribs)</td><td>120–135 °C</td><td>6–8 óra</td><td>93–96 °C</td></tr>
          <tr><td>Csirke</td><td>135–160 °C</td><td>1,5–3 óra</td><td>74 °C a mellben, 80 °C fölött a combban</td></tr>
          <tr><td>Friss kolbász</td><td>107–121 °C</td><td>1,5–2,5 óra</td><td>71 °C</td></tr>
        </tbody>
      </table>
    </div>
    <p class="band__lead">Élelmiszer-biztonság: a baromfihúsnak belül el kell érnie a 74 °C-ot, a darált húsnak a 71 °C-ot, az egész sertés- és marhahúsdaraboknak pedig legalább a 63 °C-ot, amit három perc pihentetés követ.</p>
    <p style="margin-top:1.6rem"><a class="btn btn--primary" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a> <a class="btn btn--ghost" href="<?= e(url('/meat-atlas')) ?>">Meat Atlas</a></p>
  </div>
</section>
