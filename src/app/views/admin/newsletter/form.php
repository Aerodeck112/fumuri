<?php
/** Campanie email: editare (ciorna) sau stare (trimisa). @var ?array $c @var array $v @var array $counts @var ?array $progress @var array $me */
use Fumuri\Services\Newsletter;

$draft = !$c || $c['status'] === 'draft';
$id = (int)($c['id'] ?? 0);
$opts = [];
foreach (Newsletter::SEGMENTS as $k => $l) {
    $opts[$k] = $l . ' – ' . (int)$counts[$k] . ' ' . ((int)$counts[$k] === 1 ? 'destinatar' : 'destinatari');
}
?>
<div class="toolbar">
  <a class="btn btn--sm" href="<?= e(admin_url('newsletter')) ?>">← Toate campaniile</a>
  <?php if ($c): ?><span class="badge"><?= e(Newsletter::STATUSES[$c['status']] ?? $c['status']) ?></span><?php endif; ?>
</div>

<div class="grid grid--side">
  <div>
    <?php if ($draft): ?>
    <form method="post" action="<?= e(admin_url('newsletter/salveaza')) ?>" class="card">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <?= f_input('subject', 'Subiectul emailului', $v['subject'], ['required' => true, 'attrs' => ['maxlength' => 200]]) ?>
      <?= f_select('segment', 'Cui se trimite', $opts, $v['segment'], ['hint' => 'Doar clienții care au acceptat comunicări comerciale. Numărul exact se stabilește în momentul trimiterii.']) ?>
      <?= f_textarea('body', 'Textul emailului', $v['body'], ['rows' => 16, 'hint' => 'Poți folosi HTML simplu: <p>, <h2>, <strong>, <a href="…">, <ul><li>. Scrie {{first_name}} acolo unde vrei prenumele clientului. Antetul FUMURI și linkul de dezabonare se adaugă singure.']) ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit">Salvează ciorna</button></div>
    </form>
    <?php else: ?>
    <section class="card">
      <h2 class="card__title"><?= e($c['subject']) ?></h2>
      <dl class="kv">
        <dt>Segment</dt><dd><?= e(Newsletter::SEGMENTS[$c['segment']] ?? $c['segment']) ?></dd>
        <dt>Pornită la</dt><dd><?= e(dmy($c['started_at'])) ?></dd>
        <dt>Încheiată la</dt><dd><?= e(dmy($c['finished_at'])) ?></dd>
        <dt>Destinatari</dt><dd><?= (int)$c['total'] ?></dd>
        <dt>Trimise</dt><dd><?= (int)$progress['sent'] ?></dd>
        <dt>În așteptare</dt><dd><?= (int)$progress['pending'] + (int)$progress['sending'] ?></dd>
        <dt>Eșuate</dt><dd><?= (int)$progress['failed'] ?></dd>
        <dt>Sărite</dt><dd><?= (int)$progress['skipped'] ?> <span class="muted small">(dezabonați între timp sau campanie oprită)</span></dd>
      </dl>
      <?php if ($c['status'] === 'sending'): ?>
      <?= post_button(admin_url('newsletter/' . $id . '/opreste'), 'Oprește trimiterea', ['confirm' => 'Oprești trimiterea? Mesajele deja trimise nu pot fi retrase.', 'class' => 'btn btn--danger']) ?>
      <?php endif; ?>
    </section>
    <section class="card">
      <h2 class="card__title">Conținutul trimis</h2>
      <div class="prose-preview"><?= $c['body'] /* HTML curatat la salvare (cleanHtml) */ ?></div>
    </section>
    <?php endif; ?>
  </div>

  <div>
    <?php if ($c && $draft): ?>
    <section class="card">
      <h2 class="card__title">1. Email de probă</h2>
      <p class="hint">Primești mesajul exact cum îl vor vedea clienții. Salvează ciorna înainte.</p>
      <form method="post" action="<?= e(admin_url('newsletter/' . $id . '/test')) ?>">
        <?= csrf_field() ?>
        <?= f_input('to', 'Trimite proba la', $me['email'] ?? '', ['type' => 'email', 'required' => true, 'attrs' => ['maxlength' => 190]]) ?>
        <div class="form-actions"><button class="btn" type="submit">Trimite proba</button></div>
      </form>
    </section>
    <section class="card">
      <h2 class="card__title">2. Trimite clienților</h2>
      <p class="hint">Către <strong><?= (int)$counts[$c['segment']] ?></strong> <?= (int)$counts[$c['segment']] === 1 ? 'client' : 'clienți' ?> din segmentul ales. Trimiterea nu poate fi retrasă, de aceea cere parola ta.</p>
      <form method="post" action="<?= e(admin_url('newsletter/' . $id . '/trimite')) ?>" data-confirm="Trimiți campania către clienți?">
        <?= csrf_field() ?>
        <?= f_input('current', 'Parola ta', '', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit">Trimite campania</button></div>
      </form>
    </section>
    <section class="card">
      <?= post_button(admin_url('newsletter/' . $id . '/sterge'), 'Șterge ciorna', ['confirm' => 'Ștergi ciorna?', 'class' => 'btn btn--sm btn--danger']) ?>
    </section>
    <?php elseif ($c): ?>
    <section class="card">
      <h2 class="card__title">Refolosește</h2>
      <p class="hint">Creează o ciornă nouă cu același subiect și text.</p>
      <?= post_button(admin_url('newsletter/' . $id . '/copiaza'), 'Copiază într-o ciornă nouă', ['class' => 'btn']) ?>
    </section>
    <?php else: ?>
    <section class="card">
      <h2 class="card__title">Cum funcționează</h2>
      <ol class="plain">
        <li>1. Scrii subiectul și textul, alegi segmentul și salvezi ciorna.</li>
        <li>2. Îți trimiți un email de probă.</li>
        <li>3. Trimiți campania; mesajele pleacă în loturi, prin sarcina cron.</li>
      </ol>
    </section>
    <?php endif; ?>
  </div>
</div>
