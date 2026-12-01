<?php
/** Securitate: stare, 2FA obligatoriu, jurnal de audit. */
$c = $checks;
$qs = static fn(array $extra = []) => array_merge($query, $extra);
$check = static function (string $state, string $title, string $text): string {
    return '<li class="is-' . e($state) . '"><span class="mark" aria-hidden="true">' . ($state === 'ok' ? '✓' : '!') . '</span><span><strong>' . e($title) . '</strong><small>' . $text . '</small></span></li>';
};
$n2 = count($c['no2fa']);
$adminNames = array_column($admins, 'name', 'id');
?>
<div class="grid grid--2">
  <section class="card">
    <h2>Starea instalării</h2>
    <ul class="checklist">
      <?= $check($c['https'] ? 'ok' : 'block', 'Conexiune securizată (HTTPS)', $c['https']
          ? 'Adresa site-ului este ' . e($c['appUrl']) . '.'
          : 'Adresa site-ului (' . e($c['appUrl'] !== '' ? $c['appUrl'] : 'nesetată') . ') nu începe cu https://. Parolele și datele clienților circulă necriptat. Activează certificatul SSL din cPanel, apoi schimbă adresa în storage/config.php.') ?>
      <?= $check($c['debug'] ? 'block' : 'ok', 'Mod de depanare', $c['debug']
          ? 'Modul de depanare este PORNIT: erorile afișează detalii tehnice vizitatorilor. Pe site-ul public pune <code>\'debug\' =&gt; false</code> în storage/config.php.'
          : 'Oprit. Erorile sunt scrise doar în jurnalul de pe server.') ?>
      <?= $check($c['installDir'] ? 'todo' : 'ok', 'Programul de instalare', $c['installDir']
          ? 'Directorul <code>/install</code> încă există pe server. ' . ($c['installed'] ? 'Este dezactivat după instalare (nu mai poate fi rulat), dar îl poți șterge prin File Manager sau FTP, pentru siguranță.' : 'Șterge-l după ce termini instalarea.')
          : 'Directorul <code>/install</code> a fost șters.') ?>
      <?= $check($n2 === 0 ? 'ok' : 'todo', 'Autentificare în doi pași', $n2 === 0
          ? 'Toate cele ' . (int)$c['activeAdmins'] . ' conturi active o folosesc.'
          : ($n2 === 1 ? 'Un cont activ (din ' . (int)$c['activeAdmins'] . ') nu o folosește: ' : $n2 . ' din ' . (int)$c['activeAdmins'] . ' conturi active nu o folosesc: ') . e(implode(', ', array_column($c['no2fa'], 'name'))) . '.') ?>
      <?= $check($c['owners'] > 1 ? 'ok' : 'todo', 'Conturi de proprietar', $c['owners'] > 1
          ? (int)$c['owners'] . ' proprietari activi.'
          : 'Un singur proprietar activ. Dacă își pierde accesul, nimeni nu mai poate administra utilizatorii – ia în calcul un al doilea cont de proprietar, păstrat în siguranță.') ?>
      <?= $check($c['phpOk'] ? 'ok' : 'todo', 'Versiunea PHP', 'Serverul rulează PHP ' . e($c['php']) . '.' . ($c['phpOk'] ? '' : ' Aplicația este gândită pentru PHP 8.3 sau mai nou – schimbă versiunea din cPanel.')) ?>
      <?= $check($c['failedLogins'] > 20 ? 'todo' : 'ok', 'Autentificări eșuate în ultimele 24 de ore', (int)$c['failedLogins'] . ($c['failedLogins'] > 20 ? ' – neobișnuit de multe. Verifică jurnalul de mai jos (filtrul „auth”).' : '. După mai multe încercări greșite, autentificarea este blocată temporar.')) ?>
    </ul>
  </section>

  <section class="card">
    <h2>Autentificare în doi pași obligatorie <?= yesno($require2fa, 'Da', 'Nu') ?></h2>
    <p class="lead">Când este obligatorie, niciun utilizator nu poate folosi administrarea până nu își configurează aplicația de autentificare. Recomandat înainte de lansare: aici sunt comenzile și datele clienților.</p>
    <form method="post" action="<?= e(admin_url('securitate')) ?>">
      <?= csrf_field() ?>
      <?= f_check('require_2fa', 'Cere autentificarea în doi pași tuturor utilizatorilor', $require2fa) ?>
      <?php if (!$my2fa): ?>
      <p class="alert alert--warning">Contul tău nu are încă autentificarea în doi pași. Activeaz-o din <a href="<?= e(admin_url('profil')) ?>#doi-pasi">Contul meu</a>; abia apoi o poți face obligatorie pentru toți.</p>
      <?php endif; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează</button></div>
    </form>
  </section>
