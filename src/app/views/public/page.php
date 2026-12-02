<?php /** Pagina de continut. $body este HTML scris de administrator (curatat la salvare). */ ?>
<header class="page-head">
  <div class="wrap narrow">
    <h1 class="h-display"><?= e($p['title']) ?></h1>
  </div>
</header>
<div class="wrap narrow prose prose--page">
  <?php if (!empty($translated)): ?><p class="page-note"><?= e(t('page.translation_note')) ?> <a href="<?= e(url('/' . $p['slug'], [], 'ro')) ?>" lang="ro" hreflang="ro">Română</a></p><?php endif; ?>
  <?= $body ?>
</div>
