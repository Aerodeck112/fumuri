<?php
/**
 * FUMURI v1.8.0 - traducerile implicite in maghiara si engleza pentru continutul instalat odata cu site-ul:
 * categorii, produse (denumiri, descrieri, ingrediente), optiuni, campanii, paginile juridice si de informare,
 * textele alternative ale fotografiilor.
 * Nu suprascrie nimic: campurile care au deja o traducere raman neatinse, iar textele modificate
 * intre timp in romana sunt sarite (apar in Traduceri -> "Ce a ramas netradus").
 */
declare(strict_types=1);

use Fumuri\Core\Db;
use Fumuri\Services\Translations;

return static function (Db $db): void {
    Translations::installDefaults($db);
};
