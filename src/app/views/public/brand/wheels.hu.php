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
    <p class="page-head__lead">A FUMURI food truck oda viszi a füstölt húst és a loaded fries-t, ahol az emberek vannak: fesztiválokra és szabadtéri rendezvényekre.</p>
  </div>
</header>

<div class="wrap">
  <div class="brand-split">
    <div data-depth><?= picture('site/food-truck.jpg', 'FUMURI on Wheels egy fesztiválon', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Ugyanaz a füst, más cím</h2>
      <p>A food truckból ugyanazok az ételek érkeznek, amelyeket az étteremből ismersz, kézből fogyasztásra kitalálva: loaded fries, pulled porkos szendvicsek, burgerek.</p>
      <?php if ($social): ?>
      <p>Hogy hová érkezik a food truck, megtudod itt:
        <?php $i = 0; foreach ($social as $name => $href): ?><?= $i++ ? ', ' : '' ?><a href="<?= e($href) ?>" target="_blank" rel="noopener"><?= e($name) ?></a><?php endforeach; ?>.</p>
      <?php endif; ?>
    </div>
  </div>
  <div class="brand-split brand-split--flip">
    <div data-depth="-1"><?= picture('site/loaded-fries-selectie.jpg', 'FUMURI loaded fries válogatás', '(min-width: 900px) 46vw, 100vw') ?></div>
    <div>
      <h2>Szeretnéd a food truckot a rendezvényedre?</h2>
      <p>Írd meg az időpontot, a helyszínt és azt, hogy hány embert vársz. Megírjuk, hogy szabad-e a food truck, és milyen menü illik hozzá.</p>
      <?php if ($phone !== ''): ?><p class="bigphone"><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a></p><?php endif; ?>
      <?php if ($email !== ''): ?><p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p><?php endif; ?>
      <a class="btn btn--primary" href="<?= e(url('/contact')) ?>#formular">Írj nekünk</a>
      <?php if (Catering::enabled()): ?><a class="btn btn--ghost" href="<?= e(url('/catering')) ?>"><?= e(t('nav.catering')) ?></a><?php endif; ?>
    </div>
  </div>
</div>
<div style="height:var(--band)"></div>
