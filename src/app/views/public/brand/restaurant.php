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
    <h1 class="h-display h-display--xl">Restaurantul</h1>
    <p class="page-head__lead">FUMURI este un BBQ bar cu suflet american, în inima Târgu Mureșului. Carne fragedă la smoker, loaded fries și atmosferă americană.</p>
  </div>
</header>

<div class="wrap">
  <div class="brand-split">
    <div data-depth><?= picture('site/pitmaster.jpg', 'Pitmasterul FUMURI întoarce coastele în smoker', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Totul pornește de la smoker</h2>
      <p>Coastele și pulled pork-ul stau ore întregi la fum, la foc mic. Din ele se construiește restul meniului: sandwich-uri în chiflă glazurată, burgeri smash, loaded fries, mac &amp; cheese și platouri de împărțit.</p>
      <p>Sosurile – BBQ Memphis, Green Garlic, Velvet White, Buffalo, sosul Fumuri – se servesc și separat.</p>
      <a class="btn btn--primary" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a>
      <a class="btn btn--ghost" href="<?= e(url('/smoke-lab')) ?>">Cum afumăm</a>
    </div>
  </div>
  <div class="brand-split brand-split--flip">
    <div data-depth="-1"><?= picture('site/bar-interior.jpg', 'Barul restaurantului FUMURI', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Barul</h2>
      <p>Bere la draft și la sticlă, cocktailuri clasice și trei semnături ale casei: Burbon Trail, Old Trail și Backyard BBQ. Pentru cei care conduc, limonade făcute în casă – Oak &amp; Pear, Pit Stop Green, Fire &amp; Passion, Black Smoke Berry – și cafea.</p>
      <a class="btn btn--ghost" href="<?= e(url('/meniu')) ?>#bar">Meniul de bar</a>
    </div>
  </div>
  <div class="brand-split">
    <div data-depth><?= picture('site/terasa-seara.jpg', 'Terasa FUMURI seara', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Terasa și micul dejun</h2>
      <p>Pe vreme bună, mesele se mută pe terasă. Dimineața, meniul începe cu breakfast burrito, huevos rancheros și american breakfast.</p>
      <p>
        <?php if ($address !== ''): ?><?= e($address) ?>, <?php endif; ?><?= e((string)Settings::get('business.city', 'Târgu Mureș')) ?><?= $address === '' ? ', centru' : '' ?>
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
