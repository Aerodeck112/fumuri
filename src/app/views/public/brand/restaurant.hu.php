<?php
use Fumuri\Core\I18n;
use Fumuri\Core\Settings;
use Fumuri\Services\Reservations;

$phone = (string)Settings::get('business.phone', '');
$address = trim((string)Settings::get('business.address', ''));
$hours = is_array(Settings::get('business.hours')) ? Settings::get('business.hours') : [];
$days = I18n::list('days');
?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl">Az étterem</h1>
    <p class="page-head__lead">A FUMURI amerikai lelkületű BBQ bár Marosvásárhely szívében. Smokerben készült omlós hús, loaded fries és amerikai hangulat.</p>
  </div>
</header>

<div class="wrap">
  <div class="brand-split">
    <div data-depth><?= picture('site/pitmaster.jpg', 'A FUMURI pitmastere megfordítja az oldalast a smokerben', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Minden a smokerrel kezdődik</h2>
      <p>Az oldalas és a pulled pork órákon át áll a füstben, kis lángon. Rájuk épül az étlap többi része: szendvicsek fényes zsemlében, smash burgerek, loaded fries, mac &amp; cheese és megosztható tálak.</p>
      <p>A szószokat – BBQ Memphis, Green Garlic, Velvet White, Buffalo, Fumuri szósz – külön is felszolgáljuk.</p>
      <a class="btn btn--primary" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a>
      <a class="btn btn--ghost" href="<?= e(url('/smoke-lab')) ?>">Így füstölünk</a>
    </div>
  </div>
  <div class="brand-split brand-split--flip">
    <div data-depth="-1"><?= picture('site/bar-interior.jpg', 'A FUMURI étterem bárja', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>A bár</h2>
      <p>Csapolt és üveges sör, klasszikus koktélok és a ház három saját koktélja: Burbon Trail, Old Trail és Backyard BBQ. Azoknak, akik vezetnek, házi limonádék – Oak &amp; Pear, Pit Stop Green, Fire &amp; Passion, Black Smoke Berry – és kávé.</p>
      <a class="btn btn--ghost" href="<?= e(url('/meniu')) ?>#bar">Bárétlap</a>
    </div>
  </div>
  <div class="brand-split">
    <div data-depth><?= picture('site/terasa-seara.jpg', 'A FUMURI terasza este', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>A terasz és a reggeli</h2>
      <p>Jó időben az asztalok kiköltöznek a teraszra. Reggel az étlap breakfast burritóval, huevos rancherosszal és american breakfasttel indul.</p>
      <p>
        <?php if ($address !== ''): ?><?= e($address) ?>, <?php endif; ?><?= e((string)Settings::get('business.city', 'Târgu Mureș')) ?><?= $address === '' ? ', belváros' : '' ?>
        <?php if ($phone !== ''): ?><br><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?>
      </p>
      <?php if ($hours): ?>
      <dl class="hours">
        <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $wd): $h = $hours[$wd] ?? null; if (!$h) { continue; } ?>
        <div><dt><?= e($days[$wd] ?? '') ?></dt><dd><?= !empty($h['closed']) ? e(t('footer.closed')) : e(($h['open'] ?? '') . '–' . ($h['close'] ?? '')) ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php endif; ?>
      <?php if (Reservations::enabled()): ?><a class="btn btn--primary" href="<?= e(url('/rezervari')) ?>"><?= e(t('nav.reservations')) ?></a><?php endif; ?>
      <a class="btn btn--ghost" href="<?= e(url('/contact')) ?>"><?= e(t('home.cta_contact')) ?></a>
    </div>
  </div>
</div>
<div style="height:var(--band)"></div>
