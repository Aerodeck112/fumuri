<?php
use Fumuri\Core\I18n;
use Fumuri\Core\Session;
use Fumuri\Core\Settings;
use Fumuri\Core\View;
use Fumuri\Services\Reservations;

$phone = (string)Settings::get('business.phone', '');
$days = array_keys($calendar);
$kind = ($old['kind'] ?? 'table') === 'event' && $events ? 'event' : 'table';
$labels = [];
foreach ($days as $d) {
    $labels[$d] = date_ro($d, true, false);
}
?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl"><?= e(t('res.title')) ?></h1>
    <p class="page-head__lead"><?= e(t('res.lead')) ?></p>
  </div>
</header>

<div class="wrap contact">
  <section class="contact__form" id="formular" aria-labelledby="h-res">
    <h2 id="h-res"><?= e(t('res.form_title')) ?></h2>
    <?php if (!$calendar): ?>
      <p class="notice notice--error"><?= e(t('res.none')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
    <?php else: ?>
    <form method="post" action="<?= e(url('/rezervari')) ?>" data-reservation>
      <?php if ($events): ?>
      <div class="choices">
        <label class="choice"><input type="radio" name="kind" value="table"<?= $kind === 'table' ? ' checked' : '' ?> data-res-kind><span><strong><?= e(t('res.kind.table')) ?></strong><small><?= e(t('res.kind.table_hint', ['n' => $maxParty])) ?></small></span></label>
        <label class="choice"><input type="radio" name="kind" value="event"<?= $kind === 'event' ? ' checked' : '' ?> data-res-kind><span><strong><?= e(t('res.kind.event')) ?></strong><small><?= e(t('res.kind.event_hint')) ?></small></span></label>
      </div>
      <div class="field" data-res-event<?= $kind === 'event' ? '' : ' hidden' ?>>
        <label for="r-type"><?= e(t('res.event_type')) ?></label>
        <select id="r-type" name="event_type">
          <?php foreach (Reservations::EVENT_TYPES as $et): ?><option value="<?= e($et) ?>"<?= ($old['event_type'] ?? '') === $et ? ' selected' : '' ?>><?= e(t('res.event.' . $et)) ?></option><?php endforeach; ?>
        </select>
      </div>
      <?php else: ?><input type="hidden" name="kind" value="table"><?php endif; ?>
      <div class="field-row">
        <div class="field">
          <label for="r-day"><?= e(t('res.day')) ?></label>
          <select id="r-day" name="day" required data-res-day>
            <?php foreach ($labels as $d => $l): ?><option value="<?= e($d) ?>"<?= ($old['day'] ?? '') === $d ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="r-time"><?= e(t('res.time')) ?></label>
          <select id="r-time" name="time" required data-res-time data-selected="<?= e($old['time'] ?? '') ?>">
            <?php foreach ($calendar[$old['day'] ?? $days[0]] ?? $calendar[$days[0]] as $tm): ?><option<?= ($old['time'] ?? '') === $tm ? ' selected' : '' ?>><?= e($tm) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="r-guests"><?= e(t('res.guests')) ?></label>
          <input id="r-guests" name="guests" type="number" inputmode="numeric" min="1" max="1000" required value="<?= e((string)($old['guests'] ?? 2)) ?>" data-res-guests data-max="<?= (int)$maxParty ?>">
          <p class="field-hint" data-res-guests-hint<?= $kind === 'table' ? '' : ' hidden' ?>><?= e(t('res.guests_hint', ['n' => $maxParty])) ?></p>
        </div>
      </div>
      <div class="field"><label for="r-name"><?= e(t('checkout.name')) ?></label><input id="r-name" name="name" type="text" required autocomplete="name" maxlength="150" value="<?= e($old['name'] ?? '') ?>"></div>
      <div class="field-row">
        <div class="field"><label for="r-phone"><?= e(t('checkout.phone')) ?></label><input id="r-phone" name="phone" type="tel" required autocomplete="tel" inputmode="tel" maxlength="30" value="<?= e($old['phone'] ?? '') ?>" placeholder="07xx xxx xxx"></div>
        <div class="field"><label for="r-email"><?= e(t('checkout.email')) ?></label><input id="r-email" name="email" type="email" required autocomplete="email" maxlength="190" value="<?= e($old['email'] ?? '') ?>"></div>
      </div>
      <div class="field hp" aria-hidden="true"><label for="r-web">Website</label><input id="r-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <div class="field"><label for="r-notes"><?= e(t('res.notes')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label><textarea id="r-notes" name="notes" rows="3" maxlength="1000"><?= e($old['notes'] ?? '') ?></textarea></div>
      <label class="check"><input type="checkbox" name="terms" value="1" required><span><?= e(t('res.terms')) ?> <a href="<?= e(url('/politica-de-confidentialitate')) ?>" target="_blank" rel="noopener"><?= e(t('checkout.privacy_link')) ?></a>.</span></label>
      <button class="btn btn--primary btn--lg" type="submit"><?= e(t('res.submit')) ?></button>
      <p class="field-hint"><?= e(t('res.pending_note')) ?></p>
    </form>
    <script type="application/json" data-res-calendar><?= View::json($calendar) ?></script>
    <?php endif; ?>
  </section>

  <section class="contact__info" aria-label="<?= e(t('contact.details')) ?>">
    <div class="res-photo"><?= picture('site/terasa-seara.jpg', '', '(min-width: 800px) 40vw, 100vw') ?></div>
    <?php if ($phone !== ''): ?>
    <h2><?= e(t('res.by_phone')) ?></h2>
    <p class="bigphone"><a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a></p>
    <?php endif; ?>
  </section>
</div>
