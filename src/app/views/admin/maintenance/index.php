<?php
/**
 * Mentenanta. @var bool $on @var array $flag @var string $mTitle @var string $mMessage @var array $health
 * @var array $status @var array $logs @var array $auto
 */
use Fumuri\Services\Maintenance;

$levels = ['ok' => ['badge--on', 'În regulă'], 'warn' => ['badge--review', 'De verificat'], 'error' => ['badge--off', 'Problemă']];
$problems = count(array_filter($health, static fn($h) => $h['level'] !== 'ok'));
?>
<div class="grid grid--2">
  <section class="card">
    <h2 class="card__title">Mod de mentenanță <?= yesno($on, 'Activ', 'Inactiv') ?></h2>
    <p class="hint">Cât timp este activ, vizitatorii văd pagina de mai jos (răspuns 503, ca Google să revină mai târziu). Administratorii autentificați văd site-ul normal și pot verifica totul înainte de redeschidere. Plățile în curs (webhook-urile Stripe) și sarcina cron continuă să funcționeze.</p>
    <?php if ($on && $flag['since']): ?><p class="alert alert--warning">Activ din <?= e(date('d.m.Y H:i', strtotime($flag['since']))) ?>.</p><?php endif; ?>
    <form method="post" action="<?= e(admin_url('mentenanta/mod')) ?>">
      <?= csrf_field() ?>
      <?= f_input('title', 'Titlul afișat vizitatorilor', $mTitle, ['required' => true, 'attrs' => ['maxlength' => 120]]) ?>
      <?= f_textarea('message', 'Mesaj', $mMessage, ['rows' => 3, 'hint' => 'De exemplu, când reveniți. Fără date de contact inventate: folosește telefonul restaurantului.', 'attrs' => ['maxlength' => 400]]) ?>
      <div class="form-actions">
        <button class="btn" type="submit" name="action" value="save">Salvează textele</button>
        <?php if ($on): ?>
        <button class="btn btn--primary" type="submit" name="action" value="off">Dezactivează mentenanța</button>
        <?php else: ?>
        <button class="btn btn--danger" type="submit" name="action" value="on" data-confirm-click="Site-ul public va fi indisponibil până dezactivezi mentenanța. Continui?">Activează mentenanța</button>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="card">
    <h2 class="card__title">Verificări <?= $problems ? '<span class="badge badge--review">' . $problems . ' de verificat</span>' : '<span class="badge badge--on">Totul în regulă</span>' ?></h2>
    <ul class="checks">
      <?php foreach ($health as $h): ?>
      <li><span class="badge <?= e($levels[$h['level']][0]) ?>"><?= e($levels[$h['level']][1]) ?></span>
        <div><strong><?= e($h['label']) ?></strong><span class="sub"><?= e($h['text']) ?></span></div></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<section class="card" id="unelte">
  <h2 class="card__title">Unelte de întreținere</h2>
  <div class="tools">
    <?php foreach (Maintenance::TASKS as $key => [$label, $hint]): ?>
    <form method="post" action="<?= e(admin_url('mentenanta/sarcina')) ?>" class="tool"<?= $key === 'optimize' ? ' data-confirm="Optimizezi toate tabelele? Poate dura câteva zeci de secunde."' : '' ?>>
      <?= csrf_field() ?><input type="hidden" name="task" value="<?= e($key) ?>">
      <div><strong><?= e($label) ?></strong><span class="sub"><?= e($hint) ?></span></div>
      <button class="btn btn--sm" type="submit">Rulează</button>
    </form>
    <?php endforeach; ?>
  </div>
</section>

<div class="grid grid--2">
  <section class="card" id="automat">
    <h2 class="card__title">Întreținere automată</h2>
    <p class="hint">Se execută prin sarcina cron (la 5 minute). Backupul automat se face noaptea, după ora 3:00; se păstrează ultimele 8 backupuri automate, cele manuale nu se șterg singure.</p>
    <form method="post" action="<?= e(admin_url('mentenanta/mod')) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="auto">
      <?= f_select('auto_backup', 'Backup automat al bazei de date', ['off' => 'Dezactivat', 'daily' => 'Zilnic', 'weekly' => 'Săptămânal'], $auto['mode'], ['hint' => $auto['last'] !== '' ? 'Ultimul backup automat: ' . dmy($auto['last']) . '.' : 'Încă nu s-a făcut niciun backup automat.']) ?>
      <?= f_check('auto_backup_uploads', 'Include și fotografiile', $auto['uploads'], 'Backupurile devin mult mai mari. De regulă ajunge un backup manual cu fotografii după ce schimbi multe imagini.') ?>
      <?= f_input('log_days', 'Păstrează jurnalele', $auto['log_days'], ['suffix' => 'zile', 'hint' => 'Între 30 și 730 de zile. Fișierele mai vechi se șterg automat.', 'attrs' => ['inputmode' => 'numeric']]) ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează întreținerea automată</button></div>
    </form>
  </section>

  <section class="card" id="jurnale">
    <h2 class="card__title">Jurnale</h2>
    <?php if (!$logs): ?><p class="empty">Niciun jurnal.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Fișier</th><th class="num">Mărime</th><th>Modificat</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
      <tbody>
      <?php foreach (array_slice($logs, 0, 12) as $l): ?>
        <tr>
          <td><a href="<?= e(admin_url('mentenanta/jurnal', ['f' => $l['name']])) ?>"><code><?= e($l['name']) ?></code></a></td>
          <td class="num"><?= e(Maintenance::bytes($l['size'])) ?></td>
          <td class="nowrap"><?= e(date('d.m.Y H:i', $l['mtime'])) ?></td>
          <td class="actions"><a class="btn btn--sm" href="<?= e(admin_url('mentenanta/jurnal', ['f' => $l['name']])) ?>">Deschide</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="hint"><code>php-…</code> = erori PHP, <code>error-…</code> = erori ale aplicației, <code>payments-…</code> = plăți, <code>mail-…</code> = emailuri. Acțiunile administratorilor sunt în <a href="<?= e(admin_url('securitate')) ?>">Securitate → Jurnal de audit</a>.</p>
    <?php endif; ?>
  </section>
</div>

<section class="card">
  <h2 class="card__title">Starea sistemului</h2>
  <div class="grid grid--3">
    <?php foreach ($status as $group => $rows): ?>
    <div>
      <h3 class="muted small"><?= e($group) ?></h3>
      <dl class="kv">
        <?php foreach ($rows as $k => $val): ?><dt><?= e($k) ?></dt><dd><?= e($val) ?></dd><?php endforeach; ?>
      </dl>
    </div>
    <?php endforeach; ?>
  </div>
</section>
