<?php
/** Capacitatea unei zile concrete: blocare, capacitate totala si intervale. */
use Fumuri\Controllers\Admin\ScheduleController as S;

$form = (string)($old['_form'] ?? '');
$prev = date('Y-m-d', strtotime($day . ' -1 day'));
$next = date('Y-m-d', strtotime($day . ' +1 day'));
$d = $form === 'day' ? $old + $dayRow : $dayRow;
$dUnits = $form === 'day' ? (string)($old['capacity_units'] ?? '') : ($dayRow['capacity_units'] !== null ? qty_fmt($dayRow['capacity_units']) : '');
$new = $form === 'slot-new' ? $old : [];
$capTotal = 0;
$resTotal = 0;
foreach ($slots as $s) {
    $capTotal += (int)$s['is_blocked'] ? 0 : (int)$s['capacity_orders'];
    $resTotal += (int)$s['reserved_orders'];
}
?>
<div class="day-nav">
  <a class="btn btn--sm" href="<?= e(admin_url('capacitate', ['zi' => $prev])) ?>" rel="prev">← Ziua anterioară</a>
  <strong><?= e(date_ro($day)) ?></strong>
  <?php if ($blocked): ?><span class="badge badge--cancelled">zi blocată</span><?php endif; ?>
  <?php if ($day === $today): ?><span class="badge badge--on">azi</span><?php elseif ($isPast): ?><span class="badge badge--off">zi din trecut</span><?php endif; ?>
  <a class="btn btn--sm" href="<?= e(admin_url('capacitate', ['zi' => $next])) ?>" rel="next">Ziua următoare →</a>
  <span style="flex:1"></span>
  <form class="filters" method="get" action="<?= e(admin_url('capacitate')) ?>" style="margin:0">
    <div class="field"><label for="zi">Alege ziua</label><input type="date" id="zi" name="zi" value="<?= e($day) ?>" required></div>
    <button class="btn btn--dark" type="submit">Deschide</button>
  </form>
</div>

<div class="stats">
  <a class="stat" href="<?= e(admin_url('comenzi', ['zi' => $day])) ?>"><span class="stat__label">Comenzi în această zi</span><strong class="stat__value"><?= (int)$ordersCount ?></strong><small>fără cele anulate sau expirate</small></a>
  <div class="stat"><span class="stat__label">Locuri rezervate</span><strong class="stat__value"><?= (int)$resTotal ?> / <?= (int)$capTotal ?></strong><small>comenzi pe intervalele deschise</small></div>
  <div class="stat"><span class="stat__label">Unități de producție rezervate</span><strong class="stat__value"><?= e(qty_fmt($dayRow['reserved_units'])) ?><?= $dayRow['capacity_units'] !== null ? ' / ' . e(qty_fmt($dayRow['capacity_units'])) : '' ?></strong><small><?= $dayRow['capacity_units'] !== null ? 'din capacitatea zilei' : 'zi fără limită de unități' ?></small></div>
</div>

