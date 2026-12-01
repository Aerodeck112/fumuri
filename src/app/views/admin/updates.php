<?php $m = $pending['manifest'] ?? null; ?>
<div class="grid grid--2">
  <section class="card">
    <h2>Versiune instalată</h2>
    <p style="font-size:34px;font-weight:700;line-height:1.1"><?= e($version) ?></p>
    <p class="muted small">PHP <?= e(PHP_VERSION) ?> · <?= count($applied) ?> migrații aplicate</p>
    <?php if ($pendingMigrations): ?>
      <div class="alert alert--warning" style="margin-top:12px">Baza de date are <?= count($pendingMigrations) ?> migrații neaplicate (<?= e(implode(', ', $pendingMigrations)) ?>).
        <?= post_button(admin_url('actualizari/migratii'), 'Aplică migrațiile', ['class' => 'btn btn--sm', 'confirm' => 'Se creează un backup, apoi se aplică migrațiile. Continui?']) ?></div>
    <?php endif; ?>
    <?php if (!$keyOk): ?><p class="alert alert--error" style="margin-top:12px">Cheia publică de verificare lipsește (app/update_key.php). Actualizările nu pot fi verificate.</p><?php endif; ?>
  </section>

  <section class="card">
    <h2>Mod de mentenanță <?= yesno($maintenance, 'Activ', 'Inactiv') ?></h2>
    <p class="small muted" style="margin-bottom:10px">Când este activ, vizitatorii văd un mesaj „revenim imediat”, iar comenzile sunt oprite. Administrarea și webhook-urile de plată rămân funcționale. Actualizarea îl activează și îl dezactivează singură.</p>
    <form method="post" action="<?= e(admin_url('actualizari/mentenanta')) ?>"<?= $maintenance ? '' : ' data-confirm="Site-ul public va fi indisponibil până dezactivezi mentenanța. Continui?"' ?>>
      <?= csrf_field() ?><input type="hidden" name="on" value="<?= $maintenance ? '0' : '1' ?>">
      <button class="btn<?= $maintenance ? ' btn--primary' : '' ?>" type="submit"><?= $maintenance ? 'Dezactivează mentenanța' : 'Activează mentenanța' ?></button>
    </form>
  </section>
</div>

<?php if ($pending && $pending['ok'] && $m): ?>
<section class="card">
  <h2>Actualizare pregătită: versiunea <?= e($m['version']) ?></h2>
  <dl class="kv">
    <dt>Verificări</dt><dd><span class="badge badge--on">semnătură validă</span> <span class="badge badge--on">integritate verificată</span></dd>
    <dt>Fișiere</dt><dd><?= count($m['files']) ?> de actualizat<?= !empty($m['delete']) ? ', ' . count($m['delete']) . ' de șters' : '' ?> · <?= e(number_format($pendingSize / 1048576, 1, ',', '.')) ?> MB</dd>
    <dt>Creat la</dt><dd><?= e(dmy($m['created_at'] ?? null)) ?></dd>
    <dt>SHA-256 pachet</dt><dd class="mono small"><?= e($pendingHash) ?></dd>
  </dl>
  <?php if (!empty($m['changelog']) && is_array($m['changelog'])): ?>
  <h3 style="margin-top:14px;font-size:16px">Ce aduce</h3>
  <ul style="list-style:disc;padding-left:20px;margin-top:6px"><?php foreach ($m['changelog'] as $line): ?><li><?= e((string)$line) ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
  <p class="alert alert--info" style="margin-top:14px">La aplicare: se activează mentenanța, se face backup bazei de date, se înlocuiesc fișierele aplicației și se aplică migrațiile. Comenzile, clienții, fotografiile și setările tale nu sunt modificate. Dacă apare o eroare, aplicația revine automat la versiunea <?= e($version) ?>.</p>
  <form method="post" action="<?= e(admin_url('actualizari/aplica')) ?>" data-confirm="Aplici actualizarea la versiunea <?= e($m['version']) ?>? Site-ul va fi în mentenanță pentru scurt timp." style="max-width:380px">
    <?= csrf_field() ?>
    <?= f_input('current', 'Parola contului tău', '', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?>
    <button class="btn btn--primary" type="submit">Aplică actualizarea</button>
  </form>
  <div style="margin-top:10px"><?= post_button(admin_url('actualizari/anuleaza'), 'Renunță la acest pachet', ['class' => 'btn btn--sm']) ?></div>
</section>
<?php elseif ($pending): ?>
<section class="card">
  <h2>Pachetul în așteptare nu poate fi aplicat</h2>
  <div class="alert alert--error"><ul><?php foreach ($pending['errors'] as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
  <?= post_button(admin_url('actualizari/anuleaza'), 'Șterge pachetul', ['class' => 'btn btn--sm']) ?>
</section>
<?php else: ?>
<section class="card">
  <h2>Instalează o actualizare</h2>
  <p class="lead">Încarcă arhiva primită de la dezvoltator (de forma <code>FUMURI-v1.1.0-update.zip</code>). Pachetul este verificat automat: semnătura dezvoltatorului, integritatea fiecărui fișier și compatibilitatea versiunii. Nimic nu se schimbă până nu apeși „Aplică actualizarea”.</p>
  <form method="post" action="<?= e(admin_url('actualizari/incarca')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="field"><label for="f-package">Arhiva de actualizare (.zip)</label><input type="file" id="f-package" name="package" accept=".zip,application/zip" required>
      <p class="hint">Mărime maximă acceptată de server: <?= e(number_format($maxUpload / 1048576, 0, ',', '.')) ?> MB.</p></div>
    <button class="btn btn--primary" type="submit">Încarcă și verifică</button>
  </form>
</section>
<?php endif; ?>

<section class="card card--flush">
  <h2>Jurnal de actualizări</h2>
  <?php if (!$log): ?><p class="empty">Nicio actualizare aplicată până acum.</p><?php else: ?>
  <div style="padding:0 18px 18px">
    <?php foreach ($log as $l): ?>
    <details class="box"<?= $l['status'] !== 'success' ? ' open' : '' ?>>
      <summary><?= e(dmy($l['created_at'])) ?> · <?= e($l['from_version']) ?> → <?= e($l['to_version']) ?> <?= $l['status'] === 'success' ? '<span class="badge badge--on">reușită</span>' : '<span class="badge badge--new">eșuată, anulată</span>' ?> <span class="muted small"><?= e((string)$l['admin_name']) ?></span></summary>
      <div><pre class="log"><?= e((string)$l['log']) ?></pre></div>
    </details>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
