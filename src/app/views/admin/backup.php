<?php $mb = static fn($b) => number_format((int)$b / 1048576, 1, ',', '.') . ' MB'; ?>
<p class="lead">Un backup conține baza de date (produse, comenzi, clienți, setări) și, opțional, fotografiile încărcate. Arhivele stau într-un director inaccesibil din browser. Descarcă periodic o copie și păstreaz-o în afara serverului.</p>

<div class="grid grid--side grid--side-late">
  <section class="card card--flush">
    <h2>Arhive pe server</h2>
    <?php if (!$rows): ?>
      <p class="empty">Niciun backup încă. Creează primul backup din formularul alăturat.</p>
    <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Data</th><th>Tip</th><th>Mărime</th><th>Notă</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="nowrap"><?= e(dmy($r['created_at'])) ?><span class="sub"><?= e((string)$r['admin_name']) ?></span></td>
          <td><?= e(['manual' => 'Manual', 'pre-update' => 'Înainte de actualizare', 'pre-restore' => 'Înainte de restaurare', 'auto' => 'Automat'][$r['kind']] ?? $r['kind']) ?></td>
          <td class="nowrap"><?= $r['exists'] ? e($mb($r['size_bytes'])) : '<span class="badge badge--off">fișier lipsă</span>' ?></td>
          <td class="small"><?= e((string)$r['note']) ?><span class="sub mono"><?= e($r['file']) ?></span></td>
          <td class="actions">
            <?php if ($r['exists']): ?>
            <a class="btn btn--sm" href="<?= e(admin_url('backup/' . $r['id'] . '/descarca')) ?>">Descarcă</a>
            <details class="inline" style="display:inline-block;text-align:left;vertical-align:top">
              <summary class="btn btn--sm">Restaurează</summary>
              <form method="post" action="<?= e(admin_url('backup/' . $r['id'] . '/restaureaza')) ?>" data-confirm="Restaurarea înlocuiește TOATE datele actuale (comenzi, produse, setări) cu cele din <?= e(dmy($r['created_at'])) ?>. Continui?" style="padding:10px;border:1px solid var(--line);border-radius:6px;background:#fff;margin-top:6px;min-width:260px">
                <?= csrf_field() ?>
                <?= f_input('current', 'Parola contului tău', '', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?>
                <?= f_check('uploads', 'Restaurează și fotografiile', false) ?>
                <button class="btn btn--danger btn--sm" type="submit">Restaurează acest backup</button>
              </form>
            </details>
            <?php endif; ?>
            <?= post_button(admin_url('backup/' . $r['id'] . '/sterge'), 'Șterge', ['confirm' => 'Ștergi definitiv acest backup?', 'class' => 'btn btn--sm btn--danger']) ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <div>
    <section class="card">
      <h2>Creează un backup</h2>
      <form method="post" action="<?= e(admin_url('backup/creeaza')) ?>">
        <?= csrf_field() ?>
        <?= f_input('note', 'Notă (opțional)', '', ['attrs' => ['maxlength' => 200], 'placeholder' => 'ex. înainte de campania de Crăciun']) ?>
        <?= f_check('uploads', 'Include fotografiile', true, 'Fotografiile ocupă acum ' . $mb($uploadsSize) . '.') ?>
        <button class="btn btn--primary" type="submit">Creează backup acum</button>
      </form>
      <?php if ($free !== null): ?><p class="hint" style="margin-top:10px">Spațiu liber pe server: <?= e($mb($free)) ?>.</p><?php endif; ?>
    </section>
    <section class="card">
      <h2>Ce nu conține backupul</h2>
      <p class="small">Fișierul <code>storage/config.php</code> (datele de conectare la baza de date și cheia aplicației) nu este inclus, din motive de securitate. Păstrează o copie a lui separat: fără aceeași cheie, cheile Stripe și parola SMTP salvate în setări trebuie introduse din nou după o mutare pe alt server.</p>
    </section>
  </div>
</div>
