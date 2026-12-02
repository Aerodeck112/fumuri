<?php
/**
 * Contul membrului FUMURI Club.
 * @var array $m @var array $tier @var array $rewards @var array $coupons @var array $history @var int $referrer @var int $referred
 */
use Fumuri\Services\Club;

$first = explode(' ', trim((string)$m['name']))[0] ?: (string)$m['name'];
$nf = static fn(int $n): string => number_format($n, 0, ',', '.');
$link = abs_url('/club', ['r' => $m['referral_code']]);
$today = now();
?>
<div class="wrap order-page club-account">
  <header class="order-head">
    <p class="order-head__num">FUMURI Club · <?= e($tier['current']['label']) ?></p>
    <h1 class="h-display"><?= e(t('club.hello', ['name' => $first])) ?></h1>
    <dl class="club-stats">
      <div><dt><?= e(t('club.points')) ?></dt><dd><?= e($nf((int)$m['points'])) ?></dd></div>
      <div><dt><?= e(t('club.wallet')) ?></dt><dd><?= e(money((int)$m['wallet_cents'])) ?></dd></div>
      <div><dt><?= e(t('club.tier')) ?></dt><dd><?= e($tier['current']['label']) ?></dd></div>
    </dl>
    <?php if ($tier['next']): ?>
    <div class="club-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)$tier['progress'] ?>" aria-label="<?= e(t('club.tier')) ?>"><span style="width:<?= (int)$tier['progress'] ?>%"></span></div>
    <p><?= e(t('club.next_tier', ['n' => $nf((int)$tier['missing']), 'tier' => $tier['next']['label']])) ?></p>
    <?php elseif (count(Club::tiers()) > 1): ?>
    <p><?= e(t('club.top_tier')) ?></p>
    <?php endif; ?>
    <p class="hero__actions"><a class="btn btn--primary" href="<?= e(url('/meniu')) ?>"><?= e(t('home.cta_menu')) ?></a></p>
  </header>

  <div class="order-grid">
    <section class="order-card" id="recompense">
      <h2><?= e(t('club.rewards_title')) ?></h2>
      <?php if (!$rewards): ?><p><?= e(t('club.no_rewards')) ?></p><?php endif; ?>
      <ul class="club-list">
        <?php foreach ($rewards as $rw): $missing = (int)$rw['points_cost'] - (int)$m['points']; ?>
        <li>
          <div><strong><?= e($rw['name']) ?></strong>
            <small><?= e(t('club.reward_cost', ['n' => $nf((int)$rw['points_cost'])])) ?> · <?= e(t('club.reward_value', ['amount' => money((int)$rw['value_cents'])])) ?><?= (int)$rw['min_order_cents'] > 0 ? ', ' . e(t('club.reward_min', ['amount' => money((int)$rw['min_order_cents'])])) : '' ?></small></div>
          <?php if ($missing <= 0): ?>
          <form method="post" action="<?= e(url('/club/cont/recompensa')) ?>" data-confirm="<?= e(t('club.redeem_confirm', ['n' => $nf((int)$rw['points_cost'])])) ?>">
            <?= csrf_field() ?><input type="hidden" name="reward_id" value="<?= (int)$rw['id'] ?>">
            <button class="btn btn--primary btn--sm" type="submit"><?= e(t('club.redeem_btn')) ?></button>
          </form>
          <?php else: ?><span class="club-list__need"><?= e(t('club.not_enough', ['n' => $nf($missing)])) ?></span><?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>

      <?php if ($coupons): ?>
      <h2><?= e(t('club.coupons_title')) ?></h2>
      <ul class="club-list">
        <?php foreach ($coupons as $c):
            $used = $c['usage_limit'] !== null && (int)$c['used_count'] >= (int)$c['usage_limit'];
            $expired = !$used && ((!(int)$c['is_active']) || ($c['ends_at'] && $c['ends_at'] < $today)); ?>
        <li<?= $used || $expired ? ' class="is-off"' : '' ?>>
          <div><strong class="club-code"><?= e($c['code']) ?></strong>
            <small><?= e(money((int)$c['value'])) ?><?= (int)$c['min_order_cents'] > 0 ? ', ' . e(t('club.reward_min', ['amount' => money((int)$c['min_order_cents'])])) : '' ?></small></div>
          <span class="club-list__need"><?= e($used ? t('club.coupon_used') : ($expired ? t('club.coupon_expired') : ($c['ends_at'] ? t('club.coupon_valid', ['date' => date('d.m.Y', strtotime($c['ends_at']))]) : ''))) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
      <p class="field-hint"><?= e(t('club.coupon_use')) ?></p>
      <?php endif; ?>
    </section>

    <section class="order-card">
      <h2 id="card-cadou"><?= e(t('club.gift_title')) ?></h2>
      <p><?= e(t('club.gift_p')) ?></p>
      <form method="post" action="<?= e(url('/club/cont/card-cadou')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="g-code"><?= e(t('club.gift_code')) ?></label><input id="g-code" name="code" type="text" required maxlength="40" autocomplete="off" autocapitalize="characters" placeholder="FMR-XXXX-XXXX-XXXX"></div>
        <button class="btn btn--ghost btn--block" type="submit"><?= e(t('club.gift_btn')) ?></button>
      </form>
      <p class="field-hint"><?= e(t('club.wallet_hint')) ?></p>

      <h2><?= e(t('club.your_link')) ?></h2>
      <p class="club-code club-code--link"><?= e($link) ?></p>
      <p class="field-hint"><?= e(t('club.ref_code')) ?>: <strong><?= e($m['referral_code']) ?></strong>.
        <?= $referrer > 0 ? e(t('club.ref_referrer', ['n' => $referrer])) : '' ?> <?= $referred > 0 ? e(t('club.ref_referred', ['n' => $referred])) : '' ?></p>
    </section>
  </div>

  <section class="order-card club-history">
    <h2><?= e(t('club.history_title')) ?></h2>
    <?php if (!$history): ?><p><?= e(t('club.no_history')) ?></p><?php else: ?>
    <div class="club-table"><table>
      <thead><tr><th><?= e(t('club.h.date')) ?></th><th><?= e(t('club.h.what')) ?></th><th class="num"><?= e(t('club.points')) ?></th><th class="num"><?= e(t('club.wallet')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($history as $h): ?>
        <tr>
          <td><?= e(date('d.m.Y', strtotime($h['created_at']))) ?></td>
          <td><?= e(t('club.kind.' . $h['kind'])) ?><?= $h['order_number'] ? ' · ' . e($h['order_number']) : ($h['kind'] === 'redeem' && $h['note'] ? ' · ' . e($h['note']) : '') ?></td>
          <td class="num"><?= (int)$h['points'] !== 0 ? e(((int)$h['points'] > 0 ? '+' : '−') . $nf(abs((int)$h['points']))) : '' ?></td>
          <td class="num"><?= (int)$h['wallet_cents'] !== 0 ? e(((int)$h['wallet_cents'] > 0 ? '+' : '−') . money(abs((int)$h['wallet_cents']))) : '' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <form method="post" action="<?= e(url('/club/iesire')) ?>" class="club-logout"><?= csrf_field() ?>
    <span><?= e($m['email']) ?></span> <button class="textlink" type="submit"><?= e(t('club.logout')) ?></button>
  </form>
</div>
