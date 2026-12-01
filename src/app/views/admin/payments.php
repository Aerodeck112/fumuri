<?php
/** Plati: metode, reguli de livrare, Stripe, jurnale. */
use Fumuri\Controllers\Admin\PaymentsController as P;

$oldSection = (string)($old['section'] ?? '');
$v = $old && $oldSection !== 'stripe' ? $old + $s : $s;
$stripeMode = $oldSection === 'stripe' && in_array($old['stripe_mode'] ?? '', ['test', 'live'], true) ? $old['stripe_mode'] : $mode;
$cardReady = $configured && $webhookSet;
$kinds = ['charge' => 'Încasare', 'refund' => 'Rambursare'];
$providers = ['stripe' => 'Stripe', 'manual' => 'Manual'];
?>
<?php if ($s['pay_card'] && !$cardReady): ?>
<p class="alert alert--error">Plata cu cardul este activată, dar Stripe nu este configurat complet pentru modul <?= e(strtoupper($mode)) ?>. Clienții nu pot plăti cu cardul până nu salvezi cheia secretă și secretul webhook-ului.</p>
<?php elseif ($s['pay_card'] && $mode === 'test'): ?>
<p class="alert alert--warning">Plata cu cardul este activă în modul TEST: nu se încasează bani reali. Treci pe LIVE înainte de lansare.</p>
<?php endif; ?>

<section class="card" id="metode">
  <h2>Metode de plată și predare</h2>
  <form method="post" action="<?= e(admin_url('plati/setari')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="methods">
    <div class="grid grid--2">
      <fieldset class="group">
        <legend>Cum primește clientul comanda</legend>
        <?= f_check('pickup_enabled', 'Ridicare personală de la restaurant', $v['pickup_enabled']) ?>
        <?= f_check('delivery_enabled', 'Livrare la adresă', $v['delivery_enabled'], 'Activeaz-o doar dacă livrați efectiv. Completează mai jos taxa și zona.') ?>
        <p class="hint">Cel puțin una dintre cele două trebuie să rămână activă.</p>
      </fieldset>
      <fieldset class="group">
        <legend>Cum plătește clientul</legend>
        <?= f_check('pay_pickup', 'Plată la ridicare (numerar sau card la POS)', $v['pay_pickup']) ?>
        <?= f_check('pay_cod', 'Plată la livrare (ramburs)', $v['pay_cod']) ?>
        <?= f_check('pay_card', 'Card online, prin Stripe', $v['pay_card'], $cardReady ? 'Stripe este configurat pentru modul ' . strtoupper($mode) . '.' : 'Nu poate fi activată până nu salvezi cheia secretă și secretul webhook-ului Stripe (mai jos).') ?>
      </fieldset>
    </div>
    <div class="grid grid--2">
      <fieldset class="group">
        <legend>Plata online</legend>
        <div class="form-grid">
          <?= f_select('pay_mode', 'Cât se plătește online', ['full' => 'Toată suma', 'deposit' => 'Doar un avans'], $v['pay_mode']) ?>
          <?= f_input('deposit_percent', 'Avans', $v['deposit_percent'], ['type' => 'number', 'suffix' => '%', 'required' => true, 'hint' => 'Folosit doar la „Doar un avans”. Restul se achită la ridicare sau la livrare.', 'attrs' => ['min' => 1, 'max' => 100, 'step' => 1, 'inputmode' => 'numeric']]) ?>
        </div>
        <?= f_input('orders_min_order', 'Comanda minimă (orice comandă)', $v['orders_min_order'], ['suffix' => 'lei', 'hint' => '0 sau gol = fără valoare minimă.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 10]]) ?>
      </fieldset>
      <fieldset class="group">
        <legend>Livrare</legend>
        <div class="form-grid">
          <?= f_input('delivery_fee', 'Taxa de livrare', $v['delivery_fee'], ['suffix' => 'lei', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 10]]) ?>
          <?= f_input('delivery_free_over', 'Livrare gratuită peste', $v['delivery_free_over'], ['suffix' => 'lei', 'hint' => '0 = niciodată gratuită.', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 10]]) ?>
          <?= f_input('delivery_min_order', 'Comanda minimă pentru livrare', $v['delivery_min_order'], ['suffix' => 'lei', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 10]]) ?>
        </div>
        <?= f_textarea('delivery_zone_note', 'Zona de livrare (text afișat clientului)', $v['delivery_zone_note'], ['rows' => 2, 'hint' => 'De exemplu localitățile sau cartierele în care livrați.', 'attrs' => ['maxlength' => 500]]) ?>
      </fieldset>
    </div>
    <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează metodele de plată</button></div>
  </form>
</section>

