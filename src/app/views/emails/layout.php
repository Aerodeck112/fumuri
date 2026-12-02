<?php
/** Sablonul HTML al emailurilor. $body este generat din sabloanele editabile. */
use Fumuri\Core\App;
use Fumuri\Core\Settings;

$phone = (string)Settings::get('business.phone', '');
$addr = trim((string)Settings::get('business.address', ''));
$legal = trim((string)Settings::get('business.legal_name', ''));
$body = str_replace(
    ['<h1>', '<p class="box">', '<a class="btn"'],
    [
        '<h1 style="font-family:Arial,Helvetica,sans-serif;font-size:26px;line-height:1.2;margin:0 0 16px;color:#141110">',
        '<p style="background:#f3eadb;border-left:4px solid #9a0000;padding:14px 16px;margin:16px 0;font-size:16px;line-height:1.5">',
        '<a style="display:inline-block;background:#9a0000;color:#ffffff;text-decoration:none;font-weight:bold;padding:13px 24px;border-radius:4px"',
    ],
    $body
);
?>
<!doctype html>
<html lang="<?= e(\Fumuri\Core\I18n::locale()) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($subject) ?></title></head>
<body style="margin:0;padding:0;background:#ece4d6;font-family:Arial,Helvetica,sans-serif;color:#141110;font-size:16px;line-height:1.55">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ece4d6"><tr><td align="center" style="padding:24px 12px">
  <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%">
    <tr><td style="background:#141110;padding:22px 28px;text-align:left">
      <span style="font-family:Arial,Helvetica,sans-serif;font-size:24px;letter-spacing:8px;font-weight:bold;color:#f3eadb">FUMURI</span>
      <span style="display:block;font-size:11px;letter-spacing:2px;color:#b9aea0;margin-top:4px">NO SMOKE, NO FUN</span>
    </td></tr>
    <tr><td style="background:#ffffff;padding:30px 28px">
      <?= $body ?>
    </td></tr>
    <tr><td style="padding:18px 28px;font-size:13px;line-height:1.5;color:#5d554e;text-align:left">
      FUMURI<?= $addr !== '' ? ', ' . e($addr) : '' ?>, <?= e((string)Settings::get('business.city', 'Târgu Mureș')) ?><?= $phone !== '' ? ' · ' . e($phone) : '' ?><br>
      <?= $legal !== '' ? e($legal) . '<br>' : '' ?>
      <a href="<?= e(App::origin() . base_path() . '/') ?>" style="color:#5d554e"><?= e((string)parse_url(App::origin(), PHP_URL_HOST)) ?></a>
    </td></tr>
  </table>
</td></tr></table>
</body>
</html>