</div>

<section class="card card--flush" id="jurnal">
  <h2>Jurnal de audit <small><?= (int)$total ?> <?= $total === 1 ? 'înregistrare' : 'înregistrări' ?></small></h2>
  <form class="filters" method="get" action="<?= e(admin_url('securitate')) ?>" style="padding:12px 14px 0">
    <div class="field"><label for="actiune">Acțiune (începe cu)</label><input type="search" id="actiune" name="actiune" value="<?= e($f['actiune']) ?>" maxlength="80" placeholder="de exemplu: auth sau order.status" spellcheck="false"></div>
    <div class="field"><label for="utilizator">Utilizator</label>
      <select id="utilizator" name="utilizator"><option value="">Toți</option>
        <?php foreach ($admins as $a): ?><option value="<?= (int)$a['id'] ?>"<?= $f['utilizator'] === (int)$a['id'] ? ' selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
      </select></div>
    <button class="btn btn--dark" type="submit">Filtrează</button>
    <?php if ($query): ?><a class="btn" href="<?= e(admin_url('securitate')) ?>#jurnal">Resetează</a><?php endif; ?>
  </form>
  <?php if (!$rows): ?>
    <p class="empty">Nicio înregistrare pentru filtrele alese.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Data</th><th>Utilizator</th><th>Acțiune</th><th>Obiect</th><th>ID</th><th>IP</th><th>Detalii</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $meta = $r['meta'] !== null && $r['meta'] !== '' ? json_decode((string)$r['meta'], true) : null;
        $pretty = is_array($meta) ? json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string)$r['meta']; ?>
      <tr>
        <td class="nowrap"><?= e(date('d.m.Y H:i:s', strtotime($r['created_at']))) ?></td>
        <td><?php if ($r['admin_id']): ?><a href="<?= e(admin_url('securitate', ['utilizator' => (int)$r['admin_id']])) ?>#jurnal"><?= e($r['admin_name'] ?? 'cont șters #' . (int)$r['admin_id']) ?></a><?php else: ?><span class="muted">sistem</span><?php endif; ?></td>
        <td><a href="<?= e(admin_url('securitate', ['actiune' => $r['action']])) ?>#jurnal"><code><?= e($r['action']) ?></code></a></td>
        <td><?= e((string)$r['entity']) ?></td>
        <td><?= e((string)$r['entity_id']) ?></td>
        <td class="small nowrap"><?= e((string)$r['ip']) ?></td>
        <td class="small"><?php if ($pretty !== ''): ?><details><summary class="nowrap">Arată</summary><pre class="log"><?= e($pretty) ?></pre></details><?php else: ?><span class="muted">—</span><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php if ($pages > 1): ?>
<nav class="toolbar" aria-label="Pagini">
  <?php if ($page > 1): ?><a class="btn btn--sm" href="<?= e(admin_url('securitate', $qs(['pagina' => $page - 1]))) ?>#jurnal">← Mai noi</a><?php endif; ?>
  <span class="muted">Pagina <?= (int)$page ?> din <?= (int)$pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn--sm" href="<?= e(admin_url('securitate', $qs(['pagina' => $page + 1]))) ?>#jurnal">Mai vechi →</a><?php endif; ?>
</nav>
<?php endif; ?>
<p class="hint">Jurnalul păstrează cine, ce și când a modificat în administrare (fără parole sau chei secrete). Înregistrările mai vechi de un an se șterg automat.</p>
