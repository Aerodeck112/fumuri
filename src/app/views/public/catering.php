<?php
use Fumuri\Core\Settings;
use Fumuri\Services\Catalog;
use Fumuri\Services\Catering;

$phone = (string)Settings::get('business.phone', '');
$oldQty = is_array($old['qty'] ?? null) ? $old['qty'] : [];
?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl"><?= e(t('cat.title')) ?></h1>
    <p class="page-head__lead"><?= e($intro !== '' ? $intro : t('cat.lead')) ?></p>
  </div>
</header>

<div class="wrap cat-photos" aria-hidden="true">
  <div data-depth><?= picture('site/catering-bufet.jpg', '', '(min-width: 800px) 40vw, 100vw') ?></div>
  <div data-depth="-1"><?= picture('site/catering-platou.jpg', '', '(min-width: 800px) 30vw, 50vw') ?></div>
  <div data-depth><?= picture('site/catering-sandwich.jpg', '', '(min-width: 800px) 22vw, 50vw') ?></div>
</div>

<div class="wrap">
  <form class="checkout__grid" method="post" action="<?= e(url('/catering')) ?>" id="formular" data-catering>
    <div class="checkout__main">
      <fieldset class="step">
        <legend><?= e(t('cat.step_event')) ?></legend>
        <div class="field-row">
          <div class="field"><label for="c-type"><?= e(t('res.event_type')) ?></label>
            <select id="c-type" name="event_type"><?php foreach (Catering::EVENT_TYPES as $et): ?><option value="<?= e($et) ?>"<?= ($old['event_type'] ?? '') === $et ? ' selected' : '' ?>><?= e(t('cat.event.' . $et)) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="c-day"><?= e(t('cat.day')) ?></label><input id="c-day" name="day" type="date" required min="<?= e($minDay) ?>" value="<?= e($old['day'] ?? '') ?>"></div>
          <div class="field"><label for="c-guests"><?= e(t('res.guests')) ?></label><input id="c-guests" name="guests" type="number" inputmode="numeric" required min="<?= (int)$minGuests ?>" max="5000" value="<?= e((string)($old['guests'] ?? '')) ?>">
            <p class="field-hint"><?= e(t('cat.min_guests', ['n' => $minGuests])) ?></p></div>
        </div>
        <?php if ($delivery): ?>
        <div class="choices">
          <label class="choice"><input type="radio" name="fulfillment" value="pickup"<?= ($old['fulfillment'] ?? 'pickup') !== 'delivery' ? ' checked' : '' ?> data-cat-ful><span><strong><?= e(t('checkout.f.pickup')) ?></strong><small><?= e(t('cat.pickup_hint')) ?></small></span></label>
          <label class="choice"><input type="radio" name="fulfillment" value="delivery"<?= ($old['fulfillment'] ?? '') === 'delivery' ? ' checked' : '' ?> data-cat-ful><span><strong><?= e(t('cat.delivery')) ?></strong><small><?= e(t('cat.delivery_hint')) ?></small></span></label>
        </div>
        <div class="field" data-cat-address<?= ($old['fulfillment'] ?? '') === 'delivery' ? '' : ' hidden' ?>><label for="c-addr"><?= e(t('cat.address')) ?></label><input id="c-addr" name="address" type="text" maxlength="255" value="<?= e($old['address'] ?? '') ?>"></div>
        <?php endif; ?>
      </fieldset>

      <?php if ($groups): ?>
      <fieldset class="step">
        <legend><?= e(t('cat.step_menu')) ?></legend>
        <p class="step__hint"><?= e(t('cat.menu_hint')) ?></p>
        <?php foreach ($groups as $cat => $list): ?>
        <h3 class="cat-group"><?= e($cat) ?></h3>
        <ul class="cat-items">
          <?php foreach ($list as $p): $step = (float)$p['qty_step']; ?>
          <li>
            <div><strong><?= e($p['name']) ?></strong>
              <span><?= Catalog::sizeLabel($p) !== '' ? e(Catalog::sizeLabel($p)) . ' · ' : '' ?><?= Catalog::servesLabel($p) !== '' ? e(Catalog::servesLabel($p)) . ' · ' : '' ?><?= e(money((int)$p['price_cents'])) ?> / <?= e(Catalog::unitLabel($p)) ?></span></div>
            <div class="stepper stepper--sm" data-stepper data-step="<?= e((string)$step) ?>" data-min="0">
              <button type="button" data-dec aria-label="<?= e(t('cart.less')) ?>">−</button>
              <input type="text" inputmode="decimal" name="qty[<?= (int)$p['id'] ?>]" value="<?= e(qty_fmt((float)($oldQty[$p['id']] ?? 0))) ?>" data-cat-qty data-price="<?= (int)$p['price_cents'] ?>" aria-label="<?= e(t('cart.qty')) ?> – <?= e($p['name']) ?>" autocomplete="off">
              <button type="button" data-inc aria-label="<?= e(t('cart.more')) ?>">+</button>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
        <?php endforeach; ?>
      </fieldset>
      <?php endif; ?>

      <fieldset class="step">
        <legend><?= e(t('checkout.step_contact')) ?></legend>
        <div class="field-row">
          <div class="field"><label for="c-name"><?= e(t('checkout.name')) ?></label><input id="c-name" name="name" type="text" required autocomplete="name" maxlength="150" value="<?= e($old['name'] ?? '') ?>"></div>
          <div class="field"><label for="c-company"><?= e(t('cat.company')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label><input id="c-company" name="company" type="text" autocomplete="organization" maxlength="150" value="<?= e($old['company'] ?? '') ?>"></div>
        </div>
        <div class="field-row">
          <div class="field"><label for="c-phone"><?= e(t('checkout.phone')) ?></label><input id="c-phone" name="phone" type="tel" required autocomplete="tel" inputmode="tel" maxlength="30" value="<?= e($old['phone'] ?? '') ?>" placeholder="07xx xxx xxx"></div>
          <div class="field"><label for="c-email"><?= e(t('checkout.email')) ?></label><input id="c-email" name="email" type="email" required autocomplete="email" maxlength="190" value="<?= e($old['email'] ?? '') ?>"></div>
        </div>
        <div class="field hp" aria-hidden="true"><label for="c-web">Website</label><input id="c-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
        <div class="field"><label for="c-notes"><?= e(t('cat.notes')) ?></label><textarea id="c-notes" name="notes" rows="4" maxlength="2000"><?= e($old['notes'] ?? '') ?></textarea>
          <p class="field-hint"><?= e(t('cat.notes_hint')) ?></p></div>
      </fieldset>
    </div>

    <aside class="checkout__side" aria-label="<?= e(t('cat.summary')) ?>">
      <h2><?= e(t('cat.summary')) ?></h2>
      <?php if ($groups): ?>
      <dl class="totals" style="margin-top:1rem">
        <div class="totals__total"><dt><?= e(t('cat.estimate')) ?></dt><dd data-cat-total><?= e(money(0)) ?></dd></div>
        <div><dt><?= e(t('cat.per_guest')) ?></dt><dd data-cat-per>—</dd></div>
      </dl>
      <p class="totals__vat"><?= e(t('cat.estimate_note')) ?></p>
      <?php else: ?>
      <p class="totals__vat" style="margin-top:1rem"><?= e(t('cat.no_products_note')) ?></p>
      <?php endif; ?>
      <label class="check"><input type="checkbox" name="terms" value="1" required><span><?= e(t('res.terms')) ?> <a href="<?= e(url('/politica-de-confidentialitate')) ?>" target="_blank" rel="noopener"><?= e(t('checkout.privacy_link')) ?></a>.</span></label>
      <button class="btn btn--primary btn--block btn--lg" type="submit" style="margin-top:1.2rem"><?= e(t('cat.submit')) ?></button>
      <p class="checkout__legal"><?= e(t('cat.no_obligation')) ?></p>
      <?php if ($phone !== ''): ?><p class="checkout__legal"><?= e(t('res.by_phone')) ?>: <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a></p><?php endif; ?>
    </aside>
  </form>
</div>
<div style="height:var(--band)"></div>
