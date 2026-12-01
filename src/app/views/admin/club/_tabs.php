<?php /** Navigarea modulului FUMURI Club. @var string $tab */ ?>
<nav class="tabs" aria-label="FUMURI Club">
  <a href="<?= e(admin_url('club')) ?>"<?= $tab === 'members' ? ' aria-current="page"' : '' ?>>Membri</a>
  <a href="<?= e(admin_url('club/carduri')) ?>"<?= $tab === 'cards' ? ' aria-current="page"' : '' ?>>Carduri cadou</a>
  <a href="<?= e(admin_url('club/setari')) ?>"<?= $tab === 'settings' ? ' aria-current="page"' : '' ?>>Setări și recompense</a>
</nav>
