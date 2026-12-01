<?php
/**
 * Bloc „Traduceri” pentru un formular de continut.
 * Variabile: $fields = [camp => [eticheta, 'input'|'textarea', lungime maxima]], $tr = [limba => [camp => valoare]]
 */
$names = ['hu' => 'Maghiară', 'en' => 'Engleză'];
$locales = \Fumuri\Core\I18n::SUPPORTED;
unset($locales[\Fumuri\Core\I18n::DEFAULT]);
$filled = 0;
foreach ($locales as $loc => $_) {
    foreach ($fields as $field => $_def) {
        $v = $tr[$loc][$field] ?? '';
        $filled += is_scalar($v) && trim((string)$v) !== '' ? 1 : 0;
    }
}
?>
<details class="box">
  <summary>Traduceri <span class="muted small">(<?= $filled > 0 ? (int)$filled . ' completate' : 'necompletate' ?>)</span></summary>
  <div>
    <p class="hint" style="margin-bottom:12px">Completează doar ce vrei să apară tradus. Câmpurile lăsate goale se afișează în română.</p>
    <?php foreach ($locales as $loc => $_): ?>
    <fieldset class="group">
      <legend><?= e($names[$loc] ?? $loc) ?> (<?= e(strtoupper($loc)) ?>)</legend>
      <div class="form-grid">
        <?php foreach ($fields as $field => [$label, $type, $max]):
            $v = $tr[$loc][$field] ?? '';
            $v = is_scalar($v) ? (string)$v : '';
            $fname = 'tr[' . $loc . '][' . $field . ']'; ?>
          <?php if ($type === 'textarea'): ?>
            <?= f_textarea($fname, $label, $v, ['rows' => 3, 'class' => 'wide', 'attrs' => ['maxlength' => $max, 'lang' => $loc]]) ?>
          <?php else: ?>
            <?= f_input($fname, $label, $v, ['attrs' => ['maxlength' => $max, 'lang' => $loc]]) ?>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>
  </div>
</details>
