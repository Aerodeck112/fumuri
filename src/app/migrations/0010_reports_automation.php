<?php
/**
 * FUMURI v1.6.0 - rapoarte, fisa clientului si emailuri automate (reamintirea ridicarii, cererea de recenzie).
 * Emailurile automate pornesc dezactivate; le activeaza administratorul.
 */
declare(strict_types=1);

use Fumuri\Core\Db;
use Fumuri\Core\Settings;

return static function (Db $db): void {
    $has = static fn(string $t, string $c): bool => (bool)$db->val('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [$t, $c]);
    if (!$has('orders', 'reminder_sent_at')) {
        $db->pdo->exec('ALTER TABLE orders ADD COLUMN reminder_sent_at DATETIME NULL AFTER confirmation_sent_at, ADD COLUMN review_sent_at DATETIME NULL AFTER reminder_sent_at');
    }
    $idx = static fn(string $t, string $i): bool => (bool)$db->val('SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1', [$t, $i]);
    if (!$idx('orders', 'idx_ord_created')) {
        $db->pdo->exec('ALTER TABLE orders ADD KEY idx_ord_created (created_at)');
    }
    if (!$idx('orders', 'idx_ord_customer')) {
        $db->pdo->exec('ALTER TABLE orders ADD KEY idx_ord_customer (customer_id)');
    }
    foreach ([
        'automation.reminder_enabled' => false,
        'automation.reminder_hour' => 17,
        'automation.review_enabled' => false,
        'automation.review_delay_hours' => 24,
        'business.review_url' => '',
    ] as $k => $v) {
        Settings::setDefault($k, $v);
    }
    $tpl = [
        ['order_reminder', 'Reamintire: comanda se ridică mâine (client)', 'Mâine ridici comanda {{order_number}}',
            '<h1>{{customer_first_name}}, ne vedem mâine!</h1><p>Comanda ta <strong>{{order_number}}</strong> va fi gata pentru:</p><p class="box"><strong>{{pickup_when}}</strong><br>{{fulfillment_label}}{{address_block}}</p>{{items_table}}{{totals_table}}<p>{{payment_info}}</p><p><a class="btn" href="{{order_url}}">Vezi comanda</a></p><p>Dacă intervine ceva, sună-ne la <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
            'order_number, customer_first_name, pickup_when, fulfillment_label, address_block, items_table, totals_table, payment_info, order_url, business_phone'],
        ['order_review', 'Cerere de recenzie după comandă (client, doar cu acord de marketing)', 'Cum a fost, {{customer_first_name}}?',
            '<h1>Cum a fost?</h1><p>Sperăm că ți-a plăcut comanda <strong>{{order_number}}</strong>. Dacă ai două minute, spune-ne părerea ta: ne ajută pe noi și pe cei care ne caută.</p><p><a class="btn" href="{{review_url}}">Scrie o recenzie</a></p><p>Mulțumim că ai ales FUMURI.</p><p style="font-size:13px;color:#8a8079">Primești acest mesaj pentru că ai acceptat să primești comunicări de la noi. <a href="{{unsubscribe_url}}">Nu mai vreau astfel de mesaje</a>.</p>',
            'order_number, customer_first_name, review_url, unsubscribe_url'],
    ];
    foreach ($tpl as [$key, $name, $subject, $body, $vars]) {
        $db->run('INSERT IGNORE INTO email_templates (`key`, name, subject, body, variables, is_active, updated_at) VALUES (?,?,?,?,?,1,?)', [$key, $name, $subject, $body, $vars, now()]);
    }
};
