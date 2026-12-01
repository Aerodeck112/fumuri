<?php
use Fumuri\Core\Settings;
use Fumuri\Services\Catering;

$phone = (string)Settings::get('business.phone', '');
$email = (string)Settings::get('business.email', '');
$social = array_filter(['Facebook' => (string)Settings::get('business.facebook', ''), 'Instagram' => (string)Settings::get('business.instagram', ''), 'TikTok' => (string)Settings::get('business.tiktok', '')]);
?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl">On Wheels</h1>
    <p class="page-head__lead">Rulota FUMURI duce carnea afumată și loaded fries acolo unde e lumea: la festivaluri și la evenimente în aer liber.</p>
  </div>
</header>

<div class="wrap">
  <div class="brand-split">
    <div data-depth><?= picture('site/food-truck.jpg', 'FUMURI on Wheels la un festival', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Același fum, altă adresă</h2>
      <p>Din rulotă pleacă aceleași preparate pe care le știi din restaurant, gândite să fie mâncate din mână: loaded fries, sandwich-uri cu pulled pork, burgeri.</p>
      <?php if ($social): ?>
      <p>Unde ajunge rulota afli de pe
        <?php $i = 0; foreach ($social as $name => $href): ?><?= $i++ ? ', ' : '' ?><a href="<?= e($href) ?>" target="_blank" rel="noopener"><?= e($name) ?></a><?php endforeach; ?>.</p>
      <?php endif; ?>
    </div>
  </div>
  <div class="brand-split brand-split--flip">
    <div data-depth="-1"><?= picture('site/loaded-fries-selectie.jpg', 'Selecție de loaded fries FUMURI', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Vrei rulota la evenimentul tău?</h2>
      <p>Spune-ne data, locul și câți oameni aștepți. Îți răspundem dacă rulota este liberă și ce meniu se potrivește.</p>
      <?php if ($phone !== ''): ?><p class="bigphone"><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a></p><?php endif; ?>
      <?php if ($email !== ''): ?><p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p><?php endif; ?>
      <a class="btn btn--primary" href="<?= e(url('/contact')) ?>#formular">Scrie-ne</a>
      <?php if (Catering::enabled()): ?><a class="btn btn--ghost" href="<?= e(url('/catering')) ?>"><?= e(t('nav.catering')) ?></a><?php endif; ?>
    </div>
  </div>
</div>
<div style="height:var(--band)"></div>
