<?php
/** FUMURI Club: lista membrilor. @var array $rows @var array $stats */
use Fumuri\Core\View;

$nf = static fn(int $n): string => number_format($n, 0, ',', '.');
?>
<?= View::partial('admin/club/_tabs', ['tab' => 'members']) ?>
<?php if (!$enabled): ?>
<p class="alert alert--warning">Clubul este <strong>dezactivat</strong>: pagina publică nu este vizibilă și nu se acordă puncte. Îl activezi din <a href="<?= e(admin_url('club/setari')) ?>">Setări și recompense</a>, după ce stabilești regulile.</p>
<?php endif; ?>
<div class="stats">
  <div class="stat"><span class="stat__label">Membri</span><strong class="stat__value"><?= e($nf($stats['members'])) ?></strong></div>
  <div class="stat"><span class="stat__label">Puncte în conturi</span><strong class="stat__value"><?= e($nf($stats['points'])) ?></strong></div>
  <div class="stat"><span class="stat__label">Sold total în portofele</span><strong class="stat__value"><?= e(money_card($stats['wallet'])) ?></strong></div>
  <div class="stat"><span class="stat__label">Carduri cadou nefolosite</span><strong class="stat__value"><?= e(money_card($stats['cards'])) ?></strong></div>
</div>

<form class="filters" method="get" action="<?= e(admin_url('club')) ?>">
  <div class="field"><label for="q">Caută</label><input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Nume, email, telefon sau cod de recomandare" maxlength="100"></div>
  <button class="btn btn--dark" type="submit">Caută</button>
  <?php if ($q !== ''): ?><a class="btn" href="<?= e(admin_url('club')) ?>">Resetează</a><?php endif; ?>
  <span class="spacer"></span>
  <a class="btn btn--sm" href="<?= e(admin_url('club/export', $q !== '' ? ['q' => $q] : [])) ?>">Exportă CSV</a>
</form>

<section class="card card--flush">
  <?php if (!$rows): ?>
    <p class="empty"><?= $q !== '' ? 'Niciun membru pentru căutarea făcută.' : 'Încă nu există membri. Apar aici după înscrierea din pagina clubului sau de la finalizarea comenzii.' ?></p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Membru</th><th>Email</th><th>Nivel</th><th class="num">Puncte</th><th class="num">Portofel</th><th class="num">Comenzi</th><th>Ultima intrare</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><a href="<?= e(admin_url('club/membru/' . (int)$r['id'])) ?>"><strong><?= e($r['name']) ?></strong></a><span class="sub">membru din <?= e(dmy($r['created_at'], false)) ?></span></td>
        <td><?= e($r['email']) ?></td>
        <td><span class="badge"><?= e($r['tier']) ?></span></td>
        <td class="num"><?= e($nf((int)$r['points'])) ?></td>
        <td class="num"><?= e(money((int)$r['wallet_cents'])) ?></td>
        <td class="num"><?= (int)$r['orders_count'] ?></td>
        <td class="nowrap"><?= e(dmy($r['last_login_at'])) ?></td>
        <td class="actions"><a class="btn btn--sm" href="<?= e(admin_url('club/membru/' . (int)$r['id'])) ?>">Deschide</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php if ($pages > 1): ?>
<nav class="toolbar" aria-label="Pagini">
  <?php if ($page > 1): ?><a class="btn btn--sm" href="<?= e(admin_url('club', array_filter(['q' => $q, 'p' => $page - 1]))) ?>">← Înapoi</a><?php endif; ?>
  <span class="muted small">Pagina <?= (int)$page ?> din <?= (int)$pages ?> · <?= (int)$total ?> membri</span>
  <?php if ($page < $pages): ?><a class="btn btn--sm" href="<?= e(admin_url('club', array_filter(['q' => $q, 'p' => $page + 1]))) ?>">Înainte →</a><?php endif; ?>
</nav>
<?php endif; ?>
