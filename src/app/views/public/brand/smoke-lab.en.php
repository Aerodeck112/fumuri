<?php /** FUMURI Smoke Lab: cum functioneaza afumarea lenta. Continut documentat (Texas A&M Meat Science, Modernist Cuisine, AmazingRibs). */ ?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl">Smoke Lab</h1>
    <p class="page-head__lead">Low and slow smoking looks like magic, but it is physics and chemistry done with patience. Six things happen in the smoker between the moment the raw meat goes in and the moment it falls apart on its own.</p>
  </div>
</header>

<div class="wrap brand-split">
  <div data-depth><?= picture('site/smoker-coaste.jpg', 'Pork ribs on the smoker grate', '(min-width: 900px) 46vw, 100vw') ?></div>
  <div>
    <h2>Low &amp; slow, in short</h2>
    <p>Low temperature, long time, clean smoke. The meat spends hours in a smoke chamber held at 107–135 °C, far below the temperature of a grill. It does not roast: it changes slowly, from the outside in.</p>
    <p>The method came about precisely for the tough, cheap cuts – brisket, chuck, ribs – that stay unchewable over a hot fire. See which they are, and why, in the <a href="<?= e(url('/meat-atlas')) ?>">Meat Atlas</a>.</p>
  </div>
</div>

<div class="wrap lab-steps">
  <section>
    <h2>The wood</h2>
    <p>The smoke flavour comes from burning well-seasoned hardwood. <strong>Oak and beech</strong> give a medium to strong smoke, well suited to beef. <strong>Fruit trees</strong> – apple, cherry, plum – give a sweeter, milder smoke, good for pork and chicken; cherry also adds a reddish colour. Hickory and mesquite, the American classics, are the most intense.</p>
    <p>Softwoods (fir, pine) are not used: their smoke is bitter and leaves a taste of resin. Good smoke is thin and bluish. Thick white smoke means incomplete combustion and gives a sour taste.</p>
  </section>
  <section>
    <h2>The temperature</h2>
    <p>In hard-working cuts, the fibres are bound together with <strong>collagen</strong>. Above roughly 70 °C, collagen starts turning into gelatin, but the process takes hours. At a low temperature, the meat has time to go through this change without the outside burning and without losing all its water.</p>
    <p>At the same time, the fat between the fibres melts and bastes the meat from the inside. That is why a properly smoked brisket is juicy even though it has reached 90–96 °C, far above the temperature of a steak.</p>
  </section>
  <section>
    <h2>The stall</h2>
    <p>At around 65–75 °C inside, the temperature of the meat stops rising, sometimes for several hours. The cause is <strong>evaporative cooling</strong>: the water that comes to the surface evaporates and cools the meat exactly as fast as the smoker heats it – the same mechanism as sweating.</p>
    <p>The stall passes on its own once the surface dries. It can be shortened by wrapping the meat in butcher paper or foil (the “Texas crutch”), which stops the evaporation. Paper preserves the bark better than foil.</p>
  </section>
  <section>
    <h2>The bark</h2>
    <p>The dark, almost black crust is not a burn. It forms when the surface dries and the seasoning (salt, pepper, paprika) bonds with the proteins in the meat and with the smoke particles. Maillard reactions and the polymerisation of fats harden it and give it flavour.</p>
    <p>A good bark needs dry air and time. That is why the meat is wrapped only after the bark has set and no longer comes off on your finger.</p>
  </section>
  <section>
    <h2>The smoke ring</h2>
    <p>The pink layer under the bark is the <strong>smoke ring</strong>. Burning wood produces nitric oxide, which penetrates a few millimetres into the meat and binds to myoglobin, fixing its pink colour – the same reaction that gives cured meats their colour.</p>
    <p>The ring shows that the meat sat in real smoke. It has no flavour of its own and says nothing about how cooked the meat is: smoked meat can be pink and fully done.</p>
  </section>
  <section>
    <h2>The rest</h2>
    <p>Once out of the smoker, a large cut keeps cooking from its own heat, and the juices are still thin and mobile. Sliced straight away, it leaves its juice on the cutting board.</p>
    <p>Kept wrapped for at least an hour – a whole brisket, even two or three – the gelatin thickens and the meat holds its juice when sliced. The rest is part of the cooking, not wasted time.</p>
  </section>
</div>

<section class="band band--intro">
  <div class="wrap">
    <h2 class="h-display h-display--sm">Reference temperatures</h2>
    <p class="band__lead">Indicative values for low and slow smoking. The time depends on the thickness of the cut, not only on its weight: you cook to temperature and texture, not to the clock.</p>
    <div class="table-scroll">
      <table class="temps">
        <thead><tr><th scope="col">Dish</th><th scope="col">In the smoker</th><th scope="col">Time</th><th scope="col">Done at (internal)</th></tr></thead>
        <tbody>
          <tr><td>Beef brisket</td><td>107–121 °C</td><td>10–14 hours</td><td>90–96 °C, the probe goes in without resistance</td></tr>
          <tr><td>Pulled pork (pork neck or shoulder)</td><td>107–121 °C</td><td>8–12 hours</td><td>93–96 °C, the bone pulls out clean</td></tr>
          <tr><td>Pork ribs</td><td>107–121 °C</td><td>4–6 hours</td><td>88–95 °C, the meat has pulled back from the bone</td></tr>
          <tr><td>Beef short ribs</td><td>120–135 °C</td><td>6–8 hours</td><td>93–96 °C</td></tr>
          <tr><td>Chicken</td><td>135–160 °C</td><td>1.5–3 hours</td><td>74 °C in the breast, above 80 °C in the thigh</td></tr>
          <tr><td>Fresh sausages</td><td>107–121 °C</td><td>1.5–2.5 hours</td><td>71 °C</td></tr>
        </tbody>
      </table>
    </div>
    <p class="band__lead">Food safety: poultry must reach 74 °C inside, minced meat 71 °C, and whole cuts of pork and beef at least 63 °C, followed by a three-minute rest.</p>
    <p style="margin-top:1.6rem"><a class="btn btn--primary" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a> <a class="btn btn--ghost" href="<?= e(url('/meat-atlas')) ?>">Meat Atlas</a></p>
  </div>
</section>
