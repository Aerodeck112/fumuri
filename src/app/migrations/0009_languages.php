<?php
/**
 * FUMURI v1.5.0 - selectorul de limba: maghiara si engleza devin active acolo unde limbile
 * nu au fost niciodata configurate de administrator (instalari noi si instalari ramase pe valoarea initiala).
 * Daca administratorul a salvat deja limbile din Traduceri, alegerea lui ramane neatinsa.
 */
declare(strict_types=1);

use Fumuri\Core\Db;
use Fumuri\Core\Settings;

return static function (Db $db): void {
    $current = Settings::get('i18n.locales', ['ro']);
    $untouched = $current === ['ro'] && !$db->val("SELECT 1 FROM audit_log WHERE action = 'translations.locales_saved' LIMIT 1");
    if ($untouched) {
        Settings::set('i18n.locales', ['ro', 'hu', 'en']);
    }
    Settings::setDefault('tracking.gsc_file', '');
};
