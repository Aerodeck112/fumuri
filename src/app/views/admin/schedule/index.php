<?php
/** Program restaurant: orar, sabloane de intervale, reguli de comanda. */
use Fumuri\Controllers\Admin\ScheduleController as S;

$form = (string)($old['_form'] ?? '');
$oldHours = $form === 'hours' && is_array($old['hours'] ?? null) ? $old['hours'] : null;
$r = $form === 'rules' ? $old + $rules : $rules;
$t = $form === 'template' ? $old : ($edit ?? []);
$tDays = $form === 'template' && is_array($old['weekdays'] ?? null) ? array_map('strval', $old['weekdays']) : [];
$tUnits = $form === 'template' ? (string)($old['capacity_units'] ?? '') : (isset($edit['capacity_units']) ? qty_fmt($edit['capacity_units']) : '');
$total = array_sum(array_map('count', $templates));
?>
<div class="grid grid--side">
  <section class="card" id="orar">
    <h2>Programul restaurantului</h2>
    <p class="lead">Orarul apare în subsolul site-ului, pe pagina de contact și în datele trimise către Google. Lasă goale zilele pe care nu vrei să le afișezi.</p>
    <form method="post" action="<?= e(admin_url('program/orar')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="_form" value="hours">
      <div class="table-wrap"><table>
        <thead><tr><th>Zi</th><th>Deschidere</th><th>Închidere</th><th>Închis</th></tr></thead>
        <tbody>
        <?php foreach (S::WEEKDAYS as $wd => $label):
            $h = $oldHours !== null ? (is_array($oldHours[$wd] ?? null) ? $oldHours[$wd] : []) : (is_array($hours[$wd] ?? null) ? $hours[$wd] : []);
            $closed = $oldHours !== null ? in_array($h['closed'] ?? '0', ['1', 'on'], true) : !empty($h['closed']); ?>
          <tr>
            <th scope="row"><?= e($label) ?></th>
            <td><input type="time" name="hours[<?= (int)$wd ?>][open]" value="<?= e(is_scalar($h['open'] ?? '') ? ($h['open'] ?? '') : '') ?>" aria-label="<?= e($label) ?> – ora de deschidere"></td>
            <td><input type="time" name="hours[<?= (int)$wd ?>][close]" value="<?= e(is_scalar($h['close'] ?? '') ? ($h['close'] ?? '') : '') ?>" aria-label="<?= e($label) ?> – ora de închidere"></td>
            <td><input type="hidden" name="hours[<?= (int)$wd ?>][closed]" value="0"><label class="check"><input type="checkbox" name="hours[<?= (int)$wd ?>][closed]" value="1"<?= $closed ? ' checked' : '' ?>> <span>Închis</span></label></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <p class="hint">Dacă închizi după miezul nopții, scrie ora reală de închidere (de exemplu 12:00 – 01:00).</p>
      <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează programul</button></div>
    </form>
  </section>

  <section class="card" id="reguli">
    <h2>Reguli de comandă</h2>
    <form method="post" action="<?= e(admin_url('program/orar')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="section" value="rules">
      <input type="hidden" name="_form" value="rules">
      <?= f_input('min_lead_hours', 'Timp minim de pregătire', $r['min_lead_hours'], ['type' => 'number', 'required' => true, 'suffix' => 'ore', 'hint' => 'Cu câte ore înainte de interval trebuie plasată comanda din meniu. Campaniile au propriul termen-limită, iar produsele pot cere mai mult timp.', 'attrs' => ['min' => 0, 'max' => 720, 'step' => 1, 'inputmode' => 'numeric']]) ?>
      <?= f_input('max_days_ahead', 'Zile în avans', $r['max_days_ahead'], ['type' => 'number', 'required' => true, 'suffix' => 'zile', 'hint' => 'Cu câte zile înainte se poate comanda din meniu.', 'attrs' => ['min' => 0, 'max' => 365, 'step' => 1, 'inputmode' => 'numeric']]) ?>
      <?= f_input('hold_minutes', 'Rezervare temporară la plata online', $r['hold_minutes'], ['type' => 'number', 'required' => true, 'suffix' => 'minute', 'hint' => 'Cât timp rămân rezervate intervalul și stocul cât clientul plătește cu cardul (10–120). Dacă plata nu se finalizează, locul se eliberează automat. Rezervarea reală este valoarea de aici plus circa 11 minute de siguranță, dar niciodată sub 31 de minute, pentru că pagina de plată Stripe rămâne deschisă cel puțin 30 de minute.', 'attrs' => ['min' => 10, 'max' => 120, 'step' => 1, 'inputmode' => 'numeric']]) ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează regulile</button></div>
    </form>
  </section>
</div>

