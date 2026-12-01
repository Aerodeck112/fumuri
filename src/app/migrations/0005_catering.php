<?php
/**
 * FUMURI v1.2.0 - catering: configurator de oferta si cereri urmarite in Control Center.
 * Modulul porneste dezactivat; produsele oferite la catering se aleg din administrare.
 */
declare(strict_types=1);

use Fumuri\Core\Db;
use Fumuri\Core\Settings;

return static function (Db $db): void {
    if (!$db->val("SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'products' AND column_name = 'is_catering'")) {
        $db->pdo->exec('ALTER TABLE products ADD COLUMN is_catering TINYINT(1) NOT NULL DEFAULT 0 AFTER is_extra');
    }
    $db->pdo->exec("CREATE TABLE IF NOT EXISTS catering_requests (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        token CHAR(40) NOT NULL UNIQUE,
        status VARCHAR(12) NOT NULL DEFAULT 'new',
        event_type VARCHAR(30) NOT NULL DEFAULT 'altul',
        day DATE NOT NULL,
        guests SMALLINT UNSIGNED NOT NULL,
        fulfillment VARCHAR(10) NOT NULL DEFAULT 'pickup',
        address VARCHAR(255) NULL,
        customer_name VARCHAR(150) NOT NULL,
        company VARCHAR(150) NULL,
        customer_phone VARCHAR(30) NOT NULL,
        customer_email VARCHAR(190) NOT NULL,
        notes TEXT NULL,
        items MEDIUMTEXT NULL,
        estimate_cents INT UNSIGNED NOT NULL DEFAULT 0,
        offer_cents INT UNSIGNED NULL,
        offer_note TEXT NULL,
        offered_at DATETIME NULL,
        answered_at DATETIME NULL,
        admin_id INT UNSIGNED NULL,
        locale VARCHAR(5) NOT NULL DEFAULT 'ro',
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL,
        KEY idx_cat_status (status, day),
        KEY idx_cat_email (customer_email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    foreach ([
        'catering.enabled' => false,
        'catering.min_guests' => 10,
        'catering.lead_days' => 3,
        'catering.delivery' => false,
        'catering.intro' => '',
    ] as $k => $v) {
        Settings::setDefault($k, $v);
    }

    $box = '<p class="box"><strong>{{event_label}}</strong><br>{{when}}<br>{{guests}} persoane · {{fulfillment_label}}</p>';
    $tpl = [
        'catering_received' => ['Cerere de catering primită (client)', 'Am primit cererea ta de catering',
            '<h1>Mulțumim, {{first_name}}!</h1><p>Am primit cererea ta de ofertă. Revenim cu oferta finală pe email.</p>' . $box . '{{items_block}}{{notes_block}}<p><a class="btn" href="{{status_url}}">Vezi cererea</a></p>'],
        'catering_offer' => ['Ofertă de catering (client)', 'Oferta FUMURI pentru evenimentul tău',
            '<h1>Oferta ta este gata</h1>' . $box . '{{items_block}}<p style="font-size:20px"><strong>Preț ofertă: {{offer}}</strong></p>{{offer_note_block}}<p><a class="btn" href="{{status_url}}">Acceptă sau refuză oferta</a></p><p>Întrebări? Sună-ne la <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>'],
        'admin_new_catering' => ['Cerere nouă de catering (restaurant)', 'Cerere de catering: {{when_short}}, {{guests}} persoane – {{customer_name}}',
            '<h1>Cerere de catering</h1>' . $box . '<p><strong>Client:</strong> {{customer_name}}{{company_block}}, <a href="tel:{{customer_phone_raw}}">{{customer_phone}}</a>, {{customer_email}}</p>{{items_block}}{{notes_block}}<p><a class="btn" href="{{admin_url}}">Deschide în Control Center</a></p>'],
        'admin_catering_answer' => ['Răspuns la oferta de catering (restaurant)', 'Catering {{when_short}} – {{customer_name}}: oferta a fost {{answer}}',
            '<h1>Oferta a fost {{answer}}</h1>' . $box . '<p><strong>Client:</strong> {{customer_name}}, <a href="tel:{{customer_phone_raw}}">{{customer_phone}}</a></p><p><strong>Preț ofertă:</strong> {{offer}}</p><p><a class="btn" href="{{admin_url}}">Deschide în Control Center</a></p>'],
    ];
    foreach ($tpl as $key => [$name, $subject, $body]) {
        $db->run('INSERT IGNORE INTO email_templates (`key`, name, subject, body, variables, is_active, updated_at) VALUES (?,?,?,?,?,1,?)',
            [$key, $name, $subject, $body, 'first_name, customer_name, customer_phone, customer_email, company_block, event_label, when, when_short, guests, fulfillment_label, items_block, notes_block, offer, offer_note_block, answer, status_url, admin_url, business_phone', now()]);
    }
};
