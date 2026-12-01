<?php use Fumuri\Core\Settings; $code = (int)($code ?? 404); $phone = (string)Settings::get('business.phone', ''); ?>
<div class="wrap narrow error-page">
  <p class="error-page__code" aria-hidden="true"><?= $code ?></p>
  <h1 class="h-display"><?= e($code === 404 ? t('error.404.title') : t('error.generic.title')) ?></h1>
  <p><?= e(!empty($message) ? $message : ($code === 404 ? t('error.404.text') : t('error.generic.text'))) ?></p>
  <p class="error-page__actions">
    <a class="btn btn--primary" href="<?= e(url('/')) ?>"><?= e(t('error.home')) ?></a>
    <a class="btn btn--ghost" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a>
  </p>
</div>