<section class="card card--flush" id="intervale">
      <h2>Intervalele zilei</h2>
      <?php if (!$slots): ?>
        <p class="empty">
          <?php if ($blocked): ?>Ziua este blocată și nu are intervale. Dacă o deblochezi, intervalele din programul săptămânal se generează automat.
          <?php elseif ($isPast): ?>Această zi a trecut și nu are intervale.
          <?php else: ?>Programul săptămânal nu are intervale active pentru <?= e(mb_strtolower(S::WEEKDAYS[(int)date('w', strtotime($day))] ?? '')) ?>. Adaugă un interval mai jos sau completează <a href="<?= e(admin_url('program')) ?>#intervale">programul săptămânal</a>.
          <?php endif; ?>
        </p>
      <?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Interval</th><th>Rezervat</th><th>Comenzi maxime</th><th>Unități maxime</th><th>Valabil pentru</th><th>Blocat</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
        <tbody>
        <?php foreach ($slots as $s):
            $sid = (int)$s['id'];
            $fid = 'slot-' . $sid;
            $o = $form === $fid ? $old : null;
            $lbl = time_hm($s['start_time']) . '–' . time_hm($s['end_time']);
            $res = (int)$s['reserved_orders'];
            $full = $res >= (int)$s['capacity_orders'];
            $units = $o !== null ? (string)($o['capacity_units'] ?? '') : ($s['capacity_units'] !== null ? qty_fmt($s['capacity_units']) : '');
            $isBlocked = $o !== null ? !empty($o['is_blocked']) : (int)$s['is_blocked'] === 1; ?>
          <tr>
            <td class="nowrap"><strong><?= e($lbl) ?></strong></td>
            <td class="nowrap">
              <span class="badge<?= (int)$s['is_blocked'] ? ' badge--cancelled' : ($full ? ' badge--new' : ($res > 0 ? ' badge--preparing' : '')) ?>"><?= $res ?> / <?= (int)$s['capacity_orders'] ?> comenzi</span>
              <span class="sub"><?= e(qty_fmt($s['reserved_units'])) ?><?= $s['capacity_units'] !== null ? ' / ' . e(qty_fmt($s['capacity_units'])) : '' ?> unități<?php if (($perSlot[$sid] ?? 0) !== $res): ?> · <?= (int)($perSlot[$sid] ?? 0) ?> comenzi în listă<?php endif; ?></span>
            </td>
            <td><input form="<?= e($fid) ?>" type="number" name="capacity_orders" value="<?= e($o['capacity_orders'] ?? (int)$s['capacity_orders']) ?>" min="<?= max(1, $res) ?>" max="999" step="1" required inputmode="numeric" style="max-width:96px" aria-label="Comenzi maxime pentru <?= e($lbl) ?>"></td>
            <td><input form="<?= e($fid) ?>" type="text" name="capacity_units" value="<?= e($units) ?>" placeholder="nelimitat" inputmode="decimal" maxlength="12" style="max-width:110px" aria-label="Unități maxime pentru <?= e($lbl) ?>"></td>
            <td><select form="<?= e($fid) ?>" name="fulfillment" aria-label="Valabil pentru – <?= e($lbl) ?>" style="min-width:150px">
              <?php foreach (S::FULFILLMENT as $k => $l): ?><option value="<?= e($k) ?>"<?= ($o['fulfillment'] ?? $s['fulfillment']) === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select></td>
            <td><input form="<?= e($fid) ?>" type="hidden" name="is_blocked" value="0"><label class="check"><input form="<?= e($fid) ?>" type="checkbox" name="is_blocked" value="1"<?= $isBlocked ? ' checked' : '' ?>> <span class="sr-only">Blochează intervalul <?= e($lbl) ?></span></label></td>
            <td class="actions">
              <form id="<?= e($fid) ?>" method="post" action="<?= e(admin_url('capacitate/interval')) ?>" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $sid ?>">
                <button class="btn btn--sm btn--dark" type="submit">Salvează</button>
              </form>
              <?php if ($res === 0): ?>
                <?= post_button(admin_url('capacitate/interval/' . $sid . '/sterge'), 'Șterge', ['confirm' => 'Ștergi intervalul ' . $lbl . ' din ' . date('d.m.Y', strtotime($day)) . '?' . (count($slots) === 1 ? ' Este ultimul interval, deci ziua va fi blocată.' : ''), 'class' => 'btn btn--sm btn--danger']) ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
      <p class="hint" style="padding:10px 14px 14px">„Rezervat” arată câte comenzi ocupă deja intervalul (inclusiv cele cu plata online în curs). Numărul maxim de comenzi nu poate fi coborât sub cele deja rezervate: clienții respectivi au primit confirmarea pentru acel interval. Ca să oprești comenzile noi, bifează „Blocat” și salvează. Un interval cu comenzi nu poate fi șters.</p>
</section>

