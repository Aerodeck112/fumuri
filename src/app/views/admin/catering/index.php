<?php
use Fumuri\Services\Catering;

$badge = ['new' => 'new', 'offered' => 'preparing', 'accepted' => 'ready', 'declined' => 'cancelled', 'cancelled' => 'cancelled', 'completed' => 'completed'];
$events = ['corporate' => 'Corporate', 'aniversare' => 'Aniversare', 'botez' => 'Botez', 'nunta' => 'Nuntă', 'petrecere' => 'Petrecere', 'altul' => 'Alt eveniment'];
$cat = null;
?>
<?php if (!$s['enabled']): ?>
<p class="alert alert--warning">Cateringul este <strong>oprit</strong> pe site. Alege produsele din configurator (mai jos, la „Setări”) și activează modulul.</p>
<?php endif; ?>
<div class="tabs">
  <a href="<?= e(admin_url('catering')) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>Toate</a>
  <?php foreach (Catering::STATUSES as $k => $l): ?><a href="<?= e(admin_url('catering', ['status' => $k])) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?> (<?= (int)($counts[$k] ?? 0) ?>)</a><?php endforeach; ?>
</div>
<section class="card card--flush">
  <?php if (!$rows): ?><p class="empty">Nicio cerere de catering.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Eveniment</th><th class="num">Persoane</th><th>Client</th><th class="num">Estimare</th><th class="num">Ofertă</th><th>Stare</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= e(admin_url('catering/' . $r['id'])) ?>"><strong><?= e(date('d.m.Y', strtotime($r['day']))) ?></strong></a><span class="sub"><?= e($events[$r['event_type']] ?? '') ?> · cerută <?= e(dmy($r['created_at'], false)) ?></span></td>
        <td class="num"><?= (int)$r['guests'] ?></td>
        <td><?= e($r['customer_name']) ?><?= $r['company'] ? ' <span class="muted">(' . e($r['company']) . ')</span>' : '' ?><span class="sub"><a href="<?= e(tel_href($r['customer_phone'])) ?>"><?= e($r['customer_phone']) ?></a></span></td>
        <td class="num"><?= (int)$r['estimate_cents'] > 0 ? e(money((int)$r['estimate_cents'])) : '—' ?></td>
        <td class="num"><?= $r['offer_cents'] !== null ? '<strong>' . e(money((int)$r['offer_cents'])) . '</strong>' : '—' ?></td>
        <td><span class="badge badge--<?= e($badge[$r['status']]) ?>"><?= e(Catering::STATUSES[$r['status']]) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="card" id="setari">
  <h2>Setări catering</h2>
  <form method="post" action="<?= e(admin_url('catering/setari')) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
      <?= f_check('enabled', 'Cateringul este activ pe site', $s['enabled'], 'Apare „Catering” în meniu și pagina /catering.') ?>
      <?= f_check('delivery', 'Oferim și livrare la locație', $s['delivery'], 'Clientul poate cere livrare și scrie adresa.') ?>
      <?= f_input('min_guests', 'Număr minim de persoane', $s['min_guests'], ['type' => 'number', 'attrs' => ['min' => 1]]) ?>
      <?= f_input('lead_days', 'Cu câte zile înainte', $s['lead_days'], ['type' => 'number', 'suffix' => 'zile', 'attrs' => ['min' => 0]]) ?>
      <?= f_textarea('intro', 'Text de introducere (opțional)', $s['intro'], ['rows' => 2, 'class' => 'wide', 'hint' => 'Apare sub titlul paginii de catering. Dacă rămâne gol, se folosește textul standard.']) ?>
    </div>
    <fieldset class="group"><legend>Produse în configurator</legend>
      <p class="hint" style="margin-bottom:8px">Bifează produsele pe care le oferi la catering. Clientul alege cantitățile și vede o estimare calculată din prețurile de aici; oferta finală o stabilești tu.</p>
      <div class="form-grid">
      <?php foreach ($products as $p): if ($cat !== $p['category_name']): $cat = $p['category_name']; ?>
        <p class="wide" style="font-weight:600;margin:10px 0 2px"><?= e($cat) ?></p>
      <?php endif; ?>
        <label class="check"><input type="checkbox" name="products[]" value="<?= (int)$p['id'] ?>"<?= (int)$p['is_catering'] ? ' checked' : '' ?>> <span><?= e($p['name']) ?><small><?= e(money((int)$p['price_cents'])) ?><?= $p['weight_grams'] ? ' · ' . (int)$p['weight_grams'] . ' g' : '' ?></small></span></label>
      <?php endforeach; ?>
      </div>
    </fieldset>
    <input type="hidden" name="_end" value="1">
    <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează setările</button></div>
  </form>
</section>
