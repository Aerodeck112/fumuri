<?php /** FUMURI Smoke Lab: cum functioneaza afumarea lenta. Continut documentat (Texas A&M Meat Science, Modernist Cuisine, AmazingRibs). */ ?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl">Smoke Lab</h1>
    <p class="page-head__lead">Afumarea lentă pare magie, dar este fizică și chimie făcute cu răbdare. Șase lucruri se întâmplă în smoker între momentul în care intră carnea crudă și cel în care se desface singură.</p>
  </div>
</header>

<div class="wrap brand-split">
  <div data-depth><?= picture('site/smoker-coaste.jpg', 'Coaste de porc pe grătarul smokerului', '(min-width: 900px) 46vw, 100vw') ?></div>
  <div>
    <h2>Low &amp; slow, pe scurt</h2>
    <p>Temperatură mică, timp lung, fum curat. Carnea stă ore întregi într-o cameră de fum ținută la 107–135 °C, mult sub temperatura unui grătar. Nu se frige: se transformă încet, de la exterior spre interior.</p>
    <p>Metoda a apărut tocmai pentru bucățile tari și ieftine – piept, ceafă, coaste – care la foc iute rămân de nemestecat. Vezi în <a href="<?= e(url('/meat-atlas')) ?>">Meat Atlas</a> care sunt și de ce.</p>
  </div>
</div>

<div class="wrap lab-steps">
  <section>
    <h2>Lemnul</h2>
    <p>Gustul de fum vine din arderea lemnului de esență tare, bine uscat. <strong>Stejarul și fagul</strong> dau un fum mediu spre puternic, potrivit pentru vită. <strong>Pomii fructiferi</strong> – măr, cireș, prun – dau un fum mai dulce și mai blând, bun pentru porc și pui; cireșul adaugă și o culoare roșiatică. Hickory și mesquite, clasicele americane, sunt cele mai intense.</p>
    <p>Rășinoasele (brad, pin) nu se folosesc: fumul lor este amar și lasă gust de rășină. Fumul bun este subțire și albăstrui. Fumul alb și gros înseamnă ardere incompletă și dă gust acru.</p>
  </section>
  <section>
    <h2>Temperatura</h2>
    <p>În bucățile muncite, fibrele sunt legate cu <strong>colagen</strong>. Peste aproximativ 70 °C, colagenul începe să se transforme în gelatină, dar procesul durează ore. La temperatură mică, carnea are timp să treacă prin această transformare fără ca exteriorul să se ardă și fără să piardă toată apa.</p>
    <p>În același timp, grăsimea dintre fibre se topește și unge carnea din interior. De aceea un piept afumat corect este suculent deși a ajuns la 90–96 °C, mult peste temperatura unei fripturi.</p>
  </section>
  <section>
    <h2>Platoul („the stall”)</h2>
    <p>Pe la 65–75 °C în interior, temperatura cărnii se oprește din urcat, uneori pentru câteva ore. Cauza este <strong>răcirea prin evaporare</strong>: apa care iese la suprafață se evaporă și răcește carnea exact cât o încălzește smokerul – același mecanism ca transpirația.</p>
    <p>Platoul trece singur când suprafața se usucă. Poate fi scurtat prin învelirea cărnii în hârtie de măcelărie sau folie („Texas crutch”), care oprește evaporarea. Hârtia păstrează mai bine crusta decât folia.</p>
  </section>
  <section>
    <h2>Crusta („bark”)</h2>
    <p>Crusta închisă la culoare, aproape neagră, nu este arsură. Se formează când suprafața se usucă, iar condimentele (sare, piper, boia) se leagă cu proteinele din carne și cu particulele de fum. Reacțiile Maillard și polimerizarea grăsimilor o întăresc și îi dau gust.</p>
    <p>O crustă bună are nevoie de aer uscat și de timp. De aceea carnea se învelește abia după ce crusta s-a fixat și nu se mai ia pe deget.</p>
  </section>
  <section>
    <h2>Inelul de fum</h2>
    <p>Stratul roz de sub crustă este <strong>inelul de fum</strong>. Arderea lemnului produce oxid de azot, care pătrunde câțiva milimetri în carne și se leagă de mioglobină, fixându-i culoarea roz – aceeași reacție care dă culoarea mezelurilor.</p>
    <p>Inelul arată că acea carne a stat în fum adevărat. Nu are gust propriu și nu spune nimic despre cât de gătită este: carnea afumată poate fi roz și complet făcută.</p>
  </section>
  <section>
    <h2>Odihna</h2>
    <p>Scoasă din smoker, o bucată mare continuă să se gătească din căldura proprie, iar sucurile sunt încă subțiri și mobile. Tăiată imediat, își lasă zeama pe tocător.</p>
    <p>Ținută învelită cel puțin o oră – un piept întreg, chiar două sau trei – gelatina se îngroașă și carnea își păstrează sucul la feliere. Odihna face parte din gătit, nu este timp pierdut.</p>
  </section>
</div>

<section class="band band--intro">
  <div class="wrap">
    <h2 class="h-display h-display--sm">Temperaturi de referință</h2>
    <p class="band__lead">Valori orientative pentru afumare lentă. Timpul depinde de grosimea bucății, nu doar de greutate: se gătește până la temperatură și la textură, nu la ceas.</p>
    <div class="table-scroll">
      <table class="temps">
        <thead><tr><th scope="col">Preparat</th><th scope="col">În smoker</th><th scope="col">Durată</th><th scope="col">Gata la (în interior)</th></tr></thead>
        <tbody>
          <tr><td>Piept de vită (brisket)</td><td>107–121 °C</td><td>10–14 ore</td><td>90–96 °C, sonda intră fără rezistență</td></tr>
          <tr><td>Pulled pork (ceafă sau spată de porc)</td><td>107–121 °C</td><td>8–12 ore</td><td>93–96 °C, osul iese curat</td></tr>
          <tr><td>Coaste de porc</td><td>107–121 °C</td><td>4–6 ore</td><td>88–95 °C, carnea s-a retras de pe os</td></tr>
          <tr><td>Coaste de vită (short ribs)</td><td>120–135 °C</td><td>6–8 ore</td><td>93–96 °C</td></tr>
          <tr><td>Pui</td><td>135–160 °C</td><td>1,5–3 ore</td><td>74 °C în piept, peste 80 °C în pulpă</td></tr>
          <tr><td>Cârnați proaspeți</td><td>107–121 °C</td><td>1,5–2,5 ore</td><td>71 °C</td></tr>
        </tbody>
      </table>
    </div>
    <p class="band__lead">Siguranță alimentară: carnea de pasăre trebuie să atingă 74 °C în interior, carnea tocată 71 °C, iar bucățile întregi de porc și vită cel puțin 63 °C, urmate de trei minute de odihnă.</p>
    <p style="margin-top:1.6rem"><a class="btn btn--primary" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a> <a class="btn btn--ghost" href="<?= e(url('/meat-atlas')) ?>">Meat Atlas</a></p>
  </div>
</section>
