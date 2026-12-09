<?php
use Fumuri\Services\Reservations;

$labels = ['confirmed' => 'Confirmă', 'declined' => 'Refuză', 'completed' => 'Au venit', 'no_show' => 'Nu au venit', 'cancelled' => 'Anulează'];
$badge = ['new' => 'new', 'confirmed' => 'ready', 'declined' => 'cancelled', 'cancelled' => 'cancelled', 'completed' => 'completed', 'no_show' => 'preparing'];
$events = ['aniversare' => 'Aniversare', 'corporate' => 'Corporate', 'botez' => 'Botez', 'nunta' => 'Nuntă', 'altul' => 'Alt eveniment'];
$days = [1 => 'Luni', 2 => 'Marți', 3 => 'Miercuri', 4 => 'Joi', 5 => 'Vineri', 6 => 'Sâmbătă', 0 => 'Duminică'];
?>
<?php if (!$s['enabled']): ?>
<p class="alert alert--warning">Rezervările sunt <strong>oprite</strong> pe site. Completează programul de rezervări din „Setări” (mai jos) și activează modulul.</p>
<?php endif; ?>
<div class="stats">
  <a class="stat<?= $pending > 0 ? ' stat--hot' : '' ?>" href="<?= e(admin_url('rezervari', ['status' => 'new'])) ?>"><span class="stat__label">De confirmat</span><strong class="stat__value"><?= (int)$pending ?></strong></a>
  <a class="stat" href="<?= e(admin_url('rezervari', ['zi' => date('Y-m-d')])) ?>"><span class="stat__label">Persoane confirmate azi</span><strong class="stat__value"><?= (int)$todayGuests ?></strong></a>
</div>

