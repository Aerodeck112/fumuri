<?php
/**
 * FUMURI v1.11.0 - SEO si vizibilitate in raspunsurile asistentilor AI.
 *
 * - cheia IndexNow (dovedeste motoarelor de cautare ca site-ul este cel care anunta adresele schimbate);
 * - politica implicita pentru robotii AI: pot citi paginile publice (se schimba din Control Center -> SEO).
 *
 * - decorul de iarna al site-ului public (ninsoare discreta + margine de zapada sub antet), afisat pana la
 *   15 ianuarie inclusiv; se opreste singur si se poate opri sau prelungi din Setari generale.
 *
 * Nu modifica niciun text, produs sau setare existenta.
 */
declare(strict_types=1);

use Fumuri\Core\Db;

return static function (Db $db): void {
    $now = now();
    $has = static fn(string $key): bool => (bool)$db->val('SELECT 1 FROM settings WHERE `key` = ?', [$key]);
    if (!$has('seo.indexnow_key')) {
        $db->run('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)', ['seo.indexnow_key', json_encode(bin2hex(random_bytes(16))), $now]);
    }
    if (!$has('site.winter') && !$has('site.winter_until')) {
        // Urmatorul 15 ianuarie (daca actualizarea se instaleaza dupa aceasta data, decorul ramane oprit).
        $until = (date('md') <= '0115' ? date('Y') : (string)((int)date('Y') + 1)) . '-01-15';
        $inSeason = (int)date('n') === 12 || date('md') <= '0115';
        $db->run('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)', ['site.winter', json_encode($inSeason), $now]);
        $db->run('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)', ['site.winter_until', json_encode($until), $now]);
    }
    if (!$has('seo.ai_access')) {
        $db->run('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)', ['seo.ai_access', json_encode('all'), $now]);
    }
};
