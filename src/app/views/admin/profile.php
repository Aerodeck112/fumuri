<?php use Fumuri\Core\Auth; ?>
<div class="grid grid--2">
  <section class="card">
    <h2>Datele contului</h2>
    <dl class="kv">
      <dt>Nume</dt><dd><?= e($me['name']) ?></dd>
      <dt>Email</dt><dd><?= e($me['email']) ?></dd>
      <dt>Rol</dt><dd><?= e(Auth::ROLES[$me['role']] ?? $me['role']) ?></dd>
      <dt>Ultima autentificare</dt><dd><?= e(dmy($me['last_login_at'])) ?></dd>
    </dl>
  </section>

  <section class="card">
    <h2>Schimbă parola</h2>
    <form method="post" action="<?= e(admin_url('profil/parola')) ?>">
      <?= csrf_field() ?>
      <?= f_input('current', 'Parola actuală', '', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?>
      <?= f_input('password', 'Parola nouă', '', ['type' => 'password', 'required' => true, 'hint' => 'Minimum 12 caractere, cu litere mici, litere mari și cifre.', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 12]]) ?>
      <?= f_input('password_confirm', 'Repetă parola nouă', '', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'new-password']]) ?>
      <button class="btn btn--primary" type="submit">Schimbă parola</button>
    </form>
  </section>
</div>

<section class="card" id="doi-pasi">
  <h2>Autentificare în doi pași <?= yesno((int)$me['totp_enabled'] === 1, 'Activă', 'Inactivă') ?></h2>
  <?php if (!empty($recovery)): ?>
    <div class="alert alert--warning">
      <strong>Coduri de recuperare – se afișează o singură dată.</strong> Păstrează-le într-un loc sigur. Fiecare cod poate fi folosit o dată, dacă nu ai telefonul la îndemână.
      <p class="mono" style="margin-top:8px;line-height:2"><?= e(implode('   ', $recovery)) ?></p>
    </div>
  <?php endif; ?>

  <?php if ((int)$me['totp_enabled'] === 1): ?>
    <p class="lead">La fiecare autentificare ți se cere un cod din aplicația de autentificare (Google Authenticator, Microsoft Authenticator, Authy).</p>
    <form method="post" action="<?= e(admin_url('profil/2fa/dezactiveaza')) ?>" data-confirm="Dezactivezi autentificarea în doi pași?" style="max-width:360px">
      <?= csrf_field() ?>
      <?= f_input('current', 'Parola contului', '', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?>
      <button class="btn btn--danger" type="submit">Dezactivează</button>
    </form>
  <?php elseif ($setupSecret): ?>
    <p class="lead">1. Scanează codul cu aplicația de autentificare. 2. Scrie codul de 6 cifre afișat de aplicație.</p>
    <div class="media-pick" style="flex-wrap:wrap">
      <div data-qr="<?= e($setupUri) ?>" style="background:#fff;padding:6px;border:1px solid var(--line);border-radius:6px"></div>
      <div style="flex:1;min-width:240px">
        <p class="small muted">Nu poți scana? Introdu manual cheia:</p>
        <p class="mono" style="word-break:break-all;margin:6px 0 14px"><?= e(trim(chunk_split($setupSecret, 4, ' '))) ?></p>
        <form method="post" action="<?= e(admin_url('profil/2fa/confirma')) ?>">
          <?= csrf_field() ?>
          <?= f_input('code', 'Codul de 6 cifre', '', ['required' => true, 'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'maxlength' => 6, 'pattern' => '[0-9]{6}']]) ?>
          <button class="btn btn--primary" type="submit">Activează</button>
        </form>
      </div>
    </div>
  <?php else: ?>
    <p class="lead">Recomandat pentru toate conturile: chiar dacă cineva îți află parola, nu poate intra fără telefonul tău.</p>
    <form method="post" action="<?= e(admin_url('profil/2fa/start')) ?>"><?= csrf_field() ?><button class="btn btn--primary" type="submit">Activează autentificarea în doi pași</button></form>
  <?php endif; ?>
</section>
