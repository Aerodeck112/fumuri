<?php
/**
 * Rapoarte de vanzari.
 * @var array $r @var array $query @var array $s @var array $delta @var array $daily @var array $series
 * @var array $products @var array $categories @var array $breakdowns @var array $discounts @var array $customers @var ?array $club
 */
use Fumuri\Services\Reports;

$qs = static fn(array $extra = []) => array_merge($query, $extra);
$nf = static fn(int|float $n): string => number_format((float)$n, 0, ',', '.');
$qty = static fn(mixed $n): string => rtrim(rtrim(number_format((float)$n, 2, ',', '.'), '0'), ',');
$trend = static function (?float $d): string {
    if ($d === null) {
        return '<span class="stat__trend muted">fără termen de comparație</span>';
    }
    $sign = $d > 0 ? '+' : ($d < 0 ? '−' : '');
    $word = $d > 0 ? 'peste' : ($d < 0 ? 'sub' : 'la fel ca');
    return '<span class="stat__trend">' . $sign . e(str_replace('.', ',', (string)abs($d))) . '% <span class="muted">' . $word . ' perioada anterioară</span></span>';
};

// --- geometria graficului (coloane subtiri, linii de reper discrete)
$pts = $series['points'];
$maxRev = max(1, ...array_map(static fn($p) => $p['revenue'], $pts ?: [['revenue' => 1]]));
$ticks = Reports::ticks($maxRev);
$top = max(1, end($ticks));
$W = 960; $H = 260; $padL = 56; $padR = 12; $padT = 14; $padB = 30;
$plotW = $W - $padL - $padR; $plotH = $H - $padT - $padB;
$n = max(1, count($pts));
$band = $plotW / $n;
$bar = max(2, min(24, $band - 2));
$labelEvery = max(1, (int)ceil($n / 12));
$peak = 0;
foreach ($pts as $i => $p) {
    if ($p['revenue'] > $pts[$peak]['revenue']) {
        $peak = $i;
    }
}
$maxProduct = max(1, ...array_map(static fn($p) => (int)$p['revenue'], $products ?: [['revenue' => 1]]));
?>
<form class="filters" method="get" action="<?= e(admin_url('rapoarte')) ?>">
  <div class="field"><label for="perioada">Perioada</label>
    <select id="perioada" name="perioada">
      <?php foreach (Reports::PRESETS as $k => $l): ?><option value="<?= e((string)$k) ?>"<?= $r['preset'] === (string)$k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select></div>
  <div class="field"><label for="de_la">De la</label><input type="date" id="de_la" name="de_la" value="<?= e($r['from']) ?>"></div>
  <div class="field"><label for="pana_la">Până la</label><input type="date" id="pana_la" name="pana_la" value="<?= e($r['to']) ?>"></div>
  <div class="field"><label for="dupa">Zilele se numără după</label>
    <select id="dupa" name="dupa">
      <option value="comanda"<?= $r['basis'] === 'comanda' ? ' selected' : '' ?>>data comenzii</option>
      <option value="ridicare"<?= $r['basis'] === 'ridicare' ? ' selected' : '' ?>>data ridicării</option>
    </select></div>
  <button class="btn btn--dark" type="submit">Afișează</button>
  <span class="spacer"></span>
  <a class="btn btn--sm" href="<?= e(admin_url('rapoarte/export', $qs(['tip' => 'zile']))) ?>">Exportă zilele (CSV)</a>
  <a class="btn btn--sm" href="<?= e(admin_url('rapoarte/export', $qs(['tip' => 'produse']))) ?>">Exportă produsele (CSV)</a>
</form>
<p class="muted small" style="margin:-4px 0 14px"><?= e($r['label']) ?> · <?= (int)$r['days'] ?> <?= $r['days'] === 1 ? 'zi' : 'zile' ?> · după <?= $r['basis'] === 'ridicare' ? 'data ridicării' : 'data comenzii' ?>. Se numără comenzile noi, confirmate, în pregătire, gata și finalizate. Pentru intervalul „De la – Până la” alege perioada „Interval ales”.</p>

