<?php
/** Lista clientilor. */
$qs = static fn(array $extra = []) => array_merge($query, $extra);
?>
<form class="filters" method="get" action="<?= e(admin_url('clienti')) ?>">
  <div class="field"><label for="q">Caută</label><input type="search" id="q" name="q" value="<?= e($f['q']) ?>" placeholder="Nume, email sau telefon" maxlength="100"></div>
  <div class="field"><label for="marketing">Acord de marketing</label>
    <select id="marketing" name="marketing">
      <option value="">Toți clienții</option>
      <option value="1"<?= $f['marketing'] === '1' ? ' selected' : '' ?>>Doar cei cu acord</option>
    </select></div>
  <div class="field"><label for="segment">Segment</label>
    <select id="segment" name="segment">
      <option value="">Toate</option>
      <?php foreach (\Fumuri\Controllers\Admin\CustomersController::SEGMENTS as $k => $l): ?><option value="<?= e($k) ?>"<?= ($f['segment'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <button class="btn btn--dark" type="submit">Caută</button>
  <?php if ($query): ?><a class="btn" href="<?= e(admin_url('clienti')) ?>">Resetează</a><?php endif; ?>
</form>

<div class="toolbar">
  <p><strong><?= (int)$total ?></strong> <?= $total === 1 ? 'client' : 'clienți' ?><?= $query ? ' pentru filtrele alese' : '' ?> <span class="muted small">· <?= (int)$optIn ?> din <?= (int)$all ?> au acceptat comunicări comerciale</span></p>
  <span class="spacer"></span>
  <a class="btn btn--sm" href="<?= e(admin_url('clienti/export', $query)) ?>">Exportă CSV</a>
</div>

<section class="card card--flush">
  <?php if (!$rows): ?>
    <p class="empty"><?= $query ? 'Niciun client pentru filtrele alese.' : 'Încă nu există clienți. Apar aici automat, la prima comandă.' ?></p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Nume</th><th>Email</th><th>Telefon</th><th class="num">Comenzi</th><th class="num">Total cheltuit</th><th>Ultima comandă</th><th>Marketing</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $c): ?>
      <tr>
        <td><a href="<?= e(admin_url('clienti/' . (int)$c['id'])) ?>"><strong><?= e($c['name']) ?></strong></a><span class="sub">client din <?= e(dmy($c['created_at'], false)) ?></span></td>
        <td><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></td>
        <td class="nowrap"><?php if ($c['phone']): ?><a href="<?= e(tel_href($c['phone'])) ?>"><?= e($c['phone']) ?></a><?php else: ?>—<?php endif; ?></td>
        <td class="num"><a href="<?= e(admin_url('comenzi', ['q' => $c['email']])) ?>"><?= (int)$c['orders_count'] ?></a></td>
        <td class="num"><?= e(money((int)$c['total_spent_cents'])) ?></td>
        <td class="nowrap"><?= e(dmy($c['last_order_at'])) ?></td>
        <td><?= yesno($c['marketing_opt_in'], 'Acord', 'Fără acord') ?><?php if ($c['marketing_opt_in_at']): ?><span class="sub">din <?= e(dmy($c['marketing_opt_in_at'], false)) ?></span><?php endif; ?></td>
        <td class="actions">
          <a class="btn btn--sm" href="<?= e(admin_url('clienti/' . (int)$c['id'])) ?>">Fișa clientului</a>
          <?= post_button(admin_url('clienti/' . (int)$c['id'] . '/sterge'), 'Șterge datele', [
              'confirm' => 'Ștergi datele personale ale clientului ' . $c['name'] . '? Numele, emailul, telefonul și adresele de livrare sunt șterse definitiv. Comenzile lui rămân în evidență (pentru contabilitate), dar anonimizate. Operațiunea nu poate fi anulată.',
              'class' => 'btn btn--sm btn--danger',
          ]) ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php if ($pages > 1): ?>
<nav class="toolbar" aria-label="Pagini">
  <?php if ($page > 1): ?><a class="btn btn--sm" href="<?= e(admin_url('clienti', $qs(['pagina' => $page - 1]))) ?>">← Pagina anterioară</a><?php endif; ?>
  <span class="muted">Pagina <?= (int)$page ?> din <?= (int)$pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn--sm" href="<?= e(admin_url('clienti', $qs(['pagina' => $page + 1]))) ?>">Pagina următoare →</a><?php endif; ?>
</nav>
<?php endif; ?>

<p class="hint">„Șterge datele” se folosește la cererea clientului (dreptul la ștergere, GDPR): datele lui personale sunt eliminate din evidența clienților, din comenzi și din jurnalul de emailuri, iar comenzile rămân anonimizate pentru evidența contabilă. Exportul conține date personale – păstrează fișierul în siguranță.</p>
