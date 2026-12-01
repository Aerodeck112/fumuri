<div class="card">
  <h2>Nu ai acces la această secțiune</h2>
  <p class="lead">Rolul contului tău nu include această zonă. Dacă ai nevoie de acces, cere-l proprietarului contului.</p>
  <a class="btn" href="<?= e(admin_url(\Fumuri\Core\Auth::can('dashboard') ? '' : 'azi')) ?>">Înapoi</a>
</div>