<div class="stats">
  <div class="stat"><span class="stat__label">Vânzări</span><strong class="stat__value"><?= e(money_card($s['revenue'])) ?></strong><?= $trend($delta['revenue']) ?></div>
  <div class="stat"><span class="stat__label">Comenzi</span><strong class="stat__value"><?= e($nf($s['orders'])) ?></strong><?= $trend($delta['orders']) ?></div>
  <div class="stat"><span class="stat__label">Valoarea medie a comenzii</span><strong class="stat__value"><?= e(money_card($s['average'])) ?></strong><?= $trend($delta['average']) ?></div>
  <div class="stat"><span class="stat__label">Clienți</span><strong class="stat__value"><?= e($nf($s['customers'])) ?></strong><?= $trend($delta['customers']) ?></div>
</div>
<div class="stats stats--minor">
  <div class="stat"><span class="stat__label">Încasat</span><strong class="stat__value"><?= e(money_card($s['paid'])) ?></strong></div>
  <div class="stat"><span class="stat__label">De încasat la predare</span><strong class="stat__value"><?= e(money_card($s['to_collect'])) ?></strong></div>
  <div class="stat"><span class="stat__label">Reduceri acordate</span><strong class="stat__value"><?= e(money_card($s['discounts'])) ?></strong></div>
  <div class="stat"><span class="stat__label">Porții / produse vândute</span><strong class="stat__value"><?= e($qty($s['units'])) ?></strong></div>
  <div class="stat"><span class="stat__label">Anulate / expirate</span><strong class="stat__value"><?= (int)$s['cancelled'] ?> / <?= (int)$s['expired'] ?></strong></div>
</div>

