<?php
/** FUMURI v1.3.0 - pagini de brand: Meat Atlas, Smoke Lab, Restaurant, On Wheels. */
declare(strict_types=1);

use Fumuri\Core\Db;
use Fumuri\Core\Settings;

return static function (Db $db): void {
    foreach (['brand.atlas' => true, 'brand.smokelab' => true, 'brand.restaurant' => true, 'brand.wheels' => true] as $k => $v) {
        Settings::setDefault($k, $v);
    }
};
