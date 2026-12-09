<?php
/** FUMURI Club: carduri cadou. @var array $rows @var array $totals @var string $status @var array $old */
use Fumuri\Core\View;
use Fumuri\Services\Club;

$labels = ['active' => 'Active', 'redeemed' => 'Folosite', 'void' => 'Anulate'];
$by = array_column($totals, null, 'status');
?>
<?= View::partial('admin/club/_tabs', ['tab' => 'cards']) ?>
<div class="grid grid--side grid--side-late">
  <div>
    <nav class="tabs" aria-label="Filtre">
      <a href="<?= e(admin_url('club/carduri')) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>Toate</a>
      <?php foreach ($labels as $k => $l): ?><a href="<?= e(admin_url('club/carduri', ['stare' => $k])) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?> <span class="muted small">(<?= (int)($by[$k]['n'] ?? 0) ?> · <?= e(money((int)($by[$k]['amount'] ?? 0))) ?>)</span></a><?php endforeach; ?>
    </nav>
    <section class="card card--flush">
      <?php if (!$rows): ?><p class="empty">Niciun card cadou.</p><?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Cod</th><th class="num">Valoare</th><th>Stare</th><th>Notă</th><th>Expiră</th><th>Emis</th><th><span class="sr-only">Acțiuni</span></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $g): $exp = $g['status'] === 'active' && $g['expires_at'] && $g['expires_at'] < date('Y-m-d'); ?>
          <tr>
            <td><code><?= e(Club::formatGiftCode($g['code'])) ?></code></td>
            <td class="num"><?= e(money((int)$g['amount_cents'])) ?></td>
            <td><?php if ($g['status'] === 'active'): ?><span class="badge <?= $exp ? 'badge--review' : 'badge--on' ?>"><?= $exp ? 'Expirat' : 'Activ' ?></span>
              <?php elseif ($g['status'] === 'redeemed'): ?><span class="badge">Folosit</span><span class="sub"><?= e(dmy($g['redeemed_at'])) ?><?php if ($g['redeemed_by']): ?> · <a href="<?= e(admin_url('club/membru/' . (int)$g['redeemed_by'])) ?>"><?= e((string)$g['member_name']) ?></a><?php endif; ?></span>
              <?php else: ?><span class="badge badge--off">Anulat</span><?php endif; ?></td>
            <td><?= e((string)$g['note']) ?><?php if ($g['buyer_email']): ?><span class="sub"><span class="badge">online</span> <?= e($g['buyer_email']) ?><?= $g['online_status'] === 'refunded' ? ' · rambursat' : '' ?></span><?php endif; ?></td>
            <td class="nowrap"><?= $g['expires_at'] ? e(date('d.m.Y', strtotime($g['expires_at']))) : '—' ?></td>
            <td class="nowrap"><?= e(dmy($g['created_at'], false)) ?><span class="sub"><?= e((string)$g['admin_name']) ?></span></td>
            <td class="actions"><?php if ($g['status'] === 'active'): ?><?= post_button(admin_url('club/carduri/' . (int)$g['id'] . '/anuleaza'), 'Anulează', ['confirm' => 'Anulezi cardul? Nu va mai putea fi folosit.', 'class' => 'btn btn--sm btn--danger']) ?><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </section>
    <p><a class="btn btn--sm" href="<?= e(admin_url('club/carduri/export')) ?>">Exportă toate cardurile (CSV)</a></p>
  </div>
  <div>
    <section class="card" id="online">
      <h2 class="card__title">Vânzare online <?= yesno($online['live'], 'Activă', 'Inactivă') ?></h2>
      <p class="hint">Clienții cumpără cardul din pagina <code>/card-cadou</code>, plătesc cu cardul, iar codul se emite singur după confirmarea plății și ajunge pe email. Vândute până acum: <?= (int)$online['sold']['n'] ?> (<?= e(money((int)$online['sold']['amount'])) ?>).</p>
      <?php if (!$online['clubOn']): ?><p class="alert alert--warning">FUMURI Club este oprit. Cardurile se folosesc prin portofelul clubului, deci vânzarea online pornește doar cu clubul activ.</p><?php endif; ?>
      <?php if (!$online['stripeOn']): ?><p class="alert alert--warning">Plata cu cardul (Stripe) nu este configurată. O configurezi în <a href="<?= e(admin_url('plati')) ?>">Plăți</a>.</p><?php endif; ?>
      <form method="post" action="<?= e(admin_url('club/carduri/online')) ?>">
        <?= csrf_field() ?>
        <?= f_check('online', 'Vinde carduri cadou pe site', $old['online'] ?? $online['enabled']) ?>
        <?= f_input('amounts', 'Valorile oferite', $old['amounts'] ?? $online['amounts'], ['suffix' => 'lei', 'hint' => 'Separate prin punct și virgulă, de exemplu: 100; 200; 300. Tu stabilești valorile.', 'attrs' => ['maxlength' => 300]]) ?>
        <?= f_input('months', 'Valabilitate', $old['months'] ?? $online['months'], ['suffix' => 'luni', 'hint' => '0 = fără termen. Se aplică de la data cumpărării.', 'attrs' => ['inputmode' => 'numeric']]) ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează vânzarea online</button></div>
      </form>
    </section>
    <section class="card">
      <h2 class="card__title">Emite carduri cadou</h2>
      <p class="hint">Fiecare card are un cod unic. Membrul îl introduce în contul lui FUMURI Club, iar valoarea intră în portofel și poate fi folosită la plata comenzilor. Încasarea cardului (la restaurant) o evidențiezi separat, în casa de marcat.</p>
      <form method="post" action="<?= e(admin_url('club/carduri')) ?>" data-confirm="Emiți cardurile?">
        <?= csrf_field() ?>
        <?= f_input('count', 'Număr de carduri', $old['count'] ?? 1, ['required' => true, 'attrs' => ['inputmode' => 'numeric']]) ?>
        <?= f_input('amount', 'Valoarea unui card', $old['amount'] ?? '', ['suffix' => 'lei', 'required' => true, 'attrs' => ['inputmode' => 'decimal']]) ?>
        <?= f_input('expires_at', 'Expiră la', $old['expires_at'] ?? '', ['type' => 'date', 'hint' => 'Opțional.']) ?>
        <?= f_input('note', 'Notă internă', $old['note'] ?? '', ['hint' => 'De exemplu: pentru cine sau cu ce ocazie.', 'attrs' => ['maxlength' => 255]]) ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Emite cardurile</button></div>
      </form>
    </section>
  </div>
</div>