<section class="card">
  <h2 class="card__title">Vânzări pe <?= e($series['unit']) ?> <span class="muted small">lei, cu TVA</span></h2>
  <?php if ($s['orders'] === 0): ?>
    <p class="empty">Nicio comandă în acest interval.</p>
  <?php else: ?>
  <div class="chart" data-chart>
    <svg viewBox="0 0 <?= $W ?> <?= $H ?>" role="group" aria-label="Vânzări pe <?= e($series['unit']) ?>, <?= e($r['label']) ?>. Maximul: <?= e(money($pts[$peak]['revenue'])) ?>, <?= e($pts[$peak]['title']) ?>. Valorile sunt și în tabelul de mai jos." preserveAspectRatio="xMidYMid meet">
      <?php foreach ($ticks as $t): $y = $padT + $plotH - ($t / $top) * $plotH; ?>
      <line class="chart__grid" x1="<?= $padL ?>" x2="<?= $W - $padR ?>" y1="<?= round($y, 1) ?>" y2="<?= round($y, 1) ?>"/>
      <text class="chart__tick" aria-hidden="true" x="<?= $padL - 8 ?>" y="<?= round($y + 4, 1) ?>" text-anchor="end"><?= e($t >= 1000000 ? str_replace('.', ',', (string)round($t / 100000, 1)) . 'K' : $nf($t / 100)) ?></text>
      <?php endforeach; ?>
      <?php foreach ($pts as $i => $p):
          $x = $padL + $i * $band + ($band - $bar) / 2;
          $h = $p['revenue'] > 0 ? max(2, ($p['revenue'] / $top) * $plotH) : 0;
          $y = $padT + $plotH - $h;
          $rad = min(4, $bar / 2, $h); ?>
      <g class="chart__bar" tabindex="0" role="img" aria-label="<?= e($p['title']) ?>: <?= e(money($p['revenue'])) ?>, <?= (int)$p['orders'] ?> comenzi" data-title="<?= e($p['title']) ?>" data-value="<?= e(money($p['revenue'])) ?>" data-extra="<?= (int)$p['orders'] ?> <?= $p['orders'] === 1 ? 'comandă' : 'comenzi' ?>">
        <rect class="chart__hit" x="<?= round($padL + $i * $band, 2) ?>" y="<?= $padT ?>" width="<?= round($band, 2) ?>" height="<?= $plotH ?>"/>
        <?php if ($h > 0): ?><path class="chart__col" d="M<?= round($x, 2) ?>,<?= round($padT + $plotH, 2) ?> V<?= round($y + $rad, 2) ?> Q<?= round($x, 2) ?>,<?= round($y, 2) ?> <?= round($x + $rad, 2) ?>,<?= round($y, 2) ?> H<?= round($x + $bar - $rad, 2) ?> Q<?= round($x + $bar, 2) ?>,<?= round($y, 2) ?> <?= round($x + $bar, 2) ?>,<?= round($y + $rad, 2) ?> V<?= round($padT + $plotH, 2) ?> Z"/><?php endif; ?>
      </g>
      <?php if ($i % $labelEvery === 0): ?><text class="chart__tick" x="<?= round($padL + $i * $band + $band / 2, 1) ?>" y="<?= $H - 10 ?>" text-anchor="middle"><?= e($p['label']) ?></text><?php endif; ?>
      <?php endforeach; ?>
      <line class="chart__axis" x1="<?= $padL ?>" x2="<?= $W - $padR ?>" y1="<?= $padT + $plotH ?>" y2="<?= $padT + $plotH ?>"/>
      <?php if ($pts[$peak]['revenue'] > 0): $px = $padL + $peak * $band + $band / 2; $py = $padT + $plotH - ($pts[$peak]['revenue'] / $top) * $plotH - 6; ?>
      <text class="chart__label" x="<?= round(min($W - $padR - 40, max($padL + 40, $px)), 1) ?>" y="<?= round(max(11, $py), 1) ?>" text-anchor="middle"><?= e(money($pts[$peak]['revenue'])) ?></text>
      <?php endif; ?>
    </svg>
    <div class="chart__tip" data-chart-tip hidden></div>
  </div>
  <details class="box" style="margin-top:12px"><summary>Tabel: vânzările pe zile</summary>
    <div class="table-wrap"><table>
      <thead><tr><th>Data</th><th class="num">Comenzi</th><th class="num">Vânzări</th></tr></thead>
      <tbody>
      <?php foreach ($daily as $d): if ($d['orders'] === 0 && count($daily) > 62) { continue; } ?>
        <tr><td><?= e(date('d.m.Y', strtotime($d['day']))) ?></td><td class="num"><?= (int)$d['orders'] ?></td><td class="num"><?= e(money($d['revenue'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </details>
  <?php endif; ?>
</section>

<div class="grid grid--2">
  <section class="card card--flush">
    <h2 class="card__title">Cele mai vândute produse</h2>
    <?php if (!$products): ?><p class="empty">Niciun produs vândut în acest interval.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Produs</th><th class="num">Cantitate</th><th class="num">Vânzări</th><th><span class="sr-only">Pondere</span></th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><?php if ($p['product_id']): ?><a href="<?= e(admin_url('produse/' . (int)$p['product_id'])) ?>"><?= e($p['name']) ?></a><?php else: ?><?= e($p['name']) ?><?php endif; ?><span class="sub"><?= e($p['category']) ?></span></td>
          <td class="num"><?= e($qty($p['qty'])) ?></td>
          <td class="num"><?= e(money((int)$p['revenue'])) ?></td>
          <td class="meter-cell"><span class="meter" aria-hidden="true"><span style="width:<?= max(2, (int)round((int)$p['revenue'] * 100 / $maxProduct)) ?>%"></span></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </section>

  <div>
    <?php foreach ($breakdowns as $name => $rows): if (!$rows) { continue; } $mx = max(1, ...array_map(static fn($x) => $x[2], $rows)); ?>
    <section class="card card--flush">
      <h2 class="card__title"><?= e($name) ?></h2>
      <div class="table-wrap"><table>
        <thead><tr><th><?= e($name) ?></th><th class="num">Comenzi</th><th class="num">Vânzări</th><th><span class="sr-only">Pondere</span></th></tr></thead>
        <tbody>
        <?php foreach ($rows as [$label, $orders, $revenue]): ?>
          <tr><td><?= e($label) ?></td><td class="num"><?= (int)$orders ?></td><td class="num"><?= e(money($revenue)) ?></td>
            <td class="meter-cell"><span class="meter" aria-hidden="true"><span style="width:<?= max(2, (int)round($revenue * 100 / $mx)) ?>%"></span></span></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <?php endforeach; ?>
  </div>
</div>

<div class="grid grid--2">
  <section class="card card--flush">
    <h2 class="card__title">Categorii</h2>
    <?php if (!$categories): ?><p class="empty">Nimic de afișat.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Categorie</th><th class="num">Cantitate</th><th class="num">Vânzări</th></tr></thead>
      <tbody><?php foreach ($categories as $c): ?><tr><td><?= e($c['name']) ?></td><td class="num"><?= e($qty($c['qty'])) ?></td><td class="num"><?= e(money((int)$c['revenue'])) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </section>
  <section class="card card--flush">
    <h2 class="card__title">Reduceri folosite</h2>
    <?php if (!$discounts): ?><p class="empty">Nicio reducere aplicată în acest interval.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Reducere</th><th>Tip</th><th class="num">Comenzi</th><th class="num">Valoare</th></tr></thead>
      <tbody><?php foreach ($discounts as $d): ?><tr><td><?= e($d['label']) ?></td><td><?= e($d['kind']) ?></td><td class="num"><?= (int)$d['orders'] ?></td><td class="num"><?= e(money($d['amount'])) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </section>
</div>

<div class="grid grid--2">
  <section class="card">
    <h2 class="card__title">Clienți</h2>
    <div class="stats">
      <div class="stat"><span class="stat__label">Clienți noi</span><strong class="stat__value"><?= (int)$customers['new'] ?></strong><span class="stat__trend muted"><?= e(money($customers['new_revenue'])) ?></span></div>
      <div class="stat"><span class="stat__label">Clienți care revin</span><strong class="stat__value"><?= (int)$customers['returning'] ?></strong><span class="stat__trend muted"><?= e(money($customers['returning_revenue'])) ?></span></div>
    </div>
    <p class="hint">„Nou” înseamnă că prima comandă a clientului este în intervalul ales.</p>
    <?php if ($customers['top']): ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Cei mai buni clienți</th><th class="num">Comenzi</th><th class="num">Vânzări</th></tr></thead>
      <tbody><?php foreach ($customers['top'] as $c): ?><tr>
        <td><?php if ($c['customer_id']): ?><a href="<?= e(admin_url('clienti/' . (int)$c['customer_id'])) ?>"><?= e($c['name']) ?></a><?php else: ?><?= e($c['name']) ?><?php endif; ?><span class="sub"><?= e($c['email']) ?></span></td>
        <td class="num"><?= (int)$c['orders'] ?></td><td class="num"><?= e(money((int)$c['revenue'])) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
  </section>
  <?php if ($club !== null): ?>
  <section class="card">
    <h2 class="card__title">FUMURI Club</h2>
    <dl class="kv">
      <dt>Membri noi</dt><dd><?= (int)$club['members'] ?></dd>
      <dt>Puncte acordate</dt><dd><?= e($nf($club['points'])) ?></dd>
      <dt>Puncte schimbate pe recompense</dt><dd><?= e($nf($club['redeemed'])) ?></dd>
      <dt>Cashback acordat</dt><dd><?= e(money($club['cashback'])) ?></dd>
      <dt>Carduri cadou încărcate</dt><dd><?= e(money($club['gift'])) ?></dd>
      <dt>Plătit din portofel</dt><dd><?= e(money($club['spent'])) ?></dd>
    </dl>
    <p class="hint">Mișcările din conturile membrilor, după data lor.</p>
  </section>
  <?php endif; ?>
</div>
