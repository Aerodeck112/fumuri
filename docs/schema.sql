-- FUMURI - structura bazei de date (doar schema, fara date). Generat din migratii.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE `admins` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `name` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'staff',
  `totp_secret` varchar(255) DEFAULT NULL,
  `totp_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `recovery_codes` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `allergens` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `name` varchar(120) NOT NULL,
  `sort` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `entity` varchar(60) DEFAULT NULL,
  `entity_id` varchar(60) DEFAULT NULL,
  `meta` text DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_audit_created` (`created_at`),
  KEY `idx_audit_admin` (`admin_id`),
  KEY `idx_audit_entity` (`entity`,`entity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `backups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `file` varchar(190) NOT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'manual',
  `size_bytes` bigint(20) unsigned NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `campaigns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(120) NOT NULL,
  `name` varchar(150) NOT NULL,
  `theme` varchar(30) NOT NULL DEFAULT 'christmas',
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `show_in_nav` tinyint(1) NOT NULL DEFAULT 1,
  `visible_from` datetime DEFAULT NULL,
  `visible_until` datetime DEFAULT NULL,
  `order_deadline` datetime DEFAULT NULL,
  `pickup_from` date DEFAULT NULL,
  `pickup_until` date DEFAULT NULL,
  `hero_kicker` varchar(150) DEFAULT NULL,
  `hero_title` varchar(255) DEFAULT NULL,
  `hero_subtitle` text DEFAULT NULL,
  `hero_image` varchar(255) DEFAULT NULL,
  `intro_title` varchar(255) DEFAULT NULL,
  `intro_text` text DEFAULT NULL,
  `notice` text DEFAULT NULL,
  `delivery_info` text DEFAULT NULL,
  `faq` mediumtext DEFAULT NULL,
  `gallery` text DEFAULT NULL,
  `min_order_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `seo_title` varchar(190) DEFAULT NULL,
  `seo_description` varchar(320) DEFAULT NULL,
  `sort` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `campaign_products` (
  `campaign_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `sort` int(11) NOT NULL DEFAULT 0,
  `stock_limit` decimal(10,3) DEFAULT NULL,
  `stock_sold` decimal(10,3) NOT NULL DEFAULT 0.000,
  `is_highlight` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`campaign_id`,`product_id`),
  KEY `fk_cp_prod` (`product_id`),
  CONSTRAINT `fk_cp_camp` FOREIGN KEY (`campaign_id`) REFERENCES `campaigns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cp_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(120) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'food',
  `is_orderable` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `seo_title` varchar(190) DEFAULT NULL,
  `seo_description` varchar(320) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `catering_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `token` char(40) NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'new',
  `event_type` varchar(30) NOT NULL DEFAULT 'altul',
  `day` date NOT NULL,
  `guests` smallint(5) unsigned NOT NULL,
  `fulfillment` varchar(10) NOT NULL DEFAULT 'pickup',
  `address` varchar(255) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `company` varchar(150) DEFAULT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `customer_email` varchar(190) NOT NULL,
  `notes` text DEFAULT NULL,
  `items` mediumtext DEFAULT NULL,
  `estimate_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `offer_cents` int(10) unsigned DEFAULT NULL,
  `offer_note` text DEFAULT NULL,
  `offered_at` datetime DEFAULT NULL,
  `answered_at` datetime DEFAULT NULL,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `locale` varchar(5) NOT NULL DEFAULT 'ro',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_cat_status` (`status`,`day`),
  KEY `idx_cat_email` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `content_translations` (
  `entity` varchar(40) NOT NULL,
  `entity_id` int(10) unsigned NOT NULL,
  `locale` varchar(5) NOT NULL,
  `field` varchar(60) NOT NULL,
  `value` mediumtext NOT NULL,
  PRIMARY KEY (`entity`,`entity_id`,`locale`,`field`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'percent',
  `value` int(10) unsigned NOT NULL DEFAULT 0,
  `min_order_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `max_discount_cents` int(10) unsigned DEFAULT NULL,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `usage_limit` int(10) unsigned DEFAULT NULL,
  `usage_per_customer` int(10) unsigned DEFAULT NULL,
  `used_count` int(10) unsigned NOT NULL DEFAULT 0,
  `applies_to` varchar(10) NOT NULL DEFAULT 'all',
  `campaign_id` int(10) unsigned DEFAULT NULL,
  `stackable` tinyint(1) NOT NULL DEFAULT 1,
  `excluded_product_ids` text DEFAULT NULL,
  `excluded_category_ids` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `coupon_redemptions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `coupon_id` int(10) unsigned NOT NULL,
  `order_id` int(10) unsigned NOT NULL,
  `customer_email` varchar(190) NOT NULL,
  `amount_cents` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cr` (`coupon_id`,`order_id`),
  KEY `idx_cr_email` (`coupon_id`,`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `marketing_opt_in` tinyint(1) NOT NULL DEFAULT 0,
  `marketing_opt_in_at` datetime DEFAULT NULL,
  `orders_count` int(10) unsigned NOT NULL DEFAULT 0,
  `total_spent_cents` bigint(20) unsigned NOT NULL DEFAULT 0,
  `last_order_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_campaigns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `subject` varchar(200) NOT NULL,
  `body` mediumtext NOT NULL,
  `segment` varchar(20) NOT NULL DEFAULT 'toti',
  `status` varchar(12) NOT NULL DEFAULT 'draft',
  `total` int(10) unsigned NOT NULL DEFAULT 0,
  `sent` int(10) unsigned NOT NULL DEFAULT 0,
  `failed` int(10) unsigned NOT NULL DEFAULT 0,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  `started_at` datetime DEFAULT NULL,
  `finished_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ec_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_campaign_recipients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `campaign_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `email` varchar(190) NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'pending',
  `sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ecr` (`campaign_id`,`customer_id`),
  KEY `idx_ecr_pending` (`campaign_id`,`status`),
  CONSTRAINT `fk_ecr_campaign` FOREIGN KEY (`campaign_id`) REFERENCES `email_campaigns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `recipient` varchar(190) NOT NULL,
  `subject` varchar(250) NOT NULL,
  `template` varchar(60) DEFAULT NULL,
  `status` varchar(12) NOT NULL,
  `error` varchar(500) DEFAULT NULL,
  `order_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_el_created` (`created_at`),
  KEY `idx_el_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `email_templates` (
  `key` varchar(60) NOT NULL,
  `name` varchar(150) NOT NULL,
  `subject` varchar(250) NOT NULL,
  `body` mediumtext NOT NULL,
  `variables` varchar(500) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gift_cards` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(24) NOT NULL,
  `amount_cents` int(10) unsigned NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'active',
  `note` varchar(255) DEFAULT NULL,
  `expires_at` date DEFAULT NULL,
  `redeemed_by` int(10) unsigned DEFAULT NULL,
  `redeemed_at` datetime DEFAULT NULL,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `gift_orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `token` char(40) NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'pending',
  `amount_cents` int(10) unsigned NOT NULL,
  `buyer_name` varchar(150) NOT NULL,
  `buyer_email` varchar(190) NOT NULL,
  `recipient_name` varchar(150) DEFAULT NULL,
  `recipient_email` varchar(190) DEFAULT NULL,
  `message` varchar(400) DEFAULT NULL,
  `locale` varchar(5) NOT NULL DEFAULT 'ro',
  `gift_card_id` int(10) unsigned DEFAULT NULL,
  `stripe_session_id` varchar(190) DEFAULT NULL,
  `stripe_payment_intent` varchar(190) DEFAULT NULL,
  `livemode` tinyint(1) NOT NULL DEFAULT 0,
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_go_status` (`status`,`created_at`),
  KEY `idx_go_pi` (`stripe_payment_intent`),
  KEY `idx_go_card` (`gift_card_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `loyalty_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `points` int(11) NOT NULL DEFAULT 0,
  `lifetime_points` int(11) NOT NULL DEFAULT 0,
  `wallet_cents` int(11) NOT NULL DEFAULT 0,
  `tier` varchar(30) NOT NULL DEFAULT 'base',
  `referral_code` varchar(20) DEFAULT NULL,
  `referred_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `login_token_hash` char(64) DEFAULT NULL,
  `login_token_expires` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `customer_id` (`customer_id`),
  UNIQUE KEY `referral_code` (`referral_code`),
  UNIQUE KEY `uq_la_token` (`login_token_hash`),
  CONSTRAINT `fk_la_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `loyalty_rewards` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `points_cost` int(10) unsigned NOT NULL,
  `value_cents` int(10) unsigned NOT NULL,
  `min_order_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `loyalty_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `account_id` int(10) unsigned NOT NULL,
  `order_id` int(10) unsigned DEFAULT NULL,
  `kind` varchar(20) NOT NULL,
  `points` int(11) NOT NULL DEFAULT 0,
  `wallet_cents` int(11) NOT NULL DEFAULT 0,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lt_acc` (`account_id`),
  KEY `idx_lt_order` (`order_id`,`kind`),
  CONSTRAINT `fk_lt_acc` FOREIGN KEY (`account_id`) REFERENCES `loyalty_accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `media` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `path` varchar(255) NOT NULL,
  `mime` varchar(60) NOT NULL,
  `width` int(10) unsigned NOT NULL DEFAULT 0,
  `height` int(10) unsigned NOT NULL DEFAULT 0,
  `size_bytes` int(10) unsigned NOT NULL DEFAULT 0,
  `alt` varchar(255) DEFAULT NULL,
  `folder` varchar(60) NOT NULL DEFAULT 'media',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `path` (`path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `version` varchar(20) NOT NULL,
  `name` varchar(190) NOT NULL,
  `applied_at` datetime NOT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `options` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_id` int(10) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `price_cents` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_opt_group` (`group_id`),
  CONSTRAINT `fk_opt_group` FOREIGN KEY (`group_id`) REFERENCES `option_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `option_groups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `selection` varchar(10) NOT NULL DEFAULT 'multi',
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `max_choices` tinyint(3) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(20) NOT NULL,
  `token` char(40) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `payment_status` varchar(20) NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(20) NOT NULL,
  `payment_mode` varchar(10) NOT NULL DEFAULT 'full',
  `fulfillment` varchar(10) NOT NULL DEFAULT 'pickup',
  `slot_id` int(10) unsigned DEFAULT NULL,
  `pickup_day` date NOT NULL,
  `slot_start` time DEFAULT NULL,
  `slot_end` time DEFAULT NULL,
  `customer_id` int(10) unsigned DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_email` varchar(190) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `delivery_address` varchar(255) DEFAULT NULL,
  `delivery_city` varchar(100) DEFAULT NULL,
  `delivery_notes` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `internal_notes` text DEFAULT NULL,
  `subtotal_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `discount_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `delivery_fee_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `total_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `due_now_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `paid_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `wallet_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `club_account_id` int(10) unsigned DEFAULT NULL,
  `discounts` text DEFAULT NULL,
  `coupon_id` int(10) unsigned DEFAULT NULL,
  `coupon_code` varchar(40) DEFAULT NULL,
  `capacity_units` decimal(9,2) NOT NULL DEFAULT 0.00,
  `holds_capacity` tinyint(1) NOT NULL DEFAULT 1,
  `hold_expires_at` datetime DEFAULT NULL,
  `campaign_id` int(10) unsigned DEFAULT NULL,
  `locale` varchar(5) NOT NULL DEFAULT 'ro',
  `currency` char(3) NOT NULL DEFAULT 'RON',
  `stripe_session_id` varchar(190) DEFAULT NULL,
  `stripe_payment_intent` varchar(190) DEFAULT NULL,
  `terms_accepted_at` datetime DEFAULT NULL,
  `marketing_opt_in` tinyint(1) NOT NULL DEFAULT 0,
  `analytics_tracked_at` datetime DEFAULT NULL,
  `confirmation_sent_at` datetime DEFAULT NULL,
  `reminder_sent_at` datetime DEFAULT NULL,
  `review_sent_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `number` (`number`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_ord_day` (`pickup_day`,`status`),
  KEY `idx_ord_status` (`status`,`created_at`),
  KEY `idx_ord_hold` (`status`,`hold_expires_at`),
  KEY `idx_ord_email` (`customer_email`),
  KEY `idx_ord_stripe` (`stripe_session_id`),
  KEY `idx_ord_created` (`created_at`),
  KEY `idx_orders_club` (`club_account_id`),
  KEY `idx_ord_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_days` (
  `day` date NOT NULL,
  `is_blocked` tinyint(1) NOT NULL DEFAULT 0,
  `capacity_units` decimal(9,2) DEFAULT NULL,
  `reserved_units` decimal(9,2) NOT NULL DEFAULT 0.00,
  `note` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `from_status` varchar(20) DEFAULT NULL,
  `to_status` varchar(20) NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_oh_order` (`order_id`),
  CONSTRAINT `fk_oh_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned DEFAULT NULL,
  `campaign_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(190) NOT NULL,
  `sku` varchar(60) DEFAULT NULL,
  `unit_type` varchar(20) NOT NULL DEFAULT 'bucata',
  `unit_label` varchar(60) DEFAULT NULL,
  `weight_grams` int(10) unsigned DEFAULT NULL,
  `qty` decimal(9,3) NOT NULL,
  `unit_price_cents` int(10) unsigned NOT NULL,
  `options` text DEFAULT NULL,
  `options_cents` int(11) NOT NULL DEFAULT 0,
  `line_total_cents` int(10) unsigned NOT NULL,
  `capacity_units` decimal(9,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_oi_order` (`order_id`),
  KEY `idx_oi_prod` (`product_id`),
  CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(150) NOT NULL,
  `title` varchar(190) NOT NULL,
  `body` mediumtext DEFAULT NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'page',
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `needs_review` tinyint(1) NOT NULL DEFAULT 0,
  `show_in_footer` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(11) NOT NULL DEFAULT 0,
  `seo_title` varchar(190) DEFAULT NULL,
  `seo_description` varchar(320) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `provider` varchar(20) NOT NULL,
  `provider_ref` varchar(190) DEFAULT NULL,
  `kind` varchar(12) NOT NULL DEFAULT 'charge',
  `amount_cents` int(11) NOT NULL,
  `status` varchar(20) NOT NULL,
  `livemode` tinyint(1) NOT NULL DEFAULT 0,
  `note` varchar(500) DEFAULT NULL,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pay_ref` (`provider`,`provider_ref`,`kind`),
  KEY `idx_pay_order` (`order_id`),
  CONSTRAINT `fk_pay_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned DEFAULT NULL,
  `slug` varchar(160) NOT NULL,
  `sku` varchar(60) DEFAULT NULL,
  `name` varchar(190) NOT NULL,
  `short_description` varchar(500) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ingredients` text DEFAULT NULL,
  `allergens_note` varchar(500) DEFAULT NULL,
  `allergens_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `unit_type` varchar(20) NOT NULL DEFAULT 'bucata',
  `unit_label` varchar(60) DEFAULT NULL,
  `weight_grams` int(10) unsigned DEFAULT NULL,
  `volume_ml` int(10) unsigned DEFAULT NULL,
  `serves_min` tinyint(3) unsigned DEFAULT NULL,
  `serves_max` tinyint(3) unsigned DEFAULT NULL,
  `price_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `compare_price_cents` int(10) unsigned DEFAULT NULL,
  `vat_rate` decimal(5,2) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `gallery` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `is_orderable` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_extra` tinyint(1) NOT NULL DEFAULT 0,
  `is_catering` tinyint(1) NOT NULL DEFAULT 0,
  `exclude_from_promotions` tinyint(1) NOT NULL DEFAULT 0,
  `stock_mode` varchar(12) NOT NULL DEFAULT 'none',
  `stock_qty` decimal(10,3) NOT NULL DEFAULT 0.000,
  `min_qty` decimal(9,3) NOT NULL DEFAULT 1.000,
  `max_qty` decimal(9,3) DEFAULT NULL,
  `qty_step` decimal(9,3) NOT NULL DEFAULT 1.000,
  `capacity_units` decimal(7,2) NOT NULL DEFAULT 1.00,
  `lead_time_hours` smallint(5) unsigned NOT NULL DEFAULT 0,
  `needs_review` tinyint(1) NOT NULL DEFAULT 0,
  `review_note` varchar(500) DEFAULT NULL,
  `sort` int(11) NOT NULL DEFAULT 0,
  `seo_title` varchar(190) DEFAULT NULL,
  `seo_description` varchar(320) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_prod_cat` (`category_id`,`is_active`,`sort`),
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_allergens` (
  `product_id` int(10) unsigned NOT NULL,
  `allergen_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`product_id`,`allergen_id`),
  KEY `fk_pa_all` (`allergen_id`),
  CONSTRAINT `fk_pa_all` FOREIGN KEY (`allergen_id`) REFERENCES `allergens` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_option_groups` (
  `product_id` int(10) unsigned NOT NULL,
  `group_id` int(10) unsigned NOT NULL,
  `sort` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`product_id`,`group_id`),
  KEY `fk_pog_group` (`group_id`),
  CONSTRAINT `fk_pog_group` FOREIGN KEY (`group_id`) REFERENCES `option_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pog_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `promotions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(150) NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'percent',
  `value` int(10) unsigned NOT NULL DEFAULT 0,
  `applies_to` varchar(10) NOT NULL DEFAULT 'all',
  `min_order_cents` int(10) unsigned NOT NULL DEFAULT 0,
  `max_discount_cents` int(10) unsigned DEFAULT NULL,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `stackable` tinyint(1) NOT NULL DEFAULT 1,
  `campaign_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `sort` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rate_limits` (
  `key` char(64) NOT NULL,
  `hits` int(10) unsigned NOT NULL DEFAULT 0,
  `expires_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`key`),
  KEY `idx_rl_exp` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reservations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `token` char(40) NOT NULL,
  `kind` varchar(10) NOT NULL DEFAULT 'table',
  `event_type` varchar(30) DEFAULT NULL,
  `day` date NOT NULL,
  `time` time NOT NULL,
  `guests` smallint(5) unsigned NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'new',
  `customer_name` varchar(150) NOT NULL,
  `customer_phone` varchar(30) NOT NULL,
  `customer_email` varchar(190) NOT NULL,
  `notes` text DEFAULT NULL,
  `admin_note` varchar(500) DEFAULT NULL,
  `locale` varchar(5) NOT NULL DEFAULT 'ro',
  `admin_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `idx_res_day` (`day`,`time`),
  KEY `idx_res_status` (`status`,`day`),
  KEY `idx_res_email` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `key` varchar(120) NOT NULL,
  `value` mediumtext DEFAULT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `slots` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `day` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `capacity_orders` smallint(5) unsigned NOT NULL DEFAULT 10,
  `capacity_units` decimal(9,2) DEFAULT NULL,
  `reserved_orders` smallint(5) unsigned NOT NULL DEFAULT 0,
  `reserved_units` decimal(9,2) NOT NULL DEFAULT 0.00,
  `fulfillment` varchar(10) NOT NULL DEFAULT 'both',
  `is_blocked` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slot` (`day`,`start_time`,`end_time`),
  KEY `idx_slot_day` (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `slot_templates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `weekday` tinyint(3) unsigned NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `capacity_orders` smallint(5) unsigned NOT NULL DEFAULT 10,
  `capacity_units` decimal(9,2) DEFAULT NULL,
  `fulfillment` varchar(10) NOT NULL DEFAULT 'both',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_st_day` (`weekday`,`start_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ui_translations` (
  `locale` varchar(5) NOT NULL,
  `key` varchar(150) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`locale`,`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `update_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `from_version` varchar(20) NOT NULL,
  `to_version` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL,
  `log` mediumtext DEFAULT NULL,
  `admin_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `webhook_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `provider` varchar(20) NOT NULL,
  `event_id` varchar(190) NOT NULL,
  `type` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'received',
  `message` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `processed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wh` (`provider`,`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
