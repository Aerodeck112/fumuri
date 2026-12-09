<?php
/**
 * Fisa clientului. @var array $c @var array $stats @var int $cancelled @var array $orders @var array $favorites
 * @var array $reservations @var array $catering @var ?array $club @var array $emails
 */
use Fumuri\Services\Catering;
use Fumuri\Services\Reservations;

$n = (int)$stats['n'];
$avg = $n > 0 ? (int)round((int)$stats['total'] / $n) : 0;
$daysSince = $stats['last_at'] ? (int)floor((time() - strtotime($stats['last_at'])) / 86400) : null;
$qty = static fn(mixed $v): string => rtrim(rtrim(number_format((float)$v, 2, ',', '.'), '0'), ',');
?>
<div class="toolbar">
  <a class="btn btn--sm" href="<?= e(admin_url('clienti')) ?>">← Toți clienții</a>
  <?php if ($n >= 3): ?><span class="badge badge--on">Client fidel</span><?php endif; ?>
  <?php if ($n >= 1 && $daysSince !== null && $daysSince > 90): ?><span class="badge badge--review">Inactiv de <?= (int)$daysSince ?> zile</span><?php endif; ?>
  <?php if ($club): ?><span class="badge">FUMURI Club · <?= e($club['tier']) ?></span><?php endif; ?>
  <span class="spacer"></span>
  <a class="btn btn--sm" href="<?= e(admin_url('comenzi', ['q' => $c['email']])) ?>">Toate comenzile</a>
</div>

<div class="stats">
  <div class="stat"><span class="stat__label">Comenzi</span><strong class="stat__value"><?= $n ?></strong><span class="stat__trend muted"><?= (int)$stats['completed'] ?> finalizate<?= $cancelled ? ' · ' . $cancelled . ' anulate' : '' ?></span></div>
  <div class="stat"><span class="stat__label">Total comandat</span><strong class="stat__value"><?= e(money_card((int)$stats['total'])) ?></strong></div>
  <div class="stat"><span class="stat__label">Valoarea medie</span><strong class="stat__value"><?= e(money_card($avg)) ?></strong></div>
  <div class="stat"><span class="stat__label">Ultima comandă</span><strong class="stat__value"><?= $stats['last_at'] ? e(date('d.m.Y', strtotime($stats['last_at']))) : '—' ?></strong><span class="stat__trend muted"><?= $stats['first_at'] ? 'prima: ' . e(date('d.m.Y', strtotime($stats['first_at']))) : 'nicio comandă încă' ?></span></div>
</div>