<section class="card" id="intervale">
  <h2>Intervale de ridicare și livrare <small><?= (int)$total ?> în programul săptămânal</small></h2>
  <p class="lead">Acesta este programul săptămânal din care se generează intervalele fiecărei zile. Pentru fiecare interval stabilești câte comenzi se pot primi.</p>
  <p class="alert alert--info">Modificările de aici se aplică doar zilelor care nu au fost încă generate. O zi își primește intervalele prima dată când este nevoie de ea (când un client deschide pagina de comandă sau când o deschizi tu). Zilele deja generate rămân neschimbate – le modifici din <a href="<?= e(admin_url('capacitate')) ?>">Capacitate și intervale</a>.</p>

  <form method="post" action="<?= e(admin_url('program/sablon')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="_form" value="template">
    <fieldset class="group">
      <legend><?= $edit ? 'Modifică intervalul ' . e(time_hm($edit['start_time']) . '–' . time_hm($edit['end_time'])) . ' (' . e(S::WEEKDAYS[(int)$edit['weekday']] ?? '') . ')' : 'Adaugă un interval' ?></legend>
      <?php if ($edit): ?>
        <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
      <?php else: ?>
        <div class="field">
          <span class="small muted">Zilele în care este valabil</span>
          <div class="toolbar" style="margin:6px 0 0">
            <?php foreach (S::WEEKDAYS as $wd => $label): ?>
            <label class="check"><input type="checkbox" name="weekdays[]" value="<?= (int)$wd ?>"<?= in_array((string)$wd, $tDays, true) ? ' checked' : '' ?>> <span><?= e($label) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
      <div class="form-grid">
        <?php if ($edit): ?>
          <?= f_select('weekday', 'Ziua săptămânii', S::WEEKDAYS, $t['weekday'] ?? '') ?>
        <?php endif; ?>
        <?= f_input('start_time', 'De la', time_hm((string)($t['start_time'] ?? '')), ['type' => 'time', 'required' => true]) ?>
        <?= f_input('end_time', 'Până la', time_hm((string)($t['end_time'] ?? '')), ['type' => 'time', 'required' => true]) ?>
        <?= f_input('capacity_orders', 'Comenzi maxime', $t['capacity_orders'] ?? 8, ['type' => 'number', 'required' => true, 'attrs' => ['min' => 1, 'max' => 999, 'step' => 1, 'inputmode' => 'numeric']]) ?>
        <?= f_input('capacity_units', 'Unități de producție', $tUnits, ['placeholder' => 'nelimitat', 'hint' => 'Opțional. Gol = fără limită.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?>
        <?= f_select('fulfillment', 'Valabil pentru', S::FULFILLMENT, $t['fulfillment'] ?? 'both') ?>
      </div>
      <?= f_check('is_active', 'Interval activ', $t ? !empty($t['is_active']) : true, 'Intervalele inactive rămân în listă, dar nu se mai generează pentru zilele noi.') ?>
      <div class="form-actions">
        <button class="btn btn--primary" type="submit"><?= $edit ? 'Salvează intervalul' : 'Adaugă intervalul' ?></button>
        <?php if ($edit): ?><a class="btn" href="<?= e(admin_url('program')) ?>#intervale">Renunță</a><?php endif; ?>
      </div>
    </fieldset>
  </form>

  <?php if ($total === 0): ?>
    <p class="empty">Nu există niciun interval în program. Fără intervale, clienții nu pot alege o oră de ridicare.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Zi</th><th>Interval</th><th class="num">Comenzi maxime</th><th class="num">Unități</th><th>Valabil pentru</th><th>Stare</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach (S::WEEKDAYS as $wd => $label): ?>
      <?php if (empty($templates[$wd])): ?>
        <tr><th scope="row"><?= e($label) ?></th><td colspan="6" class="muted">Niciun interval – în această zi nu se pot ridica sau livra comenzi.</td></tr>
      <?php endif; ?>
      <?php foreach ($templates[$wd] ?? [] as $i => $row): $lbl = time_hm($row['start_time']) . '–' . time_hm($row['end_time']); ?>
        <tr>
          <?php if ($i === 0): ?><th scope="row" rowspan="<?= count($templates[$wd]) ?>" style="vertical-align:top"><?= e($label) ?></th><?php endif; ?>
          <td class="nowrap"><strong><?= e($lbl) ?></strong></td>
          <td class="num"><?= (int)$row['capacity_orders'] ?></td>
          <td class="num"><?= $row['capacity_units'] !== null ? e(qty_fmt($row['capacity_units'])) : '<span class="muted">nelimitat</span>' ?></td>
          <td><?= e(S::FULFILLMENT[$row['fulfillment']] ?? $row['fulfillment']) ?></td>
          <td><?= yesno($row['is_active']) ?></td>
          <td class="actions">
            <a class="btn btn--sm" href="<?= e(admin_url('program', ['sablon' => (int)$row['id']])) ?>#intervale">Modifică</a>
            <?= post_button(admin_url('program/sablon/' . (int)$row['id'] . '/sterge'), 'Șterge', ['confirm' => 'Ștergi intervalul ' . $lbl . ' (' . $label . ') din programul săptămânal? Zilele deja generate rămân neschimbate.', 'class' => 'btn btn--sm btn--danger']) ?>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
