<?php
use Fumuri\Services\Catering;

$events = ['corporate' => 'Corporate', 'aniversare' => 'Aniversare', 'botez' => 'Botez', 'nunta' => 'Nuntă', 'petrecere' => 'Petrecere', 'altul' => 'Alt eveniment'];
$old = \Fumuri\Core\Session::pullOld();
$canOffer = in_array('offered', $next, true);
?>
<div class="toolbar">
  <a class="btn btn--sm" href="<?= e(admin_url('catering')) ?>">← Toate cererile</a>
  <span class="badge"><?= e(Catering::STATUSES[$r['status']]) ?></span>
  <span class="spacer"></span>
  <a class="btn btn--sm" href="<?= e(url('/catering/' . $r['token'], [], 'ro')) ?>" target="_blank" rel="noopener">Pagina clientului</a>
  <button class="btn btn--sm" type="button" data-print>Tipărește</button>
</div>
<div class="grid grid--side">
  <div>
    <section class="card card--flush">
      <h2>Produse cerute</h2>
      <?php if (!$items): ?><p class="empty">Clientul nu a ales produse; vezi mesajul lui.</p><?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Produs</th><th class="num">Cantitate</th><th class="num">Preț</th><th class="num">Valoare</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
          <tr><td><strong><?= e($it['name']) ?></strong><?= $it['size'] !== '' ? ' <span class="muted small">' . e($it['size']) . '</span>' : '' ?><span class="sub"><?= e($it['category']) ?></span></td>
            <td class="num"><?= e(qty_fmt($it['qty'])) ?> <?= e($it['unit']) ?></td><td class="num"><?= e(money((int)$it['unit_price_cents'])) ?></td><td class="num"><?= e(money((int)$it['line_cents'])) ?></td></tr>
        <?php endforeach; ?>
          <tr><td colspan="3" class="right"><strong>Estimare (prețuri de listă)</strong></td><td class="num"><strong><?= e(money((int)$r['estimate_cents'])) ?></strong></td></tr>
          <tr><td colspan="3" class="right muted">Pe persoană</td><td class="num"><?= e(money((int)round((int)$r['estimate_cents'] / max(1, (int)$r['guests'])))) ?></td></tr>
        </tbody>
      </table></div>
      <?php endif; ?>
    </section>
    <?php if ($r['notes']): ?><section class="card"><h2>Mesajul clientului</h2><p class="ticket__note"><?= nl2br(e($r['notes'])) ?></p></section><?php endif; ?>

    <?php if ($canOffer): ?>
    <section class="card no-print">
      <h2><?= $r['status'] === 'new' ? 'Trimite oferta' : 'Trimite o ofertă nouă' ?></h2>
      <form method="post" action="<?= e(admin_url('catering/' . $r['id'] . '/oferta')) ?>">
        <?= csrf_field() ?>
        <?= f_input('offer', 'Preț ofertă (TVA inclus)', $old['offer'] ?? lei($r['offer_cents'] ?? ($r['estimate_cents'] ?: null)), ['required' => true, 'suffix' => 'lei', 'attrs' => ['inputmode' => 'decimal']]) ?>
        <?= f_textarea('offer_note', 'Detalii pentru client', $old['offer_note'] ?? $r['offer_note'], ['rows' => 5, 'hint' => 'Ce include oferta, condiții de plată și de anulare, ora de ridicare sau de livrare.']) ?>
        <button class="btn btn--primary" type="submit">Trimite oferta pe email</button>
      </form>
    </section>
    <?php endif; ?>
  </div>
  <div>
    <section class="card">
      <h2>Eveniment</h2>
      <dl class="kv">
        <dt>Tip</dt><dd><?= e($events[$r['event_type']] ?? '') ?></dd>
        <dt>Data</dt><dd><strong><?= e(date_ro($r['day'])) ?></strong></dd>
        <dt>Persoane</dt><dd><?= (int)$r['guests'] ?></dd>
        <dt>Predare</dt><dd><?= $r['fulfillment'] === 'delivery' ? 'Livrare: ' . e($r['address']) : 'Ridicare de la restaurant' ?></dd>
        <dt>Cerută</dt><dd><?= e(dmy($r['created_at'])) ?></dd>
        <?php if ($r['offer_cents'] !== null): ?><dt>Ofertă</dt><dd><strong><?= e(money((int)$r['offer_cents'])) ?></strong> <span class="muted small">trimisă <?= e(dmy($r['offered_at'])) ?></span></dd><?php endif; ?>
        <?php if ($r['answered_at']): ?><dt>Răspuns client</dt><dd><?= e(dmy($r['answered_at'])) ?></dd><?php endif; ?>
      </dl>
    </section>
    <section class="card">
      <h2>Client</h2>
      <dl class="kv">
        <dt>Nume</dt><dd><?= e($r['customer_name']) ?></dd>
        <?php if ($r['company']): ?><dt>Firmă</dt><dd><?= e($r['company']) ?></dd><?php endif; ?>
        <dt>Telefon</dt><dd><a href="<?= e(tel_href($r['customer_phone'])) ?>"><?= e($r['customer_phone']) ?></a></dd>
        <dt>Email</dt><dd><a href="mailto:<?= e($r['customer_email']) ?>"><?= e($r['customer_email']) ?></a></dd>
      </dl>
    </section>
    <?php $manual = array_values(array_diff($next, ['offered'])); if ($manual): ?>
    <section class="card no-print">
      <h2>Schimbă starea</h2>
      <form method="post" action="<?= e(admin_url('catering/' . $r['id'] . '/status')) ?>" class="toolbar" style="margin:0">
        <?= csrf_field() ?>
        <?php foreach ($manual as $to): ?>
        <button class="btn btn--sm<?= $to === 'cancelled' ? ' btn--danger' : '' ?>" type="submit" name="status" value="<?= e($to) ?>" data-keep<?= $to === 'cancelled' ? ' data-confirm-click="Anulezi această cerere?"' : '' ?>><?= e(['accepted' => 'Marchează acceptată (telefonic)', 'declined' => 'Marchează refuzată', 'completed' => 'Marchează livrată', 'cancelled' => 'Anulează'][$to] ?? $to) ?></button>
        <?php endforeach; ?>
      </form>
    </section>
    <?php endif; ?>
  </div>
</div>
