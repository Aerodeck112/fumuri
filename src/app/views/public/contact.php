<?php
use Fumuri\Core\I18n;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;

$phone = (string)Settings::get('business.phone', '');
$email = (string)Settings::get('business.email', '');
$address = trim((string)Settings::get('business.address', ''));
$city = (string)Settings::get('business.city', '');
$maps = (string)Settings::get('business.maps_url', '');
$hours = is_array(Settings::get('business.hours')) ? Settings::get('business.hours') : [];
$days = I18n::list('days');
$old = Session::pullOld();
?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl"><?= e(t('contact.title')) ?></h1>
    <p class="page-head__lead"><?= e(t('contact.lead')) ?></p>
  </div>
</header>

<div class="wrap contact">
  <section class="contact__info" aria-label="<?= e(t('contact.details')) ?>">
    <?php if ($phone !== ''): ?>
    <h2><?= e(t('contact.phone')) ?></h2>
    <p class="bigphone"><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a></p>
    <?php endif; ?>
    <?php if ($email !== ''): ?>
    <h2><?= e(t('contact.email')) ?></h2>
    <p><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></p>
    <?php endif; ?>
    <h2><?= e(t('contact.where')) ?></h2>
    <p><?= $address !== '' ? e($address) . '<br>' : '' ?><?= e($city) ?><?= $address === '' ? ', ' . e(t('footer.center')) : '' ?>
      <?php if ($maps !== ''): ?><br><a href="<?= e($maps) ?>" target="_blank" rel="noopener"><?= e(t('order.map')) ?></a><?php endif; ?></p>
    <?php if ($hours): ?>
    <h2><?= e(t('footer.hours')) ?></h2>
    <dl class="hours">
      <?php foreach ([1, 2, 3, 4, 5, 6, 0] as $wd): $h = $hours[$wd] ?? null; if (!$h) { continue; } ?>
      <div><dt><?= e($days[$wd] ?? '') ?></dt><dd><?= !empty($h['closed']) ? e(t('footer.closed')) : e(($h['open'] ?? '') . '–' . ($h['close'] ?? '')) ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <?php endif; ?>
  </section>

  <section class="contact__form" id="formular" aria-labelledby="h-form">
    <h2 id="h-form"><?= e(t('contact.form_title')) ?></h2>
    <?php if ($sent): ?>
      <p class="notice notice--ok" role="status"><?= e(t('contact.sent')) ?></p>
    <?php else: ?>
    <form method="post" action="<?= e(url('/contact')) ?>">
      <div class="field"><label for="c-name"><?= e(t('checkout.name')) ?></label><input id="c-name" name="name" type="text" required autocomplete="name" maxlength="120" value="<?= e($old['name'] ?? '') ?>"></div>
      <div class="field-row">
        <div class="field"><label for="c-email"><?= e(t('checkout.email')) ?></label><input id="c-email" name="email" type="email" required autocomplete="email" maxlength="190" value="<?= e($old['email'] ?? '') ?>"></div>
        <div class="field"><label for="c-phone"><?= e(t('checkout.phone')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label><input id="c-phone" name="phone" type="tel" autocomplete="tel" maxlength="30" value="<?= e($old['phone'] ?? '') ?>"></div>
      </div>
      <div class="field hp" aria-hidden="true"><label for="c-web">Website</label><input id="c-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <div class="field"><label for="c-msg"><?= e(t('contact.message')) ?></label><textarea id="c-msg" name="message" rows="6" required minlength="10" maxlength="3000"><?= e($old['message'] ?? '') ?></textarea></div>
      <p class="field-hint"><?= e(t('contact.privacy')) ?> <a href="<?= e(url('/politica-de-confidentialitate')) ?>"><?= e(t('checkout.privacy_link')) ?></a>.</p>
      <button class="btn btn--primary" type="submit"><?= e(t('contact.send')) ?></button>
    </form>
    <?php endif; ?>
  </section>
</div>

<?= \Fumuri\Core\View::partial('public/partials/faq', ['faq' => $faq ?? []]) ?>
