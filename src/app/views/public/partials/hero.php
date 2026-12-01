<?php
/**
 * Hero cinematic: fotografie + fum (WebGL) + jar. Variabile:
 * $image, $imageAlt, $kicker, $title, $lead, $actions (HTML), $facts (HTML), $variant
 */
?>
<section class="hero hero--<?= e($variant ?? 'default') ?>" data-hero>
  <div class="hero__media" data-hero-media>
    <?= picture($image ?? null, $imageAlt ?? '', '(min-width: 900px) 62vw, 100vw', [], false) ?>
  </div>
  <div class="hero__shade" aria-hidden="true"></div>
  <canvas class="hero__smoke" data-smoke aria-hidden="true"></canvas>
  <div class="hero__content">
    <?php if (!empty($kicker)): ?><p class="hero__kicker" data-reveal><?= e($kicker) ?></p><?php endif; ?>
    <h1 class="hero__title" data-split><?= e($title ?? '') ?></h1>
    <?php if (!empty($lead)): ?><p class="hero__lead" data-reveal><?= nl2br(e($lead)) ?></p><?php endif; ?>
    <?php if (!empty($actions)): ?><div class="hero__actions" data-reveal><?= $actions ?></div><?php endif; ?>
    <?php if (!empty($facts)): ?><dl class="hero__facts" data-reveal><?= $facts ?></dl><?php endif; ?>
  </div>
  <div class="hero__coals" aria-hidden="true"><canvas data-embers></canvas></div>
</section>