<form class="filters" method="get" action="<?= e(admin_url('rezervari')) ?>">
  <div class="field"><label for="zi">Ziua</label><input type="date" id="zi" name="zi" value="<?= e((string)$day) ?>"></div>
  <div class="field"><label for="status">Status</label><select id="status" name="status"><option value="">Toate</option>
    <?php foreach (Reservations::STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <button class="btn btn--dark" type="submit">Filtrează</button>
  <?php if ($day || $status): ?><a class="btn" href="<?= e(admin_url('rezervari')) ?>">Următoarele rezervări</a><?php endif; ?>
</form>

<section class="card card--flush">
  <h2><?= $day ? 'Rezervări pentru ' . e(date_ro($day)) : ($status ? 'Rezervări: ' . e(Reservations::STATUSES[$status]) : 'Următoarele rezervări') ?></h2>
  <?php if (!$rows): ?><p class="empty">Nicio rezervare.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Când</th><th>Persoane</th><th>Client</th><th>Tip și mesaj</th><th>Status</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="nowrap"><strong><?= e(date('d.m', strtotime($r['day']))) ?> · <?= e(time_hm($r['time'])) ?></strong><span class="sub">cerută <?= e(dmy($r['created_at'])) ?></span></td>
        <td class="num"><strong style="font-size:20px"><?= (int)$r['guests'] ?></strong></td>
        <td><?= e($r['customer_name']) ?><span class="sub"><a href="<?= e(tel_href($r['customer_phone'])) ?>"><?= e($r['customer_phone']) ?></a> · <?= e($r['customer_email']) ?></span></td>
        <td class="small"><?= $r['kind'] === 'event' ? '<span class="badge badge--confirmed">Eveniment: ' . e($events[$r['event_type']] ?? 'altul') . '</span>' : 'Masă' ?>
          <?php if ($r['notes']): ?><span class="sub"><?= e($r['notes']) ?></span><?php endif; ?>
          <?php if ($r['admin_note']): ?><span class="sub">Răspuns: <?= e($r['admin_note']) ?></span><?php endif; ?></td>
        <td><span class="badge badge--<?= e($badge[$r['status']]) ?>"><?= e(Reservations::STATUSES[$r['status']]) ?></span></td>
        <td class="actions">
          <?php if (Reservations::TRANSITIONS[$r['status']]): ?>
          <form method="post" action="<?= e(admin_url('rezervari/' . $r['id'] . '/status')) ?>" class="inline">
            <?= csrf_field() ?><input type="hidden" name="zi" value="<?= e((string)$day) ?>">
            <input type="text" name="note" placeholder="Mesaj pentru client (opțional)" maxlength="500" style="width:210px;min-height:34px;padding:4px 8px" aria-label="Mesaj pentru client">
            <?php foreach (Reservations::TRANSITIONS[$r['status']] as $i => $to): ?>
            <button class="btn btn--sm<?= $i === 0 ? ' btn--primary' : ($to === 'declined' || $to === 'cancelled' ? ' btn--danger' : '') ?>" type="submit" name="status" value="<?= e($to) ?>" data-keep<?= in_array($to, ['declined', 'cancelled'], true) ? ' data-confirm-click="' . e($labels[$to]) . ' rezervarea pentru ' . e($r['customer_name']) . '?"' : '' ?>><?= e($labels[$to]) ?></button>
            <?php endforeach; ?>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<p class="hint">La „Confirmă” și „Refuză”, clientul primește email (cu mesajul tău, dacă scrii unul).</p>

<?php if ($canSettings): ?>
<section class="card" id="setari">
  <h2>Setări rezervări</h2>
  <form method="post" action="<?= e(admin_url('rezervari/setari')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <?= f_check('enabled', 'Rezervările sunt active pe site', $s['enabled'], 'Apare „Rezervări” în meniu și pagina /rezervari.') ?>
      <?= f_check('events', 'Primește și cereri pentru evenimente', $s['events'], 'Aniversări, corporate, botezuri, nunți – se confirmă mereu manual.') ?>
      <?= f_check('auto', 'Confirmă automat rezervările de mese', $s['auto'], 'Doar dacă este completat numărul total de locuri.') ?>
    </div>
    <fieldset class="group"><legend>Ore la care se poate rezerva</legend>
      <p class="hint" style="margin-bottom:8px">Prima și ultima oră de sosire, pentru fiecare zi. Lasă goale zilele fără rezervări.</p>
      <div class="form-grid form-grid--pairs">
        <?php foreach ($days as $wd => $name): ?>
        <div class="field"><label><?= e($name) ?></label>
          <div class="pair"><input type="time" name="hours[<?= $wd ?>][open]" value="<?= e($hours[$wd]['open'] ?? '') ?>" aria-label="<?= e($name) ?> – prima oră">
          <input type="time" name="hours[<?= $wd ?>][close]" value="<?= e($hours[$wd]['close'] ?? '') ?>" aria-label="<?= e($name) ?> – ultima oră"></div></div>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="form-grid">
      <?= f_input('capacity', 'Număr total de locuri', $s['capacity'] ?: '', ['type' => 'number', 'hint' => 'Gol = fără limită automată (confirmi tu fiecare cerere).', 'attrs' => ['min' => 0]]) ?>
      <?= f_input('duration', 'Durata unei rezervări', $s['duration'], ['type' => 'number', 'suffix' => 'minute', 'hint' => 'Cât timp ocupă o masă.']) ?>
      <?= f_input('slot', 'Pas între ore', $s['slot'], ['type' => 'number', 'suffix' => 'minute']) ?>
      <?= f_input('max_party', 'Maximum persoane la o masă', $s['max_party'], ['type' => 'number', 'hint' => 'Peste acest număr, clientul trimite cerere de eveniment.']) ?>
      <?= f_input('lead', 'Cu cât timp înainte', $s['lead'], ['type' => 'number', 'suffix' => 'ore']) ?>
      <?= f_input('ahead', 'Rezervări în avans', $s['ahead'], ['type' => 'number', 'suffix' => 'zile']) ?>
      <?= f_textarea('blocked', 'Zile fără rezervări', $s['blocked'], ['rows' => 3, 'hint' => 'Câte o dată pe rând, în formatul 2026-12-25.', 'class' => 'wide']) ?>
    </div>
    <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează setările</button></div>
  </form>
</section>
<?php endif; ?>
