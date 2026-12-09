<?php
/** FUMURI Club: contul unui membru. @var array $m @var array $tier @var array $history @var ?array $referrer @var int $referrals */
use Fumuri\Core\View;
use Fumuri\Services\Club;

$nf = static fn(int $n): string => number_format($n, 0, ',', '.');
?>
<?= View::partial('admin/club/_tabs', ['tab' => 'members']) ?>
<div class="grid grid--side">
  <div>
    <section class="card">
      <div class="stats">
        <div class="stat"><span class="stat__label">Puncte</span><strong class="stat__value"><?= e($nf((int)$m['points'])) ?></strong></div>
        <div class="stat"><span class="stat__label">Portofel</span><strong class="stat__value"><?= e(money_card((int)$m['wallet_cents'])) ?></strong></div>
        <div class="stat"><span class="stat__label">Nivel</span><strong class="stat__value"><?= e($tier['current']['name']) ?></strong></div>
      </div>
      <p class="muted small"><?= e($nf((int)$m['lifetime_points'])) ?> puncte câștigate din comenzi<?= $tier['next'] ? ' · mai sunt ' . e($nf((int)$tier['missing'])) . ' până la nivelul „' . e($tier['next']['name']) . '”' : '' ?></p>
    </section>
    <section class="card card--flush">
      <h2 class="card__title">Istoric</h2>
      <?php if (!$history): ?><p class="empty">Nicio mișcare în cont.</p><?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Data</th><th>Operațiune</th><th>Detalii</th><th class="num">Puncte</th><th class="num">Portofel</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td class="nowrap"><?= e(dmy($h['created_at'])) ?></td>
            <td><?= e(Club::KINDS[$h['kind']] ?? $h['kind']) ?></td>
            <td><?php if ($h['order_id']): ?><a href="<?= e(admin_url('comenzi/' . (int)$h['order_id'])) ?>"><?= e($h['order_number'] ?: 'comandă') ?></a> <?php endif; ?><span class="muted"><?= e((string)$h['note']) ?></span></td>
            <td class="num"><?= (int)$h['points'] !== 0 ? e(((int)$h['points'] > 0 ? '+' : '−') . $nf(abs((int)$h['points']))) : '' ?></td>
            <td class="num"><?= (int)$h['wallet_cents'] !== 0 ? e(((int)$h['wallet_cents'] > 0 ? '+' : '−') . money(abs((int)$h['wallet_cents']))) : '' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php endif; ?>
    </section>
  </div>
  <div>
    <section class="card">
      <h2 class="card__title">Membru</h2>
      <dl class="kv">
        <dt>Nume</dt><dd><?= e($m['name']) ?></dd>
        <dt>Email</dt><dd><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></dd>
        <dt>Telefon</dt><dd><?= $m['phone'] ? e($m['phone']) : '—' ?></dd>
        <dt>Membru din</dt><dd><?= e(dmy($m['created_at'], false)) ?></dd>
        <dt>Ultima intrare</dt><dd><?= e(dmy($m['last_login_at'])) ?></dd>
        <dt>Cod de recomandare</dt><dd><code><?= e((string)$m['referral_code']) ?></code> · <?= (int)$referrals ?> <?= $referrals === 1 ? 'persoană recomandată' : 'persoane recomandate' ?></dd>
        <dt>Recomandat de</dt><dd><?php if ($referrer): ?><a href="<?= e(admin_url('club/membru/' . (int)$referrer['id'])) ?>"><?= e($referrer['name']) ?></a><?php else: ?>—<?php endif; ?></dd>
      </dl>
      <p><a class="btn btn--sm" href="<?= e(admin_url('comenzi', ['q' => $m['email']])) ?>">Vezi comenzile</a></p>
    </section>
    <section class="card">
      <h2 class="card__title">Ajustare manuală</h2>
      <p class="hint">Pentru corecții. Scrie o valoare pozitivă ca să adaugi sau una cu minus ca să scazi. Ajustarea apare în istoricul membrului și în jurnalul de audit.</p>
      <form method="post" action="<?= e(admin_url('club/membru/' . (int)$m['id'] . '/ajustare')) ?>" data-confirm="Înregistrezi ajustarea?">
        <?= csrf_field() ?>
        <?= f_input('points', 'Puncte', '', ['attrs' => ['inputmode' => 'numeric', 'placeholder' => 'ex. 50 sau -50']]) ?>
        <?= f_input('wallet', 'Portofel', '', ['suffix' => 'lei', 'attrs' => ['inputmode' => 'decimal', 'placeholder' => 'ex. 20 sau -20']]) ?>
        <?= f_input('note', 'Motiv', '', ['required' => true, 'attrs' => ['maxlength' => 200]]) ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Înregistrează ajustarea</button></div>
      </form>
    </section>
  </div>
</div>
