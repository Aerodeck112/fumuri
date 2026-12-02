<?php
/** Campanii email: lista. @var array $rows @var array $counts @var bool $cronOk @var string $driver @var int $batch */
use Fumuri\Services\Newsletter;

$badge = ['draft' => 'badge--review', 'sending' => 'badge--on', 'sent' => '', 'cancelled' => 'badge--off'];
?>
<div class="toolbar">
  <p class="lead" style="margin:0">Emailuri trimise doar clienților care au bifat acordul pentru comunicări comerciale. Fiecare mesaj are link de dezabonare.</p>
  <span class="spacer"></span>
  <a class="btn btn--primary" href="<?= e(admin_url('newsletter/nou')) ?>">Campanie nouă</a>
</div>
<?php if ($driver === 'log'): ?><p class="alert alert--warning">Emailurile nu se trimit: sunt doar salvate în jurnal. Configurează SMTP în <a href="<?= e(admin_url('emailuri')) ?>">Emailuri și notificări</a>.</p><?php endif; ?>
<?php if (!$cronOk): ?><p class="alert alert--warning">Sarcina cron nu a rulat în ultima oră. Campaniile se trimit în loturi de <?= (int)$batch ?> la fiecare rulare cron, deci fără cron nu pleacă. Vezi <a href="<?= e(admin_url('mentenanta')) ?>">Mentenanță</a>.</p><?php endif; ?>

<div class="stats">
  <?php foreach (Newsletter::SEGMENTS as $k => $l): ?>
  <div class="stat"><span class="stat__label"><?= e(explode(' (', $l)[0]) ?></span><strong class="stat__value"><?= (int)$counts[$k] ?></strong><span class="stat__trend muted">cu acord de marketing</span></div>
  <?php endforeach; ?>
</div>

<section class="card card--flush">
  <?php if (!$rows): ?>
    <p class="empty">Nicio campanie încă. Scrie prima campanie cu „Campanie nouă”.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Subiect</th><th>Segment</th><th>Stare</th><th class="num">Trimise</th><th class="num">Eșuate</th><th>Data</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $c): ?>
      <tr>
        <td><a href="<?= e(admin_url('newsletter/' . (int)$c['id'])) ?>"><strong><?= e($c['subject']) ?></strong></a><span class="sub"><?= e((string)$c['admin_name']) ?></span></td>
        <td><?= e(explode(' (', Newsletter::SEGMENTS[$c['segment']] ?? $c['segment'])[0]) ?></td>
        <td><span class="badge <?= e($badge[$c['status']] ?? '') ?>"><?= e(Newsletter::STATUSES[$c['status']] ?? $c['status']) ?></span></td>
        <td class="num"><?= (int)$c['sent'] ?><?= (int)$c['total'] ? ' / ' . (int)$c['total'] : '' ?></td>
        <td class="num"><?= (int)$c['failed'] ?></td>
        <td class="nowrap"><?= e(dmy($c['finished_at'] ?: ($c['started_at'] ?: $c['created_at']))) ?></td>
        <td class="actions"><a class="btn btn--sm" href="<?= e(admin_url('newsletter/' . (int)$c['id'])) ?>"><?= $c['status'] === 'draft' ? 'Editează' : 'Deschide' ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
