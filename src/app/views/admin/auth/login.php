<div class="auth">
  <div class="auth__box">
    <svg class="auth__logo" role="img" aria-label="FUMURI"><use href="<?= e(asset('img/brand.svg')) ?>#logo"/></svg>
    <h1>Control Center</h1>
    <?php foreach (($flashes ?? []) as $f): ?><p class="alert alert--<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></p><?php endforeach; ?>
    <form method="post" action="<?= e(admin_url('login')) ?>" autocomplete="on">
      <?= csrf_field() ?>
      <?= f_input('email', 'Email', $email ?? '', ['type' => 'email', 'required' => true, 'attrs' => ['autocomplete' => 'username', 'autofocus' => true]]) ?>
      <?= f_input('password', 'Parolă', '', ['type' => 'password', 'required' => true, 'attrs' => ['autocomplete' => 'current-password']]) ?>
      <button class="btn btn--primary btn--block btn--lg" type="submit">Intră în cont</button>
    </form>
    <p class="auth__foot">Acces doar pentru personalul autorizat.</p>
  </div>
</div>
<?php $flashes = []; ?>
