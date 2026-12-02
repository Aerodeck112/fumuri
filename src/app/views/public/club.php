<?php
/**
 * FUMURI Club: prezentare, inscriere si intrare. Toate valorile (puncte, niveluri, recompense) vin din setari.
 * @var ?array $member @var array $tiers @var array $rewards @var float $pointsPerLeu @var int $welcome
 * @var int $referrer @var int $referred @var string $ref @var array $old
 */
$rate = rtrim(rtrim(number_format($pointsPerLeu, 2, ',', ''), '0'), ',');
$anyCashback = (bool)array_filter($tiers, static fn($t) => $t['cashback'] > 0);
$pct = static fn(float $v): string => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
?>
<header class="page-head">
  <div class="wrap">
    <h1 class="h-display h-display--xl">FUMURI Club</h1>
    <p class="page-head__lead"><?= e(t('club.lead')) ?></p>
    <?php if ($member): ?>
    <p class="hero__actions"><a class="btn btn--primary btn--lg" href="<?= e(url('/club/cont')) ?>"><?= e(t('club.to_account')) ?></a></p>
    <?php else: ?>
    <p class="hero__actions"><a class="btn btn--primary btn--lg" href="#inscriere"><?= e(t('club.join_btn')) ?></a> <a class="btn btn--ghost btn--lg" href="#intra"><?= e(t('club.login_title')) ?></a></p>
    <?php endif; ?>
  </div>
</header>

<section class="band band--intro">
  <div class="wrap">
    <h2 class="h-display"><?= e(t('club.how_title')) ?></h2>
    <ol class="steps">
      <li><h3><?= e(t('club.step1_t')) ?></h3><p><?= e(t('club.step1_p')) ?><?= $welcome > 0 ? ' ' . e(t('club.welcome_note', ['n' => $welcome])) : '' ?></p></li>
      <li><h3><?= e(t('club.step2_t')) ?></h3><p><?= e(t('club.step2_p', ['n' => $rate])) ?></p></li>
      <li><h3><?= e(t('club.step3_t')) ?></h3><p><?= e(t($anyCashback ? 'club.step3_p_cashback' : 'club.step3_p')) ?></p></li>
    </ol>
  </div>
</section>

<?php if (count($tiers) > 1): ?>
<section class="band">
  <div class="wrap">
    <h2 class="h-display"><?= e(t('club.tiers_title')) ?></h2>
    <ul class="club-tiers">
      <?php foreach ($tiers as $i => $tr): ?>
      <li>
        <h3><?= e($tr['label']) ?></h3>
        <p class="club-tiers__min"><?= e($i === 0 ? t('club.tier_start') : t('club.tier_from', ['n' => number_format($tr['min'], 0, ',', '.')])) ?></p>
        <?php if ($tr['cashback'] > 0): ?><p><?= e(t('club.tier_cashback', ['pct' => $pct($tr['cashback'])])) ?></p><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <p class="club-note"><?= e(t('club.tiers_note')) ?></p>
  </div>
</section>
<?php endif; ?>

<?php if ($rewards): ?>
<section class="band band--intro">
  <div class="wrap">
    <h2 class="h-display"><?= e(t('club.rewards_title')) ?></h2>
    <ul class="club-rewards">
      <?php foreach ($rewards as $rw): ?>
      <li>
        <p class="club-rewards__cost"><?= e(t('club.reward_cost', ['n' => number_format((int)$rw['points_cost'], 0, ',', '.')])) ?></p>
        <h3><?= e($rw['name']) ?></h3>
        <p><?= e(t('club.reward_value', ['amount' => money((int)$rw['value_cents'])])) ?><?= (int)$rw['min_order_cents'] > 0 ? ', ' . e(t('club.reward_min', ['amount' => money((int)$rw['min_order_cents'])])) : '' ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php if ($referrer > 0 || $referred > 0): ?>
<section class="band">
  <div class="wrap prose">
    <h2><?= e(t('club.ref_title')) ?></h2>
    <p><?= e(t('club.ref_p')) ?>
      <?= $referrer > 0 ? e(t('club.ref_referrer', ['n' => $referrer])) : '' ?>
      <?= $referred > 0 ? e(t('club.ref_referred', ['n' => $referred])) : '' ?></p>
  </div>
</section>
<?php endif; ?>

<?php if (\Fumuri\Services\GiftCards::enabled()): ?>
<section class="band band--call">
  <div class="wrap">
    <h2 class="h-display"><?= e(t('gift.title')) ?></h2>
    <p class="band__lead" style="margin-inline:auto"><?= e(t('gift.how_3')) ?></p>
    <p class="hero__actions" style="justify-content:center"><a class="btn btn--primary btn--lg" href="<?= e(url('/card-cadou')) ?>"><?= e(t('gift.form_title')) ?></a></p>
  </div>
</section>
<?php endif; ?>

<?php if (!$member): ?>
<div class="wrap club-forms">
  <section class="club-form" id="inscriere" aria-labelledby="h-join">
    <h2 id="h-join"><?= e(t('club.join_title')) ?></h2>
    <form method="post" action="<?= e(url('/club/inscriere')) ?>">
      <div class="field"><label for="c-name"><?= e(t('checkout.name')) ?></label><input id="c-name" name="name" type="text" required autocomplete="name" maxlength="150" value="<?= e($old['name'] ?? '') ?>"></div>
      <div class="field"><label for="c-email"><?= e(t('checkout.email')) ?></label><input id="c-email" name="email" type="email" required autocomplete="email" maxlength="190" value="<?= e($old['email'] ?? '') ?>"></div>
      <div class="field"><label for="c-ref"><?= e(t('club.ref_code')) ?> <span class="optional"><?= e(t('form.optional')) ?></span></label><input id="c-ref" name="ref" type="text" maxlength="20" autocomplete="off" value="<?= e($old['ref'] ?? $ref) ?>"></div>
      <div class="field hp" aria-hidden="true"><label for="c-web">Website</label><input id="c-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <label class="check">
        <input type="checkbox" name="terms" value="1" required>
        <span><?= e(t('club.terms_a')) ?> <a href="<?= e(url('/regulament-fumuri-club')) ?>" target="_blank" rel="noopener"><?= e(t('club.rules_link')) ?></a> <?= e(t('checkout.terms_b')) ?> <a href="<?= e(url('/politica-de-confidentialitate')) ?>" target="_blank" rel="noopener"><?= e(t('checkout.privacy_link')) ?></a>.</span>
      </label>
      <button class="btn btn--primary btn--block btn--lg" type="submit"><?= e(t('club.join_btn')) ?></button>
      <p class="field-hint"><?= e(t('club.join_hint')) ?></p>
    </form>
  </section>
  <section class="club-form" id="intra" aria-labelledby="h-login">
    <h2 id="h-login"><?= e(t('club.login_title')) ?></h2>
    <p><?= e(t('club.login_p')) ?></p>
    <form method="post" action="<?= e(url('/club/intra')) ?>">
      <div class="field"><label for="l-email"><?= e(t('checkout.email')) ?></label><input id="l-email" name="email" type="email" required autocomplete="email" maxlength="190"></div>
      <div class="field hp" aria-hidden="true"><label for="l-web">Website</label><input id="l-web" name="website" type="text" tabindex="-1" autocomplete="off"></div>
      <button class="btn btn--ghost btn--block btn--lg" type="submit"><?= e(t('club.login_btn')) ?></button>
    </form>
  </section>
</div>
<?php endif; ?>
