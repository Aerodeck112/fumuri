<?php
/**
 * FUMURI v1.10.1 - campania de Craciun iese de pe site, la cererea restaurantului (dupa sarbatoare).
 *
 * - Campania este doar dezactivata: dispare din meniu, de pe prima pagina si din harta site-ului, iar pagina
 *   ei nu mai raspunde. Comenzile primite, preparatele, textele si setarile ei raman neatinse si se poate
 *   reactiva oricand din Control Center -> Campanii.
 * - Se aplica doar daca termenul-limita al precomenzilor a trecut: o campanie de Craciun reprogramata
 *   pentru o data viitoare nu este oprita de actualizare.
 * - Preparatele raman in vanzare prin campania de Revelion (v1.10.0).
 */
declare(strict_types=1);

use Fumuri\Core\Db;

return static function (Db $db): void {
    $now = now();
    $db->run(
        "UPDATE campaigns SET is_active = 0, updated_at = ? WHERE slug = 'platouri-craciun' AND is_active = 1 AND (order_deadline IS NULL OR order_deadline < ?)",
        [$now, $now]
    );
};
