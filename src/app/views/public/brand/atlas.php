<?php
/**
 * FUMURI Meat Atlas: ilustratie interactiva a bucatilor de vita.
 * Fara JavaScript, toate fisele raman vizibile una sub alta.
 * @var array $cuts
 */
$shapes = [
    'obraz' => 'M62,172 L96,122 L150,106 L186,126 L196,190 L160,236 L100,242 L66,216 Z',
    'gat' => 'M186,126 L266,112 L300,136 L290,250 L240,300 L160,236 L196,190 Z',
    'ceafa' => 'M266,112 L400,100 L410,260 L290,250 L300,136 Z',
    'antricot' => 'M400,100 L540,105 L545,250 L410,260 Z',
    'vrabioara' => 'M540,105 L650,110 L655,236 L545,250 Z',
    'muschi' => 'M545,250 L655,236 L740,240 L736,272 L650,278 L548,288 Z',
    'chilota' => 'M650,110 L752,118 L740,240 L655,236 Z',
    'pulpa' => 'M752,118 L858,140 L884,232 L868,340 L836,362 L770,376 L736,272 L740,240 Z',
    'piept' => 'M240,300 L290,250 L410,260 L400,396 L360,398 L300,400 L246,370 Z',
    'coaste' => 'M410,260 L545,250 L548,288 L560,386 L400,396 Z',
    'fleica' => 'M548,288 L650,278 L736,272 L770,376 L680,396 L560,386 Z',
    'rasol' => 'M300,400 L360,398 L350,470 L346,542 L306,542 L311,470 Z M770,376 L836,362 L830,452 L840,542 L800,542 L791,456 Z',
    'coada' => 'M858,140 L902,158 L916,330 L900,334 L886,236 Z',
];
$labels = [
    'obraz' => [128, 176], 'gat' => [236, 206], 'ceafa' => [340, 182], 'antricot' => [474, 180], 'vrabioara' => [598, 176], 'muschi' => [644, 262],
    'chilota' => [700, 178], 'pulpa' => [806, 250], 'piept' => [330, 330], 'coaste' => [478, 326], 'fleica' => [652, 334], 'rasol' => [330, 478], 'coada' => [900, 250],
];
$first = array_key_first($cuts);
$n = 0;
?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl">Meat Atlas</h1>
    <p class="page-head__lead">Fiecare bucată de vită vine dintr-un mușchi cu altă treabă: unii lucrează toată ziua, alții aproape deloc. De aici vin diferențele de gust, de frăgezime și de timp la foc. Alege o zonă și vezi ce i se potrivește.</p>
  </div>
</header>

<div class="wrap atlas" data-atlas>
  <div class="atlas__map">
    <svg viewBox="40 80 900 480" role="group" aria-label="Schema bucăților de vită. Alege o zonă pentru detalii.">
      <path class="atlas__horn" d="M150,106 L138,84 L166,100 Z" aria-hidden="true"/>
      <?php foreach ($shapes as $id => $d): if (!isset($cuts[$id])) { continue; } $n++; ?>
      <a href="#<?= e($id) ?>" class="atlas__cut<?= $id === $first ? ' is-active' : '' ?>" data-cut="<?= e($id) ?>" aria-label="<?= $n ?>. <?= e($cuts[$id]['name']) ?> (<?= e($cuts[$id]['intl']) ?>)">
        <path d="<?= e($d) ?>"/>
        <text x="<?= (int)$labels[$id][0] ?>" y="<?= (int)$labels[$id][1] ?>" aria-hidden="true"><?= $n ?></text>
      </a>
      <?php endforeach; ?>
    </svg>
    <ol class="atlas__legend">
      <?php foreach ($cuts as $id => $c): ?>
      <li><a href="#<?= e($id) ?>" data-cut="<?= e($id) ?>"<?= $id === $first ? ' class="is-active"' : '' ?>><?= e($c['name']) ?></a></li>
      <?php endforeach; ?>
    </ol>
  </div>

  <div class="atlas__panel" aria-live="polite">
    <?php foreach ($cuts as $id => $c): ?>
    <article class="cut<?= $id === $first ? ' is-active' : '' ?>" id="<?= e($id) ?>" data-cut-panel="<?= e($id) ?>">
      <p class="cut__method"><?= e($c['method']) ?></p>
      <h2 class="h-display h-display--sm"><?= e($c['name']) ?></h2>
      <p class="cut__intl" lang="en"><?= e($c['intl']) ?></p>
      <dl>
        <dt>Unde se află</dt><dd><?= e($c['where']) ?></dd>
        <dt>Caracter</dt><dd><?= e($c['character']) ?></dd>
        <dt>Cum se gătește</dt><dd><?= e($c['cook']) ?></dd>
        <dt>La smoker</dt><dd><?= $c['smoke'] !== null ? e($c['smoke']) : 'Nu este o bucată pentru afumare lentă: are prea puțin colagen și grăsime și s-ar usca. Cel mult o notă scurtă de fum înainte de foc iute.' ?></dd>
      </dl>
    </article>
    <?php endforeach; ?>
  </div>
</div>

<section class="band band--intro">
  <div class="wrap prose atlas-notes">
    <h2>Trei lucruri care explică aproape tot</h2>
    <p><strong>Mușchii care muncesc au gust, dar cer timp.</strong> Pieptul, ceafa, rasolul și obrazul susțin greutatea animalului sau se mișcă tot timpul. Au mult colagen, care la foc iute rămâne tare. Ținut ore întregi peste 70 °C, colagenul se transformă în gelatină și carnea devine fragedă și suculentă. De aceea aceste bucăți se gătesc lent, până la 90–96 °C în interior.</p>
    <p><strong>Mușchii care stau sunt fragezi, dar iartă puțin.</strong> Mușchiul file, vrăbioara și antricotul, de pe spinare, lucrează puțin. Se gătesc scurt, la foc iute, și se opresc la 52–57 °C. Peste 65 °C pierd rapid sucul.</p>
    <p><strong>Tăietura contează cât gătitul.</strong> Bucățile cu fibră lungă – fleica, picanha, pieptul – se feliază întotdeauna perpendicular pe fibră. Aceeași carne, tăiată de-a lungul fibrei, se mestecă de trei ori mai greu.</p>
    <p class="atlas-notes__small">Temperaturile din atlas sunt temperaturi interne, măsurate cu sonda în partea cea mai groasă. Pentru carnea tocată (burgeri), temperatura internă sigură este de 71 °C. Denumirile bucăților diferă de la o țară la alta și chiar de la un măcelar la altul; am folosit tranșarea românească, cu echivalentul internațional alături.</p>
    <p><a class="btn btn--ghost" href="<?= e(url('/smoke-lab')) ?>">Cum funcționează afumarea: Smoke Lab</a> <a class="btn btn--primary" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a></p>
  </div>
</section>