<div class="grid grid--2">
  <div>
    <?php if (!$isPast): ?>
    <section class="card" id="interval-nou">
      <h2>Adaugă un interval în această zi</h2>
      <form method="post" action="<?= e(admin_url('capacitate/interval')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="day" value="<?= e($day) ?>">
        <div class="form-grid">
          <?= f_input('start', 'De la', (string)($new['start'] ?? ''), ['type' => 'time', 'required' => true]) ?>
          <?= f_input('end', 'Până la', (string)($new['end'] ?? ''), ['type' => 'time', 'required' => true]) ?>
          <?= f_input('capacity_orders', 'Comenzi maxime', $new['capacity_orders'] ?? 8, ['type' => 'number', 'required' => true, 'attrs' => ['min' => 1, 'max' => 999, 'step' => 1, 'inputmode' => 'numeric']]) ?>
          <?= f_input('capacity_units', 'Unități de producție', (string)($new['capacity_units'] ?? ''), ['placeholder' => 'nelimitat', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?>
          <?= f_select('fulfillment', 'Valabil pentru', S::FULFILLMENT, $new['fulfillment'] ?? 'both') ?>
        </div>
        <input type="hidden" name="is_blocked" value="0">
        <div class="form-actions"><button class="btn btn--primary" type="submit">Adaugă intervalul</button></div>
      </form>
      <p class="hint">Intervalul se adaugă doar în <?= e(date('d.m.Y', strtotime($day))) ?>. Pentru toate săptămânile, folosește <a href="<?= e(admin_url('program')) ?>#intervale">programul săptămânal</a>.</p>
    </section>
    <?php endif; ?>
  </div>

  <div>
    <section class="card" id="setari-zi">
      <h2>Setările zilei</h2>
      <form method="post" action="<?= e(admin_url('capacitate/zi')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="_form" value="day">
        <input type="hidden" name="day" value="<?= e($day) ?>">
        <?= f_check('is_blocked', 'Blochează ziua', !empty($d['is_blocked']), 'Nu se mai pot plasa comenzi pentru această zi. Comenzile existente rămân valabile.') ?>
        <div class="field"><label for="f-day-capacity-units">Capacitatea totală a zilei</label>
          <div class="input-suffix"><input type="text" id="f-day-capacity-units" name="capacity_units" value="<?= e($dUnits) ?>" placeholder="nelimitat" inputmode="decimal" maxlength="12"><span>unități</span></div>
          <p class="hint">Opțional. Fiecare produs consumă un număr de unități de producție (se stabilește la produs). Gol = fără limită. Acum sunt rezervate <?= e(qty_fmt($dayRow['reserved_units'])) ?>.</p></div>
        <?= f_input('note', 'Notă internă', (string)($d['note'] ?? ''), ['hint' => 'De exemplu: „închis pentru eveniment privat”. Nu apare pe site.', 'attrs' => ['maxlength' => 255]]) ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează ziua</button></div>
      </form>
    </section>

    <section class="card">
      <h2>Contoare</h2>
      <p class="lead">Dacă numerele din coloana „Rezervat” nu corespund cu lista de comenzi, le poți reface din comenzile existente.</p>
      <form method="post" action="<?= e(admin_url('capacitate/zi')) ?>" data-confirm="Recalculezi contoarele zilei <?= e(date('d.m.Y', strtotime($day))) ?> din comenzile existente?">
        <?= csrf_field() ?>
        <input type="hidden" name="day" value="<?= e($day) ?>">
        <input type="hidden" name="action" value="recount">
        <button class="btn" type="submit">Recalculează contoarele</button>
      </form>
    </section>
  </div>
</div>

<section class="card card--flush">
  <h2>Următoarele zile cu intervale sau comenzi</h2>
  <?php if (!$overview): ?>
    <p class="empty">Nicio zi viitoare nu are încă intervale sau comenzi. Zilele apar aici pe măsură ce sunt generate.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Zi</th><th class="num">Comenzi</th><th class="num">Locuri rezervate</th><th class="num">Intervale</th><th>Stare</th></tr></thead>
    <tbody>
    <?php foreach ($overview as $r): ?>
      <tr>
        <td><a href="<?= e(admin_url('capacitate', ['zi' => $r['day']])) ?>"><?= $r['day'] === $day ? '<strong>' . e(date_ro($r['day'])) . '</strong>' : e(date_ro($r['day'])) ?></a></td>
        <td class="num"><?= (int)$r['orders'] ?></td>
        <td class="num"><?= (int)$r['reserved'] ?> / <?= (int)$r['cap'] ?></td>
        <td class="num"><?= (int)$r['slots'] ?></td>
        <td><?= (int)$r['blocked'] ? '<span class="badge badge--cancelled">blocată</span>' : ((int)$r['cap'] > 0 && (int)$r['reserved'] >= (int)$r['cap'] ? '<span class="badge badge--new">plină</span>' : '<span class="badge badge--on">deschisă</span>') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
