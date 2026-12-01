<?php /** Confirmarea intrarii in FUMURI Club. @var string $token */ ?>
<div class="wrap order-page">
  <header class="order-head">
    <p class="order-head__num">FUMURI Club</p>
    <h1 class="h-display"><?= e(t('club.enter_title')) ?></h1>
    <p><?= e(t('club.enter_p')) ?></p>
    <form method="post" action="<?= e(url('/club/intra/confirma')) ?>" class="hero__actions" style="margin-top:1.4rem">
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <button class="btn btn--primary btn--lg" type="submit"><?= e(t('club.enter_btn')) ?></button>
    </form>
  </header>
</div>
