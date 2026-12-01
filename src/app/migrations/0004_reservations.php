<?php
/**
 * FUMURI v1.1.0 - rezervari de mese si de evenimente.
 * Modulul porneste dezactivat: se activeaza din Control Center dupa completarea programului de rezervari.
 */
declare(strict_types=1);

use Fumuri\Core\Db;
use Fumuri\Core\Settings;

return static function (Db $db): void {
    $db->pdo->exec("CREATE TABLE IF NOT EXISTS reservations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        token CHAR(40) NOT NULL UNIQUE,
        kind VARCHAR(10) NOT NULL DEFAULT 'table',
        event_type VARCHAR(30) NULL,
        day DATE NOT NULL,
        time TIME NOT NULL,
        guests SMALLINT UNSIGNED NOT NULL,
        status VARCHAR(12) NOT NULL DEFAULT 'new',
        customer_name VARCHAR(150) NOT NULL,
        customer_phone VARCHAR(30) NOT NULL,
        customer_email VARCHAR(190) NOT NULL,
        notes TEXT NULL,
        admin_note VARCHAR(500) NULL,
        locale VARCHAR(5) NOT NULL DEFAULT 'ro',
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL,
        KEY idx_res_day (day, time),
        KEY idx_res_status (status, day),
        KEY idx_res_email (customer_email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    foreach ([
        'reservations.enabled' => false,
        'reservations.hours' => [],
        'reservations.slot_minutes' => 30,
        'reservations.duration_minutes' => 120,
        'reservations.capacity_guests' => 0,
        'reservations.max_party' => 10,
        'reservations.min_lead_hours' => 2,
        'reservations.max_days_ahead' => 60,
        'reservations.auto_confirm' => false,
        'reservations.events_enabled' => true,
        'reservations.blocked_days' => [],
    ] as $k => $v) {
        Settings::setDefault($k, $v);
    }

    $box = '<p class="box"><strong>{{kind_label}}</strong><br>{{when}}<br>{{guests}} persoane</p>';
    $tpl = [
        'reservation_received' => ['Cerere de rezervare primită (client)', 'Am primit cererea ta de rezervare la FUMURI',
            '<h1>Mulțumim, {{first_name}}!</h1><p>Am primit cererea ta. Te anunțăm pe email imediat ce o confirmăm.</p>' . $box . '{{notes_block}}<p><a class="btn" href="{{status_url}}">Vezi rezervarea</a></p><p>Întrebări? Sună-ne la <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>'],
        'reservation_confirmed' => ['Rezervare confirmată (client)', 'Rezervarea ta la FUMURI este confirmată',
            '<h1>Te așteptăm, {{first_name}}!</h1><p>Rezervarea ta este confirmată.</p>' . $box . '{{admin_note_block}}<p><a class="btn" href="{{status_url}}">Vezi sau anulează rezervarea</a></p><p>Dacă întârzii sau nu mai poți ajunge, anunță-ne la <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>'],
        'reservation_declined' => ['Rezervare refuzată (client)', 'Despre cererea ta de rezervare la FUMURI',
            '<h1>Ne pare rău, {{first_name}}</h1><p>Nu putem onora rezervarea cerută.</p>' . $box . '{{admin_note_block}}<p>Sună-ne la <a href="tel:{{business_phone_raw}}">{{business_phone}}</a> și găsim împreună alt moment.</p>'],
        'admin_new_reservation' => ['Rezervare nouă (restaurant)', 'Rezervare nouă: {{when_short}}, {{guests}} persoane – {{customer_name}}',
            '<h1>Cerere de rezervare</h1>' . $box . '<p><strong>Client:</strong> {{customer_name}}, <a href="tel:{{customer_phone_raw}}">{{customer_phone}}</a>, {{customer_email}}</p>{{notes_block}}<p><a class="btn" href="{{admin_url}}">Deschide în Control Center</a></p>'],
    ];
    foreach ($tpl as $key => [$name, $subject, $body]) {
        $db->run('INSERT IGNORE INTO email_templates (`key`, name, subject, body, variables, is_active, updated_at) VALUES (?,?,?,?,?,1,?)',
            [$key, $name, $subject, $body, 'first_name, customer_name, customer_phone, customer_email, kind_label, when, when_short, guests, notes_block, admin_note_block, status_url, admin_url, business_phone', now()]);
    }
};
