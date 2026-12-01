<?php
use Fumuri\Core\View;

$food = array_values(array_filter($cats, static fn($c) => $c['kind'] === 'food'));
$bar = array_values(array_filter($cats, static fn($c) => $c['kind'] === 'bar'));
?>
<header class="page-head page-head--menu">
  <div class="wrap">
    <h1 class="h-display h-display--xl"><?= e(t('menu.title')) ?></h1>
    <p class="page-head__lead"><?= e(t('menu.lead')) ?></p>
    <?php if (!$menuOn && !$orderable): ?>
    <p class="page-head__note"><?= e(t('menu.note_presentation')) ?></p>
    <?php elseif (!$menuOn): ?>
    <p class="page-head__note"><?= e(t('menu.note_campaign')) ?></p>
    <?php endif; ?>
  </div>
</header>

<nav class="cat-nav" aria-label="<?= e(t('menu.categories')) ?>" data-cat-nav>
  <ul>
    <?php foreach ($food as $c): ?><li><a href="#<?= e($c['slug']) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?>
    <?php if ($bar): ?><li><a href="#bar"><?= e(t('menu.bar')) ?></a></li><?php endif; ?>
  </ul>
</nav>

<div class="wrap menu">
  <?php foreach ($food as $c): ?>
  <section class="menu-section" id="<?= e($c['slug']) ?>" aria-labelledby="h-<?= e($c['slug']) ?>">
    <header class="menu-section__head">
      <h2 id="h-<?= e($c['slug']) ?>" class="h-display h-display--sm"><?= e($c['name']) ?></h2>
      <?php if ($c['note']): ?><p><?= e($c['note']) ?></p><?php endif; ?>
    </header>
    <ul class="menu-list">
      <?php foreach ($products[(int)$c['id']] ?? [] as $p): ?>
      <?= View::partial('public/partials/menu-row', ['p' => $p, 'canAdd' => isset($orderable[(int)$p['id']]), 'campaignId' => null, 'soldOut' => false]) ?>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endforeach; ?>

  <?php if ($bar): ?>
  <section class="menu-bar" id="bar" aria-labelledby="h-bar">
    <h2 id="h-bar" class="h-display"><?= e(t('menu.bar')) ?></h2>
    <p class="band__lead"><?= e(t('menu.bar_note')) ?></p>
    <div class="menu-bar__grid">
      <?php foreach ($bar as $c): ?>
      <section class="menu-section menu-section--bar" aria-labelledby="h-<?= e($c['slug']) ?>">
        <header class="menu-section__head">
          <h3 id="h-<?= e($c['slug']) ?>"><?= e($c['name']) ?></h3>
        </header>
        <ul class="bar-list">
          <?php foreach ($products[(int)$c['id']] ?? [] as $p): ?>
          <li>
            <div>
              <span class="bar-list__name"><?= e($p['name']) ?><?php if ($p['volume_ml']): ?> <small><?= (int)$p['volume_ml'] ?> ml</small><?php endif; ?></span>
              <?php if ($p['ingredients']): ?><span class="bar-list__desc"><?= e($p['ingredients']) ?></span><?php endif; ?>
            </div>
            <strong><?= e(money((int)$p['price_cents'])) ?></strong>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php if ($c['note']): ?><p class="menu-section__note"><?= e($c['note']) ?></p><?php endif; ?>
      </section>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <p class="menu__allergens"><?= e(t('menu.allergens_note')) ?> <a href="<?= e(url('/alergeni')) ?>"><?= e(t('menu.allergens_link')) ?></a></p>
</div>
