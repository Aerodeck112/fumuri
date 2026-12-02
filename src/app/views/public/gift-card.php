<?php
/** Card cadou: alegerea sumei si datele cumparatorului. @var int[] $amounts @var int $months @var array $old */
$sel = (int)($old['amount'] ?? ($amounts[min(1, count($amounts) - 1)] ?? 0));
?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl"><?= e(t('gift.title')) ?></h1>
    <p class="page-head__lead"><?= e(t('gift.lead')) ?></p>
  </div>
</header>

<div class="wrap contact gift">
  <section class="contact__form" id="formular" aria-labelledby="h-gift">
    <h2 id="h-gift"><?= e(t('gift.form_title')) ?></h2>
    <form method="post" action="<?= e(url('/card-cadou')) ?>">
      <fieldset class="gift__amounts">
        <legend><?= e(t('gift.amount')) ?></legend>
        <div class="choices">
          <?php foreach ($amounts as $a): ?>
          <label class="choice"><input type="radio" name="amount" value="<?= (int)$a ?>" required<?= $sel === $a ? ' checked' : '' ?>><span><strong><?= e(money($a)) ?></strong></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="field-row">
        <div class="field"><label for="g-name"><?= e(t('gift.your_name')) ?></label><input id="g-name" name="buyer_name" type="text" required autocomplete="name" maxlength="150" value="<?= e($old['buyer_name'] ?? '') ?>"></div>
        <div class="field"><label for="g-email"><?= e(t('gift.your_email')) ?></label><input id="g-email" name="buyer_email" type="email" required autocomplete="email" maxlength="190" value="<?= e($old['buyer_email'] ?? '') ?>"><p class="field-hint"><?= e(t('gift.your_email_hint')) ?></p></div>
      </div>
      <div class="field-row">
        <div class="field"><label for="g-rname"><?= e(t('gift.recipient_name')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label><input id="g-rname" name="recipient_name" type="text" maxlength="150" value="<?= e($old['recipient_name'] ?? '') ?>"></div>
        <div class="field"><label for="g-remail"><?= e(t('gift.recipient_email')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label><input id="g-remail" name="recipient_email" type="email" maxlength="190" value="<?= e($old['recipient_email'] ?? '') ?>"><p class="field-hint"><?= e(t('gift.recipient_email_hint')) ?></p></div>
      </div>
      <div class="field"><label for="g-msg"><?= e(t('gift.message')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label><textarea id="g-msg" name="message" rows="3" maxlength="400"><?= e($old['message'] ?? '') ?></textarea></div>
      <div class="field hp" aria-hidden="true"><label for="g-web">Website</label><input id="g-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <label class="check">
        <input type="checkbox" name="terms" value="1" required>
        <span><?= e(t('checkout.terms_a')) ?> <a href="<?= e(url('/termeni-si-conditii')) ?>" target="_blank" rel="noopener"><?= e(t('checkout.terms_link')) ?></a>, <a href="<?= e(url('/regulament-fumuri-club')) ?>" target="_blank" rel="noopener"><?= e(t('club.rules_link')) ?></a> <?= e(t('checkout.terms_b')) ?> <a href="<?= e(url('/politica-de-confidentialitate')) ?>" target="_blank" rel="noopener"><?= e(t('checkout.privacy_link')) ?></a>.</span>
      </label>
      <button class="btn btn--primary btn--lg" type="submit"><?= e(t('gift.submit')) ?></button>
      <p class="field-hint"><?= e(t('gift.pay_note')) ?></p>
    </form>
  </section>

  <aside class="contact__info gift__how">
    <h2><?= e(t('gift.how_title')) ?></h2>
    <ol class="gift__steps">
      <li><?= e(t('gift.how_1')) ?></li>
      <li><?= e(t('gift.how_2')) ?></li>
      <li><?= e(t('gift.how_3')) ?></li>
    </ol>
    <p class="field-hint"><?= e($months > 0 ? t('gift.valid', ['n' => $months]) : t('gift.valid_none')) ?> <?= e(t('gift.no_cash')) ?></p>
  </aside>
</div>
