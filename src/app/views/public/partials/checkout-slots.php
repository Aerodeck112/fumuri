<?php
/** Selectorul de zi si interval orar. @var array $days  @var array $old */
use Fumuri\Core\Settings;

$selected = (int)($old['slot_id'] ?? 0);
$any = (bool)array_filter($days, static fn($d) => $d['available']);
$phone = (string)Settings::get('business.phone', '');
$selectedDay = null;
foreach ($days as $d) {
    foreach ($d['slots'] as $s) {
        if ($s['id'] === $selected && $s['available']) {
            $selectedDay = $d['day'];
        }
    }
}
if ($selectedDay === null) {
    $selected = 0;
    foreach ($days as $d) {
        if ($d['available']) {
            $selectedDay = $d['day'];
            break;
        }
    }
}
?>
<?php if (!$any): ?>
  <p class="notice notice--error"><?= e(t('checkout.no_slots')) ?><?php if ($phone !== ''): ?> <a href="<?= e(tel_href($phone)) ?>"><?= e($phone) ?></a><?php endif; ?></p>
<?php else: ?>
  <div class="daypick" role="radiogroup" aria-label="<?= e(t('checkout.pick_day')) ?>">
    <?php foreach ($days as $d): $ts = strtotime($d['day']); ?>
    <label class="day<?= $d['available'] ? '' : ' is-off' ?>">
      <input type="radio" name="_day" value="<?= e($d['day']) ?>"<?= $d['day'] === $selectedDay ? ' checked' : '' ?><?= $d['available'] ? '' : ' disabled' ?> data-day>
      <span>
        <small><?= e(\Fumuri\Core\I18n::list('days_short')[(int)date('w', $ts)] ?? '') ?></small>
        <strong><?= (int)date('j', $ts) ?></strong>
        <small><?= e(\Fumuri\Core\I18n::list('months_short')[(int)date('n', $ts) - 1] ?? '') ?></small>
        <?php if (!$d['available']): ?><em><?= e(t('checkout.day_full')) ?></em><?php endif; ?>
      </span>
    </label>
    <?php endforeach; ?>
  </div>
  <?php foreach ($days as $d): if (!$d['available']) { continue; } ?>
  <div class="slotpick" data-day-slots="<?= e($d['day']) ?>"<?= $d['day'] === $selectedDay ? '' : ' hidden' ?> role="radiogroup" aria-label="<?= e(t('checkout.pick_slot')) ?> – <?= e(date_ro($d['day'], true, false)) ?>">
    <?php foreach ($d['slots'] as $s): ?>
    <label class="slot<?= $s['available'] ? '' : ' is-off' ?>">
      <input type="radio" name="slot_id" value="<?= (int)$s['id'] ?>"<?= $s['id'] === $selected ? ' checked' : '' ?><?= $s['available'] ? '' : ' disabled' ?> required>
      <span><?= e($s['start']) ?>–<?= e($s['end']) ?><?php if (!$s['available']): ?> <em><?= e($s['past'] ? t('checkout.slot_past') : t('checkout.slot_full')) ?></em><?php elseif ($s['left'] <= 3): ?> <em class="few"><?= e(t('checkout.slot_few', ['n' => $s['left']])) ?></em><?php endif; ?></span>
    </label>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
<?php endif; ?>