<div class="grid grid--side">
  <div>
    <section class="card card--flush">
      <h2 class="card__title">Comenzi</h2>
      <?php if (!$orders): ?><p class="empty">Clientul nu are comenzi.</p><?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Comandă</th><th>Ridicare / livrare</th><th>Stare</th><th>Plată</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><a href="<?= e(admin_url('comenzi/' . (int)$o['id'])) ?>"><strong><?= e($o['number']) ?></strong></a><span class="sub"><?= e(dmy($o['created_at'])) ?></span></td>
            <td class="nowrap"><?= e(date('d.m.Y', strtotime($o['pickup_day']))) ?><?= $o['slot_start'] ? ' ' . e(time_hm($o['slot_start'])) . '–' . e(time_hm($o['slot_end'])) : '' ?></td>
            <td><?= status_badge($o['status']) ?></td>
            <td><?= e(\Fumuri\Services\Orders::PAYMENT_STATUSES[$o['payment_status']] ?? $o['payment_status']) ?></td>
            <td class="num"><?= e(money((int)$o['total_cents'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </section>

    <?php if ($reservations): ?>
    <section class="card card--flush">
      <h2 class="card__title">Rezervări</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Data</th><th>Tip</th><th class="num">Persoane</th><th>Stare</th></tr></thead>
        <tbody><?php foreach ($reservations as $rv): ?><tr>
          <td><a href="<?= e(admin_url('rezervari', ['zi' => $rv['day']])) ?>"><?= e(date('d.m.Y', strtotime($rv['day']))) ?> <?= e(time_hm($rv['time'])) ?></a></td>
          <td><?= $rv['kind'] === 'event' ? 'Eveniment' : 'Masă' ?></td><td class="num"><?= (int)$rv['guests'] ?></td>
          <td><?= e(Reservations::STATUSES[$rv['status']] ?? $rv['status']) ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    </section>
    <?php endif; ?>

    <?php if ($catering): ?>
    <section class="card card--flush">
      <h2 class="card__title">Cereri de catering</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Eveniment</th><th class="num">Persoane</th><th>Stare</th><th class="num">Ofertă / estimare</th></tr></thead>
        <tbody><?php foreach ($catering as $cr): ?><tr>
          <td><a href="<?= e(admin_url('catering/' . (int)$cr['id'])) ?>"><?= e(date('d.m.Y', strtotime($cr['day']))) ?></a></td><td class="num"><?= (int)$cr['guests'] ?></td>
          <td><?= e(Catering::STATUSES[$cr['status']] ?? $cr['status']) ?></td>
          <td class="num"><?= e(money((int)($cr['offer_cents'] ?? $cr['estimate_cents']))) ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    </section>
    <?php endif; ?>

    <?php if ($emails): ?>
    <section class="card card--flush">
      <h2 class="card__title">Ultimele emailuri trimise</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Data</th><th>Subiect</th><th>Stare</th></tr></thead>
        <tbody><?php foreach ($emails as $em): ?><tr><td class="nowrap"><?= e(dmy($em['created_at'])) ?></td><td><?= e($em['subject']) ?></td><td><?= $em['status'] === 'sent' ? '<span class="badge badge--on">trimis</span>' : '<span class="badge badge--off">' . e($em['status']) . '</span>' ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    </section>
    <?php endif; ?>
  </div>

  <div>
    <section class="card">
      <h2 class="card__title">Contact</h2>
      <dl class="kv">
        <dt>Nume</dt><dd><?= e($c['name']) ?></dd>
        <dt>Email</dt><dd><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></dd>
        <dt>Telefon</dt><dd><?php if ($c['phone']): ?><a href="<?= e(tel_href($c['phone'])) ?>"><?= e($c['phone']) ?></a><?php else: ?>—<?php endif; ?></dd>
        <dt>Client din</dt><dd><?= e(dmy($c['created_at'], false)) ?></dd>
        <dt>Marketing</dt><dd><?= yesno($c['marketing_opt_in'], 'Acord din ' . ($c['marketing_opt_in_at'] ? dmy($c['marketing_opt_in_at'], false) : '—'), 'Fără acord') ?></dd>
      </dl>
      <?php if ((int)$c['marketing_opt_in'] === 1): ?>
      <?= post_button(admin_url('clienti/' . (int)$c['id'] . '/marketing'), 'Retrage acordul de marketing', ['confirm' => 'Retragi acordul de marketing al clientului? Se face la cererea lui; nu va mai primi comunicări comerciale.', 'class' => 'btn btn--sm']) ?>
      <?php endif; ?>
    </section>

    <?php if ($club): ?>
    <section class="card">
      <h2 class="card__title">FUMURI Club</h2>
      <dl class="kv">
        <dt>Nivel</dt><dd><?= e($club['tier']) ?></dd>
        <dt>Puncte</dt><dd><?= e(number_format((int)$club['points'], 0, ',', '.')) ?></dd>
        <dt>Portofel</dt><dd><?= e(money((int)$club['wallet_cents'])) ?></dd>
      </dl>
      <?php if (\Fumuri\Core\Auth::can('club')): ?><p><a class="btn btn--sm" href="<?= e(admin_url('club/membru/' . (int)$club['id'])) ?>">Deschide contul de club</a></p><?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($favorites): ?>
    <section class="card">
      <h2 class="card__title">Ce comandă cel mai des</h2>
      <ul class="plain">
        <?php foreach ($favorites as $fv): ?><li><?= e($qty($fv['qty'])) ?> × <?= e($fv['name']) ?></li><?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>

    <section class="card">
      <h2 class="card__title">Notă internă</h2>
      <form method="post" action="<?= e(admin_url('clienti/' . (int)$c['id'] . '/nota')) ?>">
        <?= csrf_field() ?>
        <?= f_textarea('notes', 'Vizibilă doar personalului', $c['notes'] ?? '', ['rows' => 4, 'hint' => 'De exemplu preferințe sau ce s-a discutat la telefon. Nu scrie date sensibile (sănătate, alergii se trec doar cu acordul clientului).', 'attrs' => ['maxlength' => 2000]]) ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează nota</button></div>
      </form>
    </section>
  </div>
</div>
