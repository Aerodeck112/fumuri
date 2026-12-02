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
    <h1 class="h-display h-display--xl">The Restaurant</h1>
    <p class="page-head__lead">FUMURI is a BBQ bar with an American soul, in the heart of Târgu Mureș. Tender meat from the smoker, loaded fries and an American atmosphere.</p>
  </div>
</header>

<div class="wrap">
  <div class="brand-split">
    <div data-depth><?= picture('site/pitmaster.jpg', 'The FUMURI pitmaster turning ribs in the smoker', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>It all starts with the smoker</h2>
      <p>The ribs and the pulled pork spend hours in the smoke, over a low fire. The rest of the menu is built on them: sandwiches in a glazed bun, smash burgers, loaded fries, mac &amp; cheese and platters to share.</p>
      <p>The sauces – BBQ Memphis, Green Garlic, Velvet White, Buffalo, the Fumuri sauce – are also served on the side.</p>
      <a class="btn btn--primary" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a>
      <a class="btn btn--ghost" href="<?= e(url('/smoke-lab')) ?>">How we smoke</a>
    </div>
  </div>
  <div class="brand-split brand-split--flip">
    <div data-depth="-1"><?= picture('site/bar-interior.jpg', 'The bar of the FUMURI restaurant', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>The bar</h2>
      <p>Draft and bottled beer, classic cocktails and three house signatures: Burbon Trail, Old Trail and Backyard BBQ. For those who are driving, house-made lemonades – Oak &amp; Pear, Pit Stop Green, Fire &amp; Passion, Black Smoke Berry – and coffee.</p>
      <a class="btn btn--ghost" href="<?= e(url('/meniu')) ?>#bar">Bar menu</a>
    </div>
  </div>
  <div class="brand-split">
    <div data-depth><?= picture('site/terasa-seara.jpg', 'The FUMURI terrace in the evening', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>The terrace and breakfast</h2>
      <p>In good weather, the tables move out onto the terrace. In the morning, the menu starts with breakfast burrito, huevos rancheros and american breakfast.</p>
      <p>
        <?php if ($address !== ''): ?><?= e($address) ?>, <?php endif; ?><?= e((string)Settings::get('business.city', 'Târgu Mureș')) ?><?= $address === '' ? ', city centre' : '' ?>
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
