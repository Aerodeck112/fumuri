<?php
/**
 * FUMURI v1.7.0 - vanzarea online a cardurilor cadou si campanii de email catre segmente de clienti.
 * Ambele pornesc dezactivate / goale; sumele cardurilor le stabileste administratorul.
 */
declare(strict_types=1);

use Fumuri\Core\Db;
use Fumuri\Core\Settings;

return static function (Db $db): void {
    $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $db->pdo->exec("CREATE TABLE IF NOT EXISTS gift_orders (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        token CHAR(40) NOT NULL UNIQUE,
        status VARCHAR(12) NOT NULL DEFAULT 'pending',
        amount_cents INT UNSIGNED NOT NULL,
        buyer_name VARCHAR(150) NOT NULL,
        buyer_email VARCHAR(190) NOT NULL,
        recipient_name VARCHAR(150) NULL,
        recipient_email VARCHAR(190) NULL,
        message VARCHAR(400) NULL,
        locale VARCHAR(5) NOT NULL DEFAULT 'ro',
        gift_card_id INT UNSIGNED NULL,
        stripe_session_id VARCHAR(190) NULL,
        stripe_payment_intent VARCHAR(190) NULL,
        livemode TINYINT(1) NOT NULL DEFAULT 0,
        paid_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        KEY idx_go_status (status, created_at),
        KEY idx_go_pi (stripe_payment_intent),
        KEY idx_go_card (gift_card_id)
    ) $opt");
    $db->pdo->exec("CREATE TABLE IF NOT EXISTS email_campaigns (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        subject VARCHAR(200) NOT NULL,
        body MEDIUMTEXT NOT NULL,
        segment VARCHAR(20) NOT NULL DEFAULT 'toti',
        status VARCHAR(12) NOT NULL DEFAULT 'draft',
        total INT UNSIGNED NOT NULL DEFAULT 0,
        sent INT UNSIGNED NOT NULL DEFAULT 0,
        failed INT UNSIGNED NOT NULL DEFAULT 0,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL,
        started_at DATETIME NULL,
        finished_at DATETIME NULL,
        KEY idx_ec_status (status)
    ) $opt");
    $db->pdo->exec("CREATE TABLE IF NOT EXISTS email_campaign_recipients (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        campaign_id INT UNSIGNED NOT NULL,
        customer_id INT UNSIGNED NOT NULL,
        email VARCHAR(190) NOT NULL,
        status VARCHAR(10) NOT NULL DEFAULT 'pending',
        sent_at DATETIME NULL,
        UNIQUE KEY uq_ecr (campaign_id, customer_id),
        KEY idx_ecr_pending (campaign_id, status),
        CONSTRAINT fk_ecr_campaign FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id) ON DELETE CASCADE
    ) $opt");
    foreach ([
        'giftcards.online' => false,
        'giftcards.amounts' => [],
        'giftcards.valid_months' => 12,
        'newsletter.batch' => 30,
    ] as $k => $v) {
        Settings::setDefault($k, $v);
    }
    $card = '<p class="box" style="text-align:center"><span style="font-size:13px;color:#8a8079">Codul cardului</span><br><strong style="font-size:22px;letter-spacing:1px">{{code}}</strong><br>Valoare: <strong>{{amount}}</strong>{{expires_block}}</p>';
    $how = '<p>Cum se folosește: intri în <a href="{{club_url}}">FUMURI Club</a> (cont gratuit, cu adresa de email), scrii codul la „Ai un card cadou?”, iar valoarea intră în portofelul tău și se scade la plata comenzilor.</p>';
    $tpl = [
        ['gift_card_buyer', 'Card cadou: confirmare pentru cumpărător', 'Cardul tău cadou FUMURI de {{amount}}',
            '<h1>Mulțumim, {{buyer_first_name}}!</h1><p>Plata a fost confirmată. Mai jos este cardul cadou.</p>' . $card . $how . '<p><a class="btn" href="{{card_url}}">Vezi și tipărește cardul</a></p>{{recipient_block}}',
            'buyer_first_name, code, amount, expires_block, club_url, card_url, recipient_block'],
        ['gift_card_recipient', 'Card cadou: mesaj pentru destinatar', '{{buyer_name}} ți-a trimis un card cadou FUMURI',
            '<h1>Ai primit un card cadou</h1><p><strong>{{buyer_name}}</strong> ți-a trimis un card cadou FUMURI.</p>{{message_block}}' . $card . $how . '<p><a class="btn" href="{{card_url}}">Vezi cardul</a></p>',
            'buyer_name, message_block, code, amount, expires_block, club_url, card_url'],
    ];
    foreach ($tpl as [$key, $name, $subject, $body, $vars]) {
        $db->run('INSERT IGNORE INTO email_templates (`key`, name, subject, body, variables, is_active, updated_at) VALUES (?,?,?,?,?,1,?)', [$key, $name, $subject, $body, $vars, now()]);
    }
};