<section class="card" id="stripe">
  <h2>Stripe – plata cu cardul <?= $cardReady ? '<span class="badge badge--on">configurat · ' . e(strtoupper($mode)) . '</span>' : '<span class="badge badge--off">neconfigurat</span>' ?></h2>
  <p class="lead">Datele cardului nu ajung niciodată pe acest site: clientul plătește pe pagina securizată Stripe. Cheile de mai jos se găsesc în contul Stripe, la Developers → API keys și Developers → Webhooks.</p>
  <form method="post" action="<?= e(admin_url('plati/setari')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="stripe">
    <?= f_select('stripe_mode', 'Mod de lucru', ['test' => 'TEST – plăți de probă, fără bani reali', 'live' => 'LIVE – plăți reale'], $stripeMode, ['hint' => 'Site-ul folosește doar cheile modului ales.']) ?>
    <div class="grid grid--2">
      <?php foreach (['test' => 'Chei de TEST', 'live' => 'Chei LIVE'] as $m => $legend): ?>
      <fieldset class="group">
        <legend><?= e($legend) ?></legend>
        <?php foreach ([$m . '_secret', $m . '_webhook_secret'] as $field): $sec = $secrets[$field]; [, , $prefixes] = P::SECRETS[$field]; ?>
          <div class="field">
            <label for="f-<?= e($field) ?>"><?= e($sec['label']) ?></label>
            <input type="password" id="f-<?= e($field) ?>" name="<?= e($field) ?>" value="" autocomplete="new-password" spellcheck="false" maxlength="255" placeholder="<?= $sec['set'] ? 'lasă gol pentru a păstra cheia actuală' : e($prefixes[0] . '…') ?>">
            <p class="hint"><?= $sec['set'] ? '<span class="badge badge--on">configurată (…' . e($sec['last4']) . ')</span>' : '<span class="badge badge--off">neconfigurată</span>' ?> Începe cu <?= e(implode(' sau ', $prefixes)) ?>.</p>
            <?php if ($sec['set']): ?>
            <label class="check"><input type="checkbox" name="clear_<?= e($field) ?>" value="1"> <span>Șterge cheia salvată</span></label>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </fieldset>
      <?php endforeach; ?>
    </div>
    <p class="hint">Din motive de siguranță, cheile salvate nu se mai afișează: vezi doar ultimele 4 caractere. Un câmp lăsat gol păstrează cheia actuală.</p>
    <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează setările Stripe</button></div>
  </form>

  <h3 style="margin-top:22px">Webhook</h3>
  <p class="lead">Prin webhook, Stripe anunță site-ul că o plată a reușit. Fără el, comenzile plătite cu cardul nu se confirmă automat. În Stripe: Developers → Webhooks → Add endpoint.</p>
  <dl class="kv">
    <dt>Adresa (Endpoint URL)</dt>
    <dd><code><?= e($webhookUrl) ?></code> <button class="btn btn--sm" type="button" data-copy="<?= e($webhookUrl) ?>">Copiază</button></dd>
    <dt>Evenimente de bifat</dt>
    <dd><?php foreach (P::WEBHOOK_EVENTS as $ev): ?><code><?= e($ev) ?></code><br><?php endforeach; ?></dd>
    <dt>Secretul webhook-ului</dt>
    <dd>După ce creezi endpoint-ul, Stripe afișează „Signing secret” (începe cu <code>whsec_</code>). Copiază-l în câmpul de mai sus, pentru modul corespunzător.</dd>
  </dl>
  <?php if (!$isHttps): ?><p class="alert alert--warning" style="margin-top:12px">Site-ul nu rulează pe HTTPS. Stripe acceptă webhook-uri LIVE doar către adrese https://.</p><?php endif; ?>

  <h3 style="margin-top:22px">Verifică legătura</h3>
  <form method="post" action="<?= e(admin_url('plati/test')) ?>">
    <?= csrf_field() ?>
    <button class="btn" type="submit"<?= $configured ? '' : ' disabled' ?>>Testează conexiunea cu Stripe (<?= e(strtoupper($mode)) ?>)</button>
    <?php if (!$configured): ?><span class="hint">Salvează mai întâi cheia secretă pentru modul <?= e(strtoupper($mode)) ?>.</span><?php endif; ?>
  </form>
</section>

<section class="card card--flush" id="incasari">
  <h2>Ultimele plăți înregistrate <small>cele mai recente 30</small></h2>
  <?php if (!$payments): ?>
    <p class="empty">Nicio plată înregistrată încă.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Data</th><th>Comandă</th><th>Tip</th><th>Sursă</th><th>Stare</th><th>Detalii</th><th class="num">Sumă</th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td class="nowrap"><?= e(dmy($p['created_at'])) ?></td>
        <td><?php if ($p['number']): ?><a href="<?= e(admin_url('comenzi/' . (int)$p['order_id'])) ?>"><strong><?= e($p['number']) ?></strong></a><?php else: ?>—<?php endif; ?></td>
        <td><?= e($kinds[$p['kind']] ?? $p['kind']) ?></td>
        <td><?= e($providers[$p['provider']] ?? $p['provider']) ?><?= $p['provider'] === 'stripe' ? ((int)$p['livemode'] ? ' <span class="badge badge--on">live</span>' : ' <span class="badge badge--off">test</span>') : '' ?></td>
        <td><?= e($p['status']) ?></td>
        <td class="small"><?= e((string)$p['note']) ?><?php if ($p['provider_ref']): ?><span class="sub mono"><?= e($p['provider_ref']) ?></span><?php endif; ?></td>
        <td class="num"><strong><?= e(money((int)$p['amount_cents'])) ?></strong></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="card card--flush" id="webhook-uri">
  <h2>Ultimele notificări primite de la Stripe <small>cele mai recente 30</small></h2>
  <?php if (!$events): ?>
    <p class="empty">Nicio notificare primită. Apar aici după prima plată cu cardul, dacă webhook-ul este configurat corect.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Primit la</th><th>Eveniment</th><th>Stare</th><th>Rezultat</th><th>Procesat la</th></tr></thead>
    <tbody>
    <?php foreach ($events as $ev): ?>
      <tr>
        <td class="nowrap"><?= e(dmy($ev['created_at'])) ?></td>
        <td><code><?= e($ev['type']) ?></code><span class="sub mono"><?= e($ev['event_id']) ?></span></td>
        <td><?= $ev['status'] === 'processed' ? '<span class="badge badge--on">procesat</span>' : '<span class="badge badge--review">' . e($ev['status']) . '</span>' ?></td>
        <td class="small"><?= e((string)$ev['message']) ?></td>
        <td class="nowrap"><?= e(dmy($ev['processed_at'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
