<?php /** Dezabonare de la comunicarile comerciale. @var array $c @var string $action */
$masked = preg_replace('/^(.).*(@.*)$/u', '$1•••$2', (string)$c['email']);
?>
<div class="wrap order-page">
  <header class="order-head">
    <p class="order-head__num">FUMURI</p>
    <h1 class="h-display"><?= e(t('unsub.title')) ?></h1>
    <?php if ((int)$c['marketing_opt_in'] === 1): ?>
    <p><?= e(t('unsub.text', ['email' => $masked])) ?></p>
    <form method="post" action="<?= e($action) ?>" class="hero__actions" style="margin-top:1.4rem">
      <button class="btn btn--primary btn--lg" type="submit"><?= e(t('unsub.btn')) ?></button>
    </form>
    <?php else: ?>
    <p><?= e(t('unsub.done')) ?></p>
    <p class="hero__actions"><a class="btn btn--ghost" href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a></p>
    <?php endif; ?>
  </header>
</div>
