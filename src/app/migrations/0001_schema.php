<?php
/**
 * FUMURI v1.0.0 - structura initiala a bazei de date.
 * Sumele sunt pastrate in bani (INT), cantitatile in DECIMAL(9,3) (permite vanzare la kg).
 */
declare(strict_types=1);

use Fumuri\Core\Db;

return static function (Db $db): void {
    $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $sql = [];

    $sql[] = "CREATE TABLE IF NOT EXISTS settings (
        `key` VARCHAR(120) NOT NULL PRIMARY KEY,
        `value` MEDIUMTEXT NULL,
        updated_at DATETIME NOT NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS admins (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(190) NOT NULL UNIQUE,
        name VARCHAR(120) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(20) NOT NULL DEFAULT 'staff',
        totp_secret VARCHAR(255) NULL,
        totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
        recovery_codes TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        locked_until DATETIME NULL,
        last_login_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS audit_log (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        admin_id INT UNSIGNED NULL,
        action VARCHAR(80) NOT NULL,
        entity VARCHAR(60) NULL,
        entity_id VARCHAR(60) NULL,
        meta TEXT NULL,
        ip VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        KEY idx_audit_created (created_at),
        KEY idx_audit_admin (admin_id),
        KEY idx_audit_entity (entity, entity_id)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS rate_limits (
        `key` CHAR(64) NOT NULL PRIMARY KEY,
        hits INT UNSIGNED NOT NULL DEFAULT 0,
        expires_at INT UNSIGNED NOT NULL,
        KEY idx_rl_exp (expires_at)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS ui_translations (
        locale VARCHAR(5) NOT NULL,
        `key` VARCHAR(150) NOT NULL,
        `value` TEXT NOT NULL,
        PRIMARY KEY (locale, `key`)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS content_translations (
        entity VARCHAR(40) NOT NULL,
        entity_id INT UNSIGNED NOT NULL,
        locale VARCHAR(5) NOT NULL,
        field VARCHAR(60) NOT NULL,
        `value` MEDIUMTEXT NOT NULL,
        PRIMARY KEY (entity, entity_id, locale, field)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS media (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        path VARCHAR(255) NOT NULL UNIQUE,
        mime VARCHAR(60) NOT NULL,
        width INT UNSIGNED NOT NULL DEFAULT 0,
        height INT UNSIGNED NOT NULL DEFAULT 0,
        size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
        alt VARCHAR(255) NULL,
        folder VARCHAR(60) NOT NULL DEFAULT 'media',
        created_at DATETIME NOT NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS categories (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(120) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        description TEXT NULL,
        note VARCHAR(255) NULL,
        kind VARCHAR(20) NOT NULL DEFAULT 'food',
        is_orderable TINYINT(1) NOT NULL DEFAULT 1,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0,
        seo_title VARCHAR(190) NULL,
        seo_description VARCHAR(320) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS allergens (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(30) NOT NULL UNIQUE,
        name VARCHAR(120) NOT NULL,
        sort INT NOT NULL DEFAULT 0
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS products (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        category_id INT UNSIGNED NULL,
        slug VARCHAR(160) NOT NULL UNIQUE,
        sku VARCHAR(60) NULL,
        name VARCHAR(190) NOT NULL,
        short_description VARCHAR(500) NULL,
        description TEXT NULL,
        ingredients TEXT NULL,
        allergens_note VARCHAR(500) NULL,
        allergens_confirmed TINYINT(1) NOT NULL DEFAULT 0,
        unit_type VARCHAR(20) NOT NULL DEFAULT 'bucata',
        unit_label VARCHAR(60) NULL,
        weight_grams INT UNSIGNED NULL,
        volume_ml INT UNSIGNED NULL,
        serves_min TINYINT UNSIGNED NULL,
        serves_max TINYINT UNSIGNED NULL,
        price_cents INT UNSIGNED NOT NULL DEFAULT 0,
        compare_price_cents INT UNSIGNED NULL,
        vat_rate DECIMAL(5,2) NULL,
        image VARCHAR(255) NULL,
        gallery TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        is_orderable TINYINT(1) NOT NULL DEFAULT 1,
        is_featured TINYINT(1) NOT NULL DEFAULT 0,
        is_extra TINYINT(1) NOT NULL DEFAULT 0,
        exclude_from_promotions TINYINT(1) NOT NULL DEFAULT 0,
        stock_mode VARCHAR(12) NOT NULL DEFAULT 'none',
        stock_qty DECIMAL(10,3) NOT NULL DEFAULT 0,
        min_qty DECIMAL(9,3) NOT NULL DEFAULT 1,
        max_qty DECIMAL(9,3) NULL,
        qty_step DECIMAL(9,3) NOT NULL DEFAULT 1,
        capacity_units DECIMAL(7,2) NOT NULL DEFAULT 1,
        lead_time_hours SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        needs_review TINYINT(1) NOT NULL DEFAULT 0,
        review_note VARCHAR(500) NULL,
        sort INT NOT NULL DEFAULT 0,
        seo_title VARCHAR(190) NULL,
        seo_description VARCHAR(320) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL,
        KEY idx_prod_cat (category_id, is_active, sort),
        CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS product_allergens (
        product_id INT UNSIGNED NOT NULL,
        allergen_id INT UNSIGNED NOT NULL,
        PRIMARY KEY (product_id, allergen_id),
        CONSTRAINT fk_pa_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        CONSTRAINT fk_pa_all FOREIGN KEY (allergen_id) REFERENCES allergens(id) ON DELETE CASCADE
    ) $opt";

    // Optiuni suplimentare per produs (ex. "+ cartofi prajiti", tip de sos).
    $sql[] = "CREATE TABLE IF NOT EXISTS option_groups (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        selection VARCHAR(10) NOT NULL DEFAULT 'multi',
        is_required TINYINT(1) NOT NULL DEFAULT 0,
        max_choices TINYINT UNSIGNED NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS options (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        group_id INT UNSIGNED NOT NULL,
        name VARCHAR(150) NOT NULL,
        price_cents INT NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0,
        CONSTRAINT fk_opt_group FOREIGN KEY (group_id) REFERENCES option_groups(id) ON DELETE CASCADE
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS product_option_groups (
        product_id INT UNSIGNED NOT NULL,
        group_id INT UNSIGNED NOT NULL,
        sort INT NOT NULL DEFAULT 0,
        PRIMARY KEY (product_id, group_id),
        CONSTRAINT fk_pog_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
        CONSTRAINT fk_pog_group FOREIGN KEY (group_id) REFERENCES option_groups(id) ON DELETE CASCADE
    ) $opt";

    // Campanii sezoniere (Craciun, Revelion...) - activabile din administrare.
    $sql[] = "CREATE TABLE IF NOT EXISTS campaigns (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(120) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        theme VARCHAR(30) NOT NULL DEFAULT 'christmas',
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        show_in_nav TINYINT(1) NOT NULL DEFAULT 1,
        visible_from DATETIME NULL,
        visible_until DATETIME NULL,
        order_deadline DATETIME NULL,
        pickup_from DATE NULL,
        pickup_until DATE NULL,
        hero_kicker VARCHAR(150) NULL,
        hero_title VARCHAR(255) NULL,
        hero_subtitle TEXT NULL,
        hero_image VARCHAR(255) NULL,
        intro_title VARCHAR(255) NULL,
        intro_text TEXT NULL,
        notice TEXT NULL,
        delivery_info TEXT NULL,
        faq MEDIUMTEXT NULL,
        gallery TEXT NULL,
        min_order_cents INT UNSIGNED NOT NULL DEFAULT 0,
        seo_title VARCHAR(190) NULL,
        seo_description VARCHAR(320) NULL,
        sort INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS campaign_products (
        campaign_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NOT NULL,
        sort INT NOT NULL DEFAULT 0,
        stock_limit DECIMAL(10,3) NULL,
        stock_sold DECIMAL(10,3) NOT NULL DEFAULT 0,
        is_highlight TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (campaign_id, product_id),
        CONSTRAINT fk_cp_camp FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
        CONSTRAINT fk_cp_prod FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    ) $opt";

    // Program saptamanal al intervalelor de ridicare/livrare (sablon).
    $sql[] = "CREATE TABLE IF NOT EXISTS slot_templates (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        weekday TINYINT UNSIGNED NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        capacity_orders SMALLINT UNSIGNED NOT NULL DEFAULT 10,
        capacity_units DECIMAL(9,2) NULL,
        fulfillment VARCHAR(10) NOT NULL DEFAULT 'both',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        KEY idx_st_day (weekday, start_time)
    ) $opt";

    // Zile: capacitate totala de productie si blocari manuale.
    $sql[] = "CREATE TABLE IF NOT EXISTS order_days (
        day DATE NOT NULL PRIMARY KEY,
        is_blocked TINYINT(1) NOT NULL DEFAULT 0,
        capacity_units DECIMAL(9,2) NULL,
        reserved_units DECIMAL(9,2) NOT NULL DEFAULT 0,
        note VARCHAR(255) NULL
    ) $opt";

    // Intervale concrete, cu contoare de rezervare (blocate cu FOR UPDATE la comanda).
    $sql[] = "CREATE TABLE IF NOT EXISTS slots (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        day DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        capacity_orders SMALLINT UNSIGNED NOT NULL DEFAULT 10,
        capacity_units DECIMAL(9,2) NULL,
        reserved_orders SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        reserved_units DECIMAL(9,2) NOT NULL DEFAULT 0,
        fulfillment VARCHAR(10) NOT NULL DEFAULT 'both',
        is_blocked TINYINT(1) NOT NULL DEFAULT 0,
        UNIQUE KEY uq_slot (day, start_time, end_time),
        KEY idx_slot_day (day)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS customers (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(190) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        phone VARCHAR(30) NULL,
        marketing_opt_in TINYINT(1) NOT NULL DEFAULT 0,
        marketing_opt_in_at DATETIME NULL,
        orders_count INT UNSIGNED NOT NULL DEFAULT 0,
        total_spent_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
        last_order_at DATETIME NULL,
        notes TEXT NULL,
        created_at DATETIME NOT NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS coupons (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(40) NOT NULL UNIQUE,
        description VARCHAR(255) NULL,
        type VARCHAR(10) NOT NULL DEFAULT 'percent',
        value INT UNSIGNED NOT NULL DEFAULT 0,
        min_order_cents INT UNSIGNED NOT NULL DEFAULT 0,
        max_discount_cents INT UNSIGNED NULL,
        starts_at DATETIME NULL,
        ends_at DATETIME NULL,
        usage_limit INT UNSIGNED NULL,
        usage_per_customer INT UNSIGNED NULL,
        used_count INT UNSIGNED NOT NULL DEFAULT 0,
        applies_to VARCHAR(10) NOT NULL DEFAULT 'all',
        campaign_id INT UNSIGNED NULL,
        stackable TINYINT(1) NOT NULL DEFAULT 1,
        excluded_product_ids TEXT NULL,
        excluded_category_ids TEXT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL
    ) $opt";

    // Promotii automate (ex. reducere la ridicare personala).
    $sql[] = "CREATE TABLE IF NOT EXISTS promotions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(40) NOT NULL UNIQUE,
        name VARCHAR(150) NOT NULL,
        type VARCHAR(10) NOT NULL DEFAULT 'percent',
        value INT UNSIGNED NOT NULL DEFAULT 0,
        applies_to VARCHAR(10) NOT NULL DEFAULT 'all',
        min_order_cents INT UNSIGNED NOT NULL DEFAULT 0,
        max_discount_cents INT UNSIGNED NULL,
        starts_at DATETIME NULL,
        ends_at DATETIME NULL,
        stackable TINYINT(1) NOT NULL DEFAULT 1,
        campaign_id INT UNSIGNED NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 0,
        sort INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS orders (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        number VARCHAR(20) NOT NULL UNIQUE,
        token CHAR(40) NOT NULL UNIQUE,
        status VARCHAR(20) NOT NULL DEFAULT 'new',
        payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
        payment_method VARCHAR(20) NOT NULL,
        payment_mode VARCHAR(10) NOT NULL DEFAULT 'full',
        fulfillment VARCHAR(10) NOT NULL DEFAULT 'pickup',
        slot_id INT UNSIGNED NULL,
        pickup_day DATE NOT NULL,
        slot_start TIME NULL,
        slot_end TIME NULL,
        customer_id INT UNSIGNED NULL,
        customer_name VARCHAR(150) NOT NULL,
        customer_email VARCHAR(190) NOT NULL,
        customer_phone VARCHAR(30) NOT NULL,
        delivery_address VARCHAR(255) NULL,
        delivery_city VARCHAR(100) NULL,
        delivery_notes VARCHAR(255) NULL,
        notes TEXT NULL,
        internal_notes TEXT NULL,
        subtotal_cents INT UNSIGNED NOT NULL DEFAULT 0,
        discount_cents INT UNSIGNED NOT NULL DEFAULT 0,
        delivery_fee_cents INT UNSIGNED NOT NULL DEFAULT 0,
        total_cents INT UNSIGNED NOT NULL DEFAULT 0,
        due_now_cents INT UNSIGNED NOT NULL DEFAULT 0,
        paid_cents INT UNSIGNED NOT NULL DEFAULT 0,
        discounts TEXT NULL,
        coupon_id INT UNSIGNED NULL,
        coupon_code VARCHAR(40) NULL,
        capacity_units DECIMAL(9,2) NOT NULL DEFAULT 0,
        holds_capacity TINYINT(1) NOT NULL DEFAULT 1,
        hold_expires_at DATETIME NULL,
        campaign_id INT UNSIGNED NULL,
        locale VARCHAR(5) NOT NULL DEFAULT 'ro',
        currency CHAR(3) NOT NULL DEFAULT 'RON',
        stripe_session_id VARCHAR(190) NULL,
        stripe_payment_intent VARCHAR(190) NULL,
        terms_accepted_at DATETIME NULL,
        marketing_opt_in TINYINT(1) NOT NULL DEFAULT 0,
        analytics_tracked_at DATETIME NULL,
        confirmation_sent_at DATETIME NULL,
        paid_at DATETIME NULL,
        completed_at DATETIME NULL,
        cancelled_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL,
        KEY idx_ord_day (pickup_day, status),
        KEY idx_ord_status (status, created_at),
        KEY idx_ord_hold (status, hold_expires_at),
        KEY idx_ord_email (customer_email),
        KEY idx_ord_stripe (stripe_session_id),
        KEY idx_ord_created (created_at)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS order_items (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        order_id INT UNSIGNED NOT NULL,
        product_id INT UNSIGNED NULL,
        campaign_id INT UNSIGNED NULL,
        name VARCHAR(190) NOT NULL,
        sku VARCHAR(60) NULL,
        unit_type VARCHAR(20) NOT NULL DEFAULT 'bucata',
        unit_label VARCHAR(60) NULL,
        weight_grams INT UNSIGNED NULL,
        qty DECIMAL(9,3) NOT NULL,
        unit_price_cents INT UNSIGNED NOT NULL,
        options TEXT NULL,
        options_cents INT NOT NULL DEFAULT 0,
        line_total_cents INT UNSIGNED NOT NULL,
        capacity_units DECIMAL(9,2) NOT NULL DEFAULT 0,
        KEY idx_oi_order (order_id),
        KEY idx_oi_prod (product_id),
        CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS order_history (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        order_id INT UNSIGNED NOT NULL,
        from_status VARCHAR(20) NULL,
        to_status VARCHAR(20) NOT NULL,
        note VARCHAR(500) NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        KEY idx_oh_order (order_id),
        CONSTRAINT fk_oh_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS payments (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        order_id INT UNSIGNED NOT NULL,
        provider VARCHAR(20) NOT NULL,
        provider_ref VARCHAR(190) NULL,
        kind VARCHAR(12) NOT NULL DEFAULT 'charge',
        amount_cents INT NOT NULL,
        status VARCHAR(20) NOT NULL,
        livemode TINYINT(1) NOT NULL DEFAULT 0,
        note VARCHAR(500) NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_pay_ref (provider, provider_ref, kind),
        KEY idx_pay_order (order_id),
        CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
    ) $opt";

    // Evenimente webhook procesate (idempotenta).
    $sql[] = "CREATE TABLE IF NOT EXISTS webhook_events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        provider VARCHAR(20) NOT NULL,
        event_id VARCHAR(190) NOT NULL,
        type VARCHAR(100) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'received',
        message VARCHAR(500) NULL,
        created_at DATETIME NOT NULL,
        processed_at DATETIME NULL,
        UNIQUE KEY uq_wh (provider, event_id)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS coupon_redemptions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        coupon_id INT UNSIGNED NOT NULL,
        order_id INT UNSIGNED NOT NULL,
        customer_email VARCHAR(190) NOT NULL,
        amount_cents INT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL,
        UNIQUE KEY uq_cr (coupon_id, order_id),
        KEY idx_cr_email (coupon_id, customer_email)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS pages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(150) NOT NULL UNIQUE,
        title VARCHAR(190) NOT NULL,
        body MEDIUMTEXT NULL,
        kind VARCHAR(20) NOT NULL DEFAULT 'page',
        is_published TINYINT(1) NOT NULL DEFAULT 1,
        needs_review TINYINT(1) NOT NULL DEFAULT 0,
        show_in_footer TINYINT(1) NOT NULL DEFAULT 1,
        sort INT NOT NULL DEFAULT 0,
        seo_title VARCHAR(190) NULL,
        seo_description VARCHAR(320) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS email_templates (
        `key` VARCHAR(60) NOT NULL PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        subject VARCHAR(250) NOT NULL,
        body MEDIUMTEXT NOT NULL,
        variables VARCHAR(500) NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        updated_at DATETIME NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS email_log (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        recipient VARCHAR(190) NOT NULL,
        subject VARCHAR(250) NOT NULL,
        template VARCHAR(60) NULL,
        status VARCHAR(12) NOT NULL,
        error VARCHAR(500) NULL,
        order_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        KEY idx_el_created (created_at),
        KEY idx_el_order (order_id)
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS backups (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        file VARCHAR(190) NOT NULL,
        kind VARCHAR(20) NOT NULL DEFAULT 'manual',
        size_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
        note VARCHAR(255) NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS update_log (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        from_version VARCHAR(20) NOT NULL,
        to_version VARCHAR(20) NOT NULL,
        status VARCHAR(20) NOT NULL,
        log MEDIUMTEXT NULL,
        admin_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL
    ) $opt";

    // --- Pregatire pentru FUMURI Club (fidelizare) - inactiv in v1.0 ---
    $sql[] = "CREATE TABLE IF NOT EXISTS loyalty_accounts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        customer_id INT UNSIGNED NOT NULL UNIQUE,
        points INT NOT NULL DEFAULT 0,
        wallet_cents INT NOT NULL DEFAULT 0,
        tier VARCHAR(30) NOT NULL DEFAULT 'base',
        referral_code VARCHAR(20) NULL UNIQUE,
        referred_by INT UNSIGNED NULL,
        created_at DATETIME NOT NULL,
        CONSTRAINT fk_la_cust FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
    ) $opt";

    $sql[] = "CREATE TABLE IF NOT EXISTS loyalty_transactions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        account_id INT UNSIGNED NOT NULL,
        order_id INT UNSIGNED NULL,
        kind VARCHAR(20) NOT NULL,
        points INT NOT NULL DEFAULT 0,
        wallet_cents INT NOT NULL DEFAULT 0,
        note VARCHAR(255) NULL,
        created_at DATETIME NOT NULL,
        KEY idx_lt_acc (account_id),
        CONSTRAINT fk_lt_acc FOREIGN KEY (account_id) REFERENCES loyalty_accounts(id) ON DELETE CASCADE
    ) $opt";

    foreach ($sql as $q) {
        $db->pdo->exec($q);
    }
};
