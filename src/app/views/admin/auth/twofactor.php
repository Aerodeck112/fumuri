<div class="auth">
  <div class="auth__box">
    <svg class="auth__logo" role="img" aria-label="FUMURI"><use href="<?= e(asset('img/brand.svg')) ?>#logo"/></svg>
    <h1>Verificare în doi pași</h1>
    <?php foreach (($flashes ?? []) as $f): ?><p class="alert alert--<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></p><?php endforeach; ?>
    <form method="post" action="<?= e(admin_url('login/2fa')) ?>">
      <?= csrf_field() ?>
      <?= f_input('code', 'Codul din aplicația de autentificare', '', ['required' => true, 'hint' => 'Sau unul dintre codurile de recuperare.', 'attrs' => ['inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'autofocus' => true, 'maxlength' => 20]]) ?>
      <button class="btn btn--primary btn--block btn--lg" type="submit">Verifică</button>
    </form>
    <p class="auth__foot"><a href="<?= e(admin_url('login')) ?>">Înapoi la autentificare</a></p>
  </div>
</div>
<?php $flashes = []; ?>
