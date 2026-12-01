<?php /** Pagina de continut. $body este HTML scris de administrator (curatat la salvare). */ ?>
<header class="page-head">
  <div class="wrap narrow">
    <h1 class="h-display"><?= e($p['title']) ?></h1>
  </div>
</header>
<div class="wrap narrow prose prose--page">
  <?= $body ?>
</div>
