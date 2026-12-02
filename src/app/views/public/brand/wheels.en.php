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
    <p class="page-head__lead">The FUMURI food truck takes smoked meat and loaded fries to where the people are: festivals and open-air events.</p>
  </div>
</header>

<div class="wrap">
  <div class="brand-split">
    <div data-depth><?= picture('site/food-truck.jpg', 'FUMURI on Wheels at a festival', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Same smoke, different address</h2>
      <p>The truck serves the same dishes you know from the restaurant, made to be eaten by hand: loaded fries, pulled pork sandwiches, burgers.</p>
      <?php if ($social): ?>
      <p>Find out where the truck is heading on
        <?php $i = 0; foreach ($social as $name => $href): ?><?= $i++ ? ', ' : '' ?><a href="<?= e($href) ?>" target="_blank" rel="noopener"><?= e($name) ?></a><?php endforeach; ?>.</p>
      <?php endif; ?>
    </div>
  </div>
  <div class="brand-split brand-split--flip">
    <div data-depth="-1"><?= picture('site/loaded-fries-selectie.jpg', 'A selection of FUMURI loaded fries', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Want the truck at your event?</h2>
      <p>Tell us the date, the place and how many people you expect. We will let you know whether the truck is free and which menu fits.</p>
      <?php if ($phone !== ''): ?><p class="bigphone"><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a></p><?php endif; ?>
      <?php if ($email !== ''): ?><p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p><?php endif; ?>
      <a class="btn btn--primary" href="<?= e(url('/contact')) ?>#formular">Write to us</a>
      <?php if (Catering::enabled()): ?><a class="btn btn--ghost" href="<?= e(url('/catering')) ?>"><?= e(t('nav.catering')) ?></a><?php endif; ?>
    </div>
  </div>
</div>
<div style="height:var(--band)"></div>
