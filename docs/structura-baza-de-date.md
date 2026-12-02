# Structura bazei de date FUMURI

Generat automat din baza de date (`php tools/gen-docs.php db`). Motor: InnoDB, set de caractere utf8mb4.

Convenții: sumele sunt în **bani** (1 leu = 100), cantitățile sunt `DECIMAL(9,3)` (permit vânzarea la kg), datele sunt în ora României.
Schema se creează și se actualizează exclusiv prin migrații versionate (`src/app/migrations/NNNN_nume.php`).

## Tabele (43)

| Tabel | Rol |
|---|---|
| [`admins`](#admins) | Utilizatorii Control Center: rol, parolă (hash), autentificare în doi pași (secret TOTP criptat, coduri de recuperare hash-uite). |
| [`allergens`](#allergens) | Cei 14 alergeni din Regulamentul (UE) 1169/2011. |
| [`audit_log`](#audit_log) | Jurnal de audit: cine, ce acțiune, asupra cărei entități, de la ce IP. |
| [`backups`](#backups) | Evidența arhivelor de backup din storage/backups. |
| [`campaigns`](#campaigns) | Campanii sezoniere (Crăciun, Revelion…): perioadă de vizibilitate, termen-limită de precomandă, zile de ridicare, texte de landing page, FAQ, SEO. |
| [`campaign_products`](#campaign_products) | Produsele unei campanii, cu stoc limită opțional și contorul vândut (`stock_sold`). |
| [`categories`](#categories) | Categorii de meniu. `kind` = food / bar; `is_orderable` = se poate comanda online. |
| [`catering_requests`](#catering_requests) | Cereri de catering (v1.2.0): eveniment, produse și cantități cerute (instantaneu JSON), estimare, ofertă finală, stare. |
| [`content_translations`](#content_translations) | Traduceri HU/EN pentru conținut (produse, categorii, campanii, pagini, opțiuni). |
| [`coupons`](#coupons) | Cupoane: procent sau sumă fixă, valabilitate, limite de utilizare, excluderi, regulă de cumul. |
| [`coupon_redemptions`](#coupon_redemptions) | Utilizările cupoanelor, pe comandă și pe client. |
| [`customers`](#customers) | Clienți (fără cont): email, nume, telefon, acord de marketing, statistici. |
| [`email_campaigns`](#email_campaigns) | Campanii de email către clienții cu acord de marketing (v1.7.0): subiect, text, segment, stare, contoare. |
| [`email_campaign_recipients`](#email_campaign_recipients) | Destinatarii fiecărei campanii, fixați la pornire, cu starea trimiterii. |
| [`email_log`](#email_log) | Jurnalul emailurilor trimise. |
| [`email_templates`](#email_templates) | Șabloanele emailurilor tranzacționale (editabile). |
| [`gift_cards`](#gift_cards) | Carduri cadou (v1.4.0): cod unic, valoare, stare (active / redeemed / void), expirare, cine l-a folosit. |
| [`gift_orders`](#gift_orders) | Cereri de cumpărare online a cardurilor cadou (v1.7.0): sumă, cumpărător, destinatar, mesaj, starea plății, cardul emis. |
| [`loyalty_accounts`](#loyalty_accounts) | Conturile FUMURI Club (v1.4.0): puncte, puncte din comenzi (pentru nivel), portofel, nivel, cod de recomandare, token de intrare (doar hash). |
| [`loyalty_rewards`](#loyalty_rewards) | Recompensele FUMURI Club (v1.4.0): cost în puncte, valoarea cuponului, comanda minimă. |
| [`loyalty_transactions`](#loyalty_transactions) | Mișcările din conturile FUMURI Club: puncte din comenzi, cashback, bonusuri, recompense, plăți și returnări din portofel, carduri cadou, ajustări. |
| [`media`](#media) | Biblioteca de fotografii (cale, dimensiuni, text alternativ). Variantele WebP stau pe disc lângă original. |
| [`migrations`](#migrations) | Migrațiile de schemă aplicate. |
| [`options`](#options) | Opțiunile unui grup, cu diferență de preț. |
| [`option_groups`](#option_groups) | Grupuri de opțiuni suplimentare (alegere unică sau multiplă). |
| [`orders`](#orders) | Comenzi și precomenzi: status, plată, interval, client, totaluri, rezervare temporară (`hold_expires_at`), referințe Stripe. |
| [`order_days`](#order_days) | Zile: blocare manuală, capacitate de producție pe zi și unități rezervate. |
| [`order_history`](#order_history) | Istoricul statusurilor și al evenimentelor unei comenzi. |
| [`order_items`](#order_items) | Liniile comenzii (instantaneu al numelui, prețului și opțiunilor la momentul comenzii). |
| [`pages`](#pages) | Pagini de conținut (termeni, confidențialitate, cookies…). `needs_review` = model care trebuie verificat. |
| [`payments`](#payments) | Încasări și rambursări. Cheia unică (provider, provider_ref, kind) garantează procesarea o singură dată. |
| [`products`](#products) | Produse: preț în bani (`price_cents`), unitate de vânzare (bucată, platou, porție, kg, set), gramaj, stoc opțional, unități de capacitate, steaguri de publicare și de verificare. |
| [`product_allergens`](#product_allergens) | Legătura produs–alergen (afișată doar dacă `products.allergens_confirmed = 1`). |
| [`product_option_groups`](#product_option_groups) | Ce grupuri de opțiuni are fiecare produs. |
| [`promotions`](#promotions) | Promoții automate (ex. reducerea pentru ridicare personală). |
| [`rate_limits`](#rate_limits) | Contoare pentru limitarea de rată (autentificare, comenzi, cupoane, formular de contact). |
| [`reservations`](#reservations) | Rezervări de mese și cereri de evenimente (v1.1.0): zi, oră, persoane, status, date de contact. |
| [`settings`](#settings) | Setări cheie–valoare (JSON) editabile din Control Center: datele firmei, plăți, email, SEO, tracking. Secretele (chei Stripe, parola SMTP) sunt criptate. |
| [`slots`](#slots) | Intervale concrete pe zile, cu capacitate și contoare de rezervare (blocate cu `SELECT … FOR UPDATE` la comandă). |
| [`slot_templates`](#slot_templates) | Programul săptămânal al intervalelor de ridicare/livrare (șablon). |
| [`ui_translations`](#ui_translations) | Suprascrieri ale textelor de interfață, pe limbă (administrabile din Traduceri). |
| [`update_log`](#update_log) | Jurnalul actualizărilor aplicate. |
| [`webhook_events`](#webhook_events) | Evenimente webhook primite (idempotență). |

## admins

Utilizatorii Control Center: rol, parolă (hash), autentificare în doi pași (secret TOTP criptat, coduri de recuperare hash-uite).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `email` | varchar(190) | nu |  | UNI |
| `name` | varchar(120) | nu |  |  |
| `password_hash` | varchar(255) | nu |  |  |
| `role` | varchar(20) | nu | `staff` |  |
| `totp_secret` | varchar(255) | da |  |  |
| `totp_enabled` | tinyint(1) | nu | `0` |  |
| `recovery_codes` | text | da |  |  |
| `is_active` | tinyint(1) | nu | `1` |  |
| `locked_until` | datetime | da |  |  |
| `last_login_at` | datetime | da |  |  |
| `created_at` | datetime | nu |  |  |
| `updated_at` | datetime | da |  |  |

## allergens

Cei 14 alergeni din Regulamentul (UE) 1169/2011.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `code` | varchar(30) | nu |  | UNI |
| `name` | varchar(120) | nu |  |  |
| `sort` | int(11) | nu | `0` |  |

## audit_log

Jurnal de audit: cine, ce acțiune, asupra cărei entități, de la ce IP.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | bigint(20) unsigned | nu |  | PRI auto_increment |
| `admin_id` | int(10) unsigned | da |  | MUL |
| `action` | varchar(80) | nu |  |  |
| `entity` | varchar(60) | da |  | MUL |
| `entity_id` | varchar(60) | da |  |  |
| `meta` | text | da |  |  |
| `ip` | varchar(45) | da |  |  |
| `user_agent` | varchar(255) | da |  |  |
| `created_at` | datetime | nu |  | MUL |

## backups

Evidența arhivelor de backup din storage/backups.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `file` | varchar(190) | nu |  |  |
| `kind` | varchar(20) | nu | `manual` |  |
| `size_bytes` | bigint(20) unsigned | nu | `0` |  |
| `note` | varchar(255) | da |  |  |
| `admin_id` | int(10) unsigned | da |  |  |
| `created_at` | datetime | nu |  |  |

## campaigns

Campanii sezoniere (Crăciun, Revelion…): perioadă de vizibilitate, termen-limită de precomandă, zile de ridicare, texte de landing page, FAQ, SEO.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `slug` | varchar(120) | nu |  | UNI |
| `name` | varchar(150) | nu |  |  |
| `theme` | varchar(30) | nu | `christmas` |  |
| `is_active` | tinyint(1) | nu | `0` |  |
| `show_in_nav` | tinyint(1) | nu | `1` |  |
| `visible_from` | datetime | da |  |  |
| `visible_until` | datetime | da |  |  |
| `order_deadline` | datetime | da |  |  |
| `pickup_from` | date | da |  |  |
| `pickup_until` | date | da |  |  |
| `hero_kicker` | varchar(150) | da |  |  |
| `hero_title` | varchar(255) | da |  |  |
| `hero_subtitle` | text | da |  |  |
| `hero_image` | varchar(255) | da |  |  |
| `intro_title` | varchar(255) | da |  |  |
| `intro_text` | text | da |  |  |
| `notice` | text | da |  |  |
| `delivery_info` | text | da |  |  |
| `faq` | mediumtext | da |  |  |
| `gallery` | text | da |  |  |
| `min_order_cents` | int(10) unsigned | nu | `0` |  |
| `seo_title` | varchar(190) | da |  |  |
| `seo_description` | varchar(320) | da |  |  |
| `sort` | int(11) | nu | `0` |  |
| `created_at` | datetime | nu |  |  |
| `updated_at` | datetime | da |  |  |

## campaign_products

Produsele unei campanii, cu stoc limită opțional și contorul vândut (`stock_sold`).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `campaign_id` | int(10) unsigned | nu |  | PRI |
| `product_id` | int(10) unsigned | nu |  | PRI |
| `sort` | int(11) | nu | `0` |  |
| `stock_limit` | decimal(10,3) | da |  |  |
| `stock_sold` | decimal(10,3) | nu | `0.000` |  |
| `is_highlight` | tinyint(1) | nu | `0` |  |

Chei străine: `campaign_id` → `campaigns.id`, `product_id` → `products.id`.

## categories

Categorii de meniu. `kind` = food / bar; `is_orderable` = se poate comanda online.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `slug` | varchar(120) | nu |  | UNI |
| `name` | varchar(150) | nu |  |  |
| `description` | text | da |  |  |
| `note` | varchar(255) | da |  |  |
| `kind` | varchar(20) | nu | `food` |  |
| `is_orderable` | tinyint(1) | nu | `1` |  |
| `is_active` | tinyint(1) | nu | `1` |  |
| `sort` | int(11) | nu | `0` |  |
| `seo_title` | varchar(190) | da |  |  |
| `seo_description` | varchar(320) | da |  |  |
| `created_at` | datetime | nu |  |  |
| `updated_at` | datetime | da |  |  |

## catering_requests

Cereri de catering (v1.2.0): eveniment, produse și cantități cerute (instantaneu JSON), estimare, ofertă finală, stare.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `token` | char(40) | nu |  | UNI |
| `status` | varchar(12) | nu | `new` | MUL |
| `event_type` | varchar(30) | nu | `altul` |  |
| `day` | date | nu |  |  |
| `guests` | smallint(5) unsigned | nu |  |  |
| `fulfillment` | varchar(10) | nu | `pickup` |  |
| `address` | varchar(255) | da |  |  |
| `customer_name` | varchar(150) | nu |  |  |
| `company` | varchar(150) | da |  |  |
| `customer_phone` | varchar(30) | nu |  |  |
| `customer_email` | varchar(190) | nu |  | MUL |
| `notes` | text | da |  |  |
| `items` | mediumtext | da |  |  |
| `estimate_cents` | int(10) unsigned | nu | `0` |  |
| `offer_cents` | int(10) unsigned | da |  |  |
| `offer_note` | text | da |  |  |
| `offered_at` | datetime | da |  |  |
| `answered_at` | datetime | da |  |  |
| `admin_id` | int(10) unsigned | da |  |  |
| `locale` | varchar(5) | nu | `ro` |  |
| `created_at` | datetime | nu |  |  |
| `updated_at` | datetime | da |  |  |

## content_translations

Traduceri HU/EN pentru conținut (produse, categorii, campanii, pagini, opțiuni).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `entity` | varchar(40) | nu |  | PRI |
| `entity_id` | int(10) unsigned | nu |  | PRI |
| `locale` | varchar(5) | nu |  | PRI |
| `field` | varchar(60) | nu |  | PRI |
| `value` | mediumtext | nu |  |  |

## coupons

Cupoane: procent sau sumă fixă, valabilitate, limite de utilizare, excluderi, regulă de cumul.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `code` | varchar(40) | nu |  | UNI |
| `description` | varchar(255) | da |  |  |
| `type` | varchar(10) | nu | `percent` |  |
| `value` | int(10) unsigned | nu | `0` |  |
| `min_order_cents` | int(10) unsigned | nu | `0` |  |
| `max_discount_cents` | int(10) unsigned | da |  |  |
| `starts_at` | datetime | da |  |  |
| `ends_at` | datetime | da |  |  |
| `usage_limit` | int(10) unsigned | da |  |  |
| `usage_per_customer` | int(10) unsigned | da |  |  |
| `used_count` | int(10) unsigned | nu | `0` |  |
| `applies_to` | varchar(10) | nu | `all` |  |
| `campaign_id` | int(10) unsigned | da |  |  |
| `stackable` | tinyint(1) | nu | `1` |  |
| `excluded_product_ids` | text | da |  |  |
| `excluded_category_ids` | text | da |  |  |
| `is_active` | tinyint(1) | nu | `1` |  |
| `created_at` | datetime | nu |  |  |

## coupon_redemptions

Utilizările cupoanelor, pe comandă și pe client.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `coupon_id` | int(10) unsigned | nu |  | MUL |
| `order_id` | int(10) unsigned | nu |  |  |
| `customer_email` | varchar(190) | nu |  |  |
| `amount_cents` | int(10) unsigned | nu |  |  |
| `created_at` | datetime | nu |  |  |

## customers

Clienți (fără cont): email, nume, telefon, acord de marketing, statistici.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `email` | varchar(190) | nu |  | UNI |
| `name` | varchar(150) | nu |  |  |
| `phone` | varchar(30) | da |  |  |
| `marketing_opt_in` | tinyint(1) | nu | `0` |  |
| `marketing_opt_in_at` | datetime | da |  |  |
| `orders_count` | int(10) unsigned | nu | `0` |  |
| `total_spent_cents` | bigint(20) unsigned | nu | `0` |  |
| `last_order_at` | datetime | da |  |  |
| `notes` | text | da |  |  |
| `created_at` | datetime | nu |  |  |

## email_campaigns

Campanii de email către clienții cu acord de marketing (v1.7.0): subiect, text, segment, stare, contoare.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `subject` | varchar(200) | nu |  |  |
| `body` | mediumtext | nu |  |  |
| `segment` | varchar(20) | nu | `toti` |  |
| `status` | varchar(12) | nu | `draft` | MUL |
| `total` | int(10) unsigned | nu | `0` |  |
| `sent` | int(10) unsigned | nu | `0` |  |
| `failed` | int(10) unsigned | nu | `0` |  |
| `admin_id` | int(10) unsigned | da |  |  |
| `created_at` | datetime | nu |  |  |
| `updated_at` | datetime | da |  |  |
| `started_at` | datetime | da |  |  |
| `finished_at` | datetime | da |  |  |

## email_campaign_recipients

Destinatarii fiecărei campanii, fixați la pornire, cu starea trimiterii.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | bigint(20) unsigned | nu |  | PRI auto_increment |
| `campaign_id` | int(10) unsigned | nu |  | MUL |
| `customer_id` | int(10) unsigned | nu |  |  |
| `email` | varchar(190) | nu |  |  |
| `status` | varchar(10) | nu | `pending` |  |
| `sent_at` | datetime | da |  |  |

Chei străine: `campaign_id` → `email_campaigns.id`.

## email_log

Jurnalul emailurilor trimise.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | bigint(20) unsigned | nu |  | PRI auto_increment |
| `recipient` | varchar(190) | nu |  |  |
| `subject` | varchar(250) | nu |  |  |
| `template` | varchar(60) | da |  |  |
| `status` | varchar(12) | nu |  |  |
| `error` | varchar(500) | da |  |  |
| `order_id` | int(10) unsigned | da |  | MUL |
| `created_at` | datetime | nu |  | MUL |

## email_templates

Șabloanele emailurilor tranzacționale (editabile).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `key` | varchar(60) | nu |  | PRI |
| `name` | varchar(150) | nu |  |  |
| `subject` | varchar(250) | nu |  |  |
| `body` | mediumtext | nu |  |  |
| `variables` | varchar(500) | da |  |  |
| `is_active` | tinyint(1) | nu | `1` |  |
| `updated_at` | datetime | da |  |  |

## gift_cards

Carduri cadou (v1.4.0): cod unic, valoare, stare (active / redeemed / void), expirare, cine l-a folosit.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `code` | varchar(24) | nu |  | UNI |
| `amount_cents` | int(10) unsigned | nu |  |  |
| `status` | varchar(10) | nu | `active` |  |
| `note` | varchar(255) | da |  |  |
| `expires_at` | date | da |  |  |
| `redeemed_by` | int(10) unsigned | da |  |  |
| `redeemed_at` | datetime | da |  |  |
| `admin_id` | int(10) unsigned | da |  |  |
| `created_at` | datetime | nu |  |  |

## gift_orders

Cereri de cumpărare online a cardurilor cadou (v1.7.0): sumă, cumpărător, destinatar, mesaj, starea plății, cardul emis.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `token` | char(40) | nu |  | UNI |
| `status` | varchar(12) | nu | `pending` | MUL |
| `amount_cents` | int(10) unsigned | nu |  |  |
| `buyer_name` | varchar(150) | nu |  |  |
| `buyer_email` | varchar(190) | nu |  |  |
| `recipient_name` | varchar(150) | da |  |  |
| `recipient_email` | varchar(190) | da |  |  |
| `message` | varchar(400) | da |  |  |
| `locale` | varchar(5) | nu | `ro` |  |
| `gift_card_id` | int(10) unsigned | da |  | MUL |
| `stripe_session_id` | varchar(190) | da |  |  |
| `stripe_payment_intent` | varchar(190) | da |  | MUL |
| `livemode` | tinyint(1) | nu | `0` |  |
| `paid_at` | datetime | da |  |  |
| `created_at` | datetime | nu |  |  |

## loyalty_accounts

Conturile FUMURI Club (v1.4.0): puncte, puncte din comenzi (pentru nivel), portofel, nivel, cod de recomandare, token de intrare (doar hash).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `customer_id` | int(10) unsigned | nu |  | UNI |
| `points` | int(11) | nu | `0` |  |
| `lifetime_points` | int(11) | nu | `0` |  |
| `wallet_cents` | int(11) | nu | `0` |  |
| `tier` | varchar(30) | nu | `base` |  |
| `referral_code` | varchar(20) | da |  | UNI |
| `referred_by` | int(10) unsigned | da |  |  |
| `created_at` | datetime | nu |  |  |
| `login_token_hash` | char(64) | da |  | UNI |
| `login_token_expires` | datetime | da |  |  |
| `last_login_at` | datetime | da |  |  |

Chei străine: `customer_id` → `customers.id`.

## loyalty_rewards

Recompensele FUMURI Club (v1.4.0): cost în puncte, valoarea cuponului, comanda minimă.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `name` | varchar(150) | nu |  |  |
| `points_cost` | int(10) unsigned | nu |  |  |
| `value_cents` | int(10) unsigned | nu |  |  |
| `min_order_cents` | int(10) unsigned | nu | `0` |  |
| `is_active` | tinyint(1) | nu | `1` |  |
| `sort` | int(11) | nu | `0` |  |
| `created_at` | datetime | nu |  |  |

## loyalty_transactions

Mișcările din conturile FUMURI Club: puncte din comenzi, cashback, bonusuri, recompense, plăți și returnări din portofel, carduri cadou, ajustări.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | bigint(20) unsigned | nu |  | PRI auto_increment |
| `account_id` | int(10) unsigned | nu |  | MUL |
| `order_id` | int(10) unsigned | da |  | MUL |
| `kind` | varchar(20) | nu |  |  |
| `points` | int(11) | nu | `0` |  |
| `wallet_cents` | int(11) | nu | `0` |  |
| `note` | varchar(255) | da |  |  |
| `created_at` | datetime | nu |  |  |

Chei străine: `account_id` → `loyalty_accounts.id`.

## media

Biblioteca de fotografii (cale, dimensiuni, text alternativ). Variantele WebP stau pe disc lângă original.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `path` | varchar(255) | nu |  | UNI |
| `mime` | varchar(60) | nu |  |  |
| `width` | int(10) unsigned | nu | `0` |  |
| `height` | int(10) unsigned | nu | `0` |  |
| `size_bytes` | int(10) unsigned | nu | `0` |  |
| `alt` | varchar(255) | da |  |  |
| `folder` | varchar(60) | nu | `media` |  |
| `created_at` | datetime | nu |  |  |

## migrations

Migrațiile de schemă aplicate.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `version` | varchar(20) | nu |  | PRI |
| `name` | varchar(190) | nu |  |  |
| `applied_at` | datetime | nu |  |  |

## options

Opțiunile unui grup, cu diferență de preț.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `group_id` | int(10) unsigned | nu |  | MUL |
| `name` | varchar(150) | nu |  |  |
| `price_cents` | int(11) | nu | `0` |  |
| `is_active` | tinyint(1) | nu | `1` |  |
| `sort` | int(11) | nu | `0` |  |

Chei străine: `group_id` → `option_groups.id`.

## option_groups

Grupuri de opțiuni suplimentare (alegere unică sau multiplă).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `name` | varchar(150) | nu |  |  |
| `selection` | varchar(10) | nu | `multi` |  |
| `is_required` | tinyint(1) | nu | `0` |  |
| `max_choices` | tinyint(3) unsigned | da |  |  |
| `is_active` | tinyint(1) | nu | `1` |  |
| `sort` | int(11) | nu | `0` |  |

## orders

Comenzi și precomenzi: status, plată, interval, client, totaluri, rezervare temporară (`hold_expires_at`), referințe Stripe.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `number` | varchar(20) | nu |  | UNI |
| `token` | char(40) | nu |  | UNI |
| `status` | varchar(20) | nu | `new` | MUL |
| `payment_status` | varchar(20) | nu | `unpaid` |  |
| `payment_method` | varchar(20) | nu |  |  |
| `payment_mode` | varchar(10) | nu | `full` |  |
| `fulfillment` | varchar(10) | nu | `pickup` |  |
| `slot_id` | int(10) unsigned | da |  |  |
| `pickup_day` | date | nu |  | MUL |
| `slot_start` | time | da |  |  |
| `slot_end` | time | da |  |  |
| `customer_id` | int(10) unsigned | da |  | MUL |
| `customer_name` | varchar(150) | nu |  |  |
| `customer_email` | varchar(190) | nu |  | MUL |
| `customer_phone` | varchar(30) | nu |  |  |
| `delivery_address` | varchar(255) | da |  |  |
| `delivery_city` | varchar(100) | da |  |  |
| `delivery_notes` | varchar(255) | da |  |  |
| `notes` | text | da |  |  |
| `internal_notes` | text | da |  |  |
| `subtotal_cents` | int(10) unsigned | nu | `0` |  |
| `discount_cents` | int(10) unsigned | nu | `0` |  |
| `delivery_fee_cents` | int(10) unsigned | nu | `0` |  |
| `total_cents` | int(10) unsigned | nu | `0` |  |
| `due_now_cents` | int(10) unsigned | nu | `0` |  |
| `paid_cents` | int(10) unsigned | nu | `0` |  |
| `wallet_cents` | int(10) unsigned | nu | `0` |  |
| `club_account_id` | int(10) unsigned | da |  | MUL |
| `discounts` | text | da |  |  |
| `coupon_id` | int(10) unsigned | da |  |  |
| `coupon_code` | varchar(40) | da |  |  |
| `capacity_units` | decimal(9,2) | nu | `0.00` |  |
| `holds_capacity` | tinyint(1) | nu | `1` |  |
| `hold_expires_at` | datetime | da |  |  |
| `campaign_id` | int(10) unsigned | da |  |  |
| `locale` | varchar(5) | nu | `ro` |  |
| `currency` | char(3) | nu | `RON` |  |
| `stripe_session_id` | varchar(190) | da |  | MUL |
| `stripe_payment_intent` | varchar(190) | da |  |  |
| `terms_accepted_at` | datetime | da |  |  |
| `marketing_opt_in` | tinyint(1) | nu | `0` |  |
| `analytics_tracked_at` | datetime | da |  |  |
| `confirmation_sent_at` | datetime | da |  |  |
| `reminder_sent_at` | datetime | da |  |  |
| `review_sent_at` | datetime | da |  |  |
| `paid_at` | datetime | da |  |  |
| `completed_at` | datetime | da |  |  |
| `cancelled_at` | datetime | da |  |  |
| `created_at` | datetime | nu |  | MUL |
| `updated_at` | datetime | da |  |  |

## order_days

Zile: blocare manuală, capacitate de producție pe zi și unități rezervate.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `day` | date | nu |  | PRI |
| `is_blocked` | tinyint(1) | nu | `0` |  |
| `capacity_units` | decimal(9,2) | da |  |  |
| `reserved_units` | decimal(9,2) | nu | `0.00` |  |
| `note` | varchar(255) | da |  |  |

## order_history

Istoricul statusurilor și al evenimentelor unei comenzi.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | bigint(20) unsigned | nu |  | PRI auto_increment |
| `order_id` | int(10) unsigned | nu |  | MUL |
| `from_status` | varchar(20) | da |  |  |
| `to_status` | varchar(20) | nu |  |  |
| `note` | varchar(500) | da |  |  |
| `admin_id` | int(10) unsigned | da |  |  |
| `created_at` | datetime | nu |  |  |

Chei străine: `order_id` → `orders.id`.

## order_items

Liniile comenzii (instantaneu al numelui, prețului și opțiunilor la momentul comenzii).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `order_id` | int(10) unsigned | nu |  | MUL |
| `product_id` | int(10) unsigned | da |  | MUL |
| `campaign_id` | int(10) unsigned | da |  |  |
| `name` | varchar(190) | nu |  |  |
| `sku` | varchar(60) | da |  |  |
| `unit_type` | varchar(20) | nu | `bucata` |  |
| `unit_label` | varchar(60) | da |  |  |
| `weight_grams` | int(10) unsigned | da |  |  |
| `qty` | decimal(9,3) | nu |  |  |
| `unit_price_cents` | int(10) unsigned | nu |  |  |
| `options` | text | da |  |  |
| `options_cents` | int(11) | nu | `0` |  |
| `line_total_cents` | int(10) unsigned | nu |  |  |
| `capacity_units` | decimal(9,2) | nu | `0.00` |  |

Chei străine: `order_id` → `orders.id`.

## pages

Pagini de conținut (termeni, confidențialitate, cookies…). `needs_review` = model care trebuie verificat.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `slug` | varchar(150) | nu |  | UNI |
| `title` | varchar(190) | nu |  |  |
| `body` | mediumtext | da |  |  |
| `kind` | varchar(20) | nu | `page` |  |
| `is_published` | tinyint(1) | nu | `1` |  |
| `needs_review` | tinyint(1) | nu | `0` |  |
| `show_in_footer` | tinyint(1) | nu | `1` |  |
| `sort` | int(11) | nu | `0` |  |
| `seo_title` | varchar(190) | da |  |  |
| `seo_description` | varchar(320) | da |  |  |
| `created_at` | datetime | nu |  |  |
| `updated_at` | datetime | da |  |  |

## payments

Încasări și rambursări. Cheia unică (provider, provider_ref, kind) garantează procesarea o singură dată.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `order_id` | int(10) unsigned | nu |  | MUL |
| `provider` | varchar(20) | nu |  | MUL |
| `provider_ref` | varchar(190) | da |  |  |
| `kind` | varchar(12) | nu | `charge` |  |
| `amount_cents` | int(11) | nu |  |  |
| `status` | varchar(20) | nu |  |  |
| `livemode` | tinyint(1) | nu | `0` |  |
| `note` | varchar(500) | da |  |  |
| `admin_id` | int(10) unsigned | da |  |  |
| `created_at` | datetime | nu |  |  |

Chei străine: `order_id` → `orders.id`.

## products

Produse: preț în bani (`price_cents`), unitate de vânzare (bucată, platou, porție, kg, set), gramaj, stoc opțional, unități de capacitate, steaguri de publicare și de verificare.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `category_id` | int(10) unsigned | da |  | MUL |
| `slug` | varchar(160) | nu |  | UNI |
| `sku` | varchar(60) | da |  |  |
| `name` | varchar(190) | nu |  |  |
| `short_description` | varchar(500) | da |  |  |
| `description` | text | da |  |  |
| `ingredients` | text | da |  |  |
| `allergens_note` | varchar(500) | da |  |  |
| `allergens_confirmed` | tinyint(1) | nu | `0` |  |
| `unit_type` | varchar(20) | nu | `bucata` |  |
| `unit_label` | varchar(60) | da |  |  |
| `weight_grams` | int(10) unsigned | da |  |  |
| `volume_ml` | int(10) unsigned | da |  |  |
| `serves_min` | tinyint(3) unsigned | da |  |  |
| `serves_max` | tinyint(3) unsigned | da |  |  |
| `price_cents` | int(10) unsigned | nu | `0` |  |
| `compare_price_cents` | int(10) unsigned | da |  |  |
| `vat_rate` | decimal(5,2) | da |  |  |
| `image` | varchar(255) | da |  |  |
| `gallery` | text | da |  |  |
| `is_active` | tinyint(1) | nu | `0` |  |
| `is_orderable` | tinyint(1) | nu | `1` |  |
| `is_featured` | tinyint(1) | nu | `0` |  |
| `is_extra` | tinyint(1) | nu | `0` |  |
| `is_catering` | tinyint(1) | nu | `0` |  |
| `exclude_from_promotions` | tinyint(1) | nu | `0` |  |
| `stock_mode` | varchar(12) | nu | `none` |  |
| `stock_qty` | decimal(10,3) | nu | `0.000` |  |
| `min_qty` | decimal(9,3) | nu | `1.000` |  |
| `max_qty` | decimal(9,3) | da |  |  |
| `qty_step` | decimal(9,3) | nu | `1.000` |  |
| `capacity_units` | decimal(7,2) | nu | `1.00` |  |
| `lead_time_hours` | smallint(5) unsigned | nu | `0` |  |
| `needs_review` | tinyint(1) | nu | `0` |  |
| `review_note` | varchar(500) | da |  |  |
| `sort` | int(11) | nu | `0` |  |
| `seo_title` | varchar(190) | da |  |  |
| `seo_description` | varchar(320) | da |  |  |
| `created_at` | datetime | nu |  |  |
| `updated_at` | datetime | da |  |  |

Chei străine: `category_id` → `categories.id`.

## product_allergens

Legătura produs–alergen (afișată doar dacă `products.allergens_confirmed = 1`).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `product_id` | int(10) unsigned | nu |  | PRI |
| `allergen_id` | int(10) unsigned | nu |  | PRI |

Chei străine: `allergen_id` → `allergens.id`, `product_id` → `products.id`.

## product_option_groups

Ce grupuri de opțiuni are fiecare produs.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `product_id` | int(10) unsigned | nu |  | PRI |
| `group_id` | int(10) unsigned | nu |  | PRI |
| `sort` | int(11) | nu | `0` |  |

Chei străine: `group_id` → `option_groups.id`, `product_id` → `products.id`.

## promotions

Promoții automate (ex. reducerea pentru ridicare personală).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `code` | varchar(40) | nu |  | UNI |
| `name` | varchar(150) | nu |  |  |
| `type` | varchar(10) | nu | `percent` |  |
| `value` | int(10) unsigned | nu | `0` |  |
| `applies_to` | varchar(10) | nu | `all` |  |
| `min_order_cents` | int(10) unsigned | nu | `0` |  |
| `max_discount_cents` | int(10) unsigned | da |  |  |
| `starts_at` | datetime | da |  |  |
| `ends_at` | datetime | da |  |  |
| `stackable` | tinyint(1) | nu | `1` |  |
| `campaign_id` | int(10) unsigned | da |  |  |
| `is_active` | tinyint(1) | nu | `0` |  |
| `sort` | int(11) | nu | `0` |  |
| `created_at` | datetime | nu |  |  |

## rate_limits

Contoare pentru limitarea de rată (autentificare, comenzi, cupoane, formular de contact).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `key` | char(64) | nu |  | PRI |
| `hits` | int(10) unsigned | nu | `0` |  |
| `expires_at` | int(10) unsigned | nu |  | MUL |

## reservations

Rezervări de mese și cereri de evenimente (v1.1.0): zi, oră, persoane, status, date de contact.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `token` | char(40) | nu |  | UNI |
| `kind` | varchar(10) | nu | `table` |  |
| `event_type` | varchar(30) | da |  |  |
| `day` | date | nu |  | MUL |
| `time` | time | nu |  |  |
| `guests` | smallint(5) unsigned | nu |  |  |
| `status` | varchar(12) | nu | `new` | MUL |
| `customer_name` | varchar(150) | nu |  |  |
| `customer_phone` | varchar(30) | nu |  |  |
| `customer_email` | varchar(190) | nu |  | MUL |
| `notes` | text | da |  |  |
| `admin_note` | varchar(500) | da |  |  |
| `locale` | varchar(5) | nu | `ro` |  |
| `admin_id` | int(10) unsigned | da |  |  |
| `created_at` | datetime | nu |  |  |
| `updated_at` | datetime | da |  |  |

## settings

Setări cheie–valoare (JSON) editabile din Control Center: datele firmei, plăți, email, SEO, tracking. Secretele (chei Stripe, parola SMTP) sunt criptate.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `key` | varchar(120) | nu |  | PRI |
| `value` | mediumtext | da |  |  |
| `updated_at` | datetime | nu |  |  |

## slots

Intervale concrete pe zile, cu capacitate și contoare de rezervare (blocate cu `SELECT … FOR UPDATE` la comandă).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `day` | date | nu |  | MUL |
| `start_time` | time | nu |  |  |
| `end_time` | time | nu |  |  |
| `capacity_orders` | smallint(5) unsigned | nu | `10` |  |
| `capacity_units` | decimal(9,2) | da |  |  |
| `reserved_orders` | smallint(5) unsigned | nu | `0` |  |
| `reserved_units` | decimal(9,2) | nu | `0.00` |  |
| `fulfillment` | varchar(10) | nu | `both` |  |
| `is_blocked` | tinyint(1) | nu | `0` |  |

## slot_templates

Programul săptămânal al intervalelor de ridicare/livrare (șablon).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `weekday` | tinyint(3) unsigned | nu |  | MUL |
| `start_time` | time | nu |  |  |
| `end_time` | time | nu |  |  |
| `capacity_orders` | smallint(5) unsigned | nu | `10` |  |
| `capacity_units` | decimal(9,2) | da |  |  |
| `fulfillment` | varchar(10) | nu | `both` |  |
| `is_active` | tinyint(1) | nu | `1` |  |

## ui_translations

Suprascrieri ale textelor de interfață, pe limbă (administrabile din Traduceri).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `locale` | varchar(5) | nu |  | PRI |
| `key` | varchar(150) | nu |  | PRI |
| `value` | text | nu |  |  |

## update_log

Jurnalul actualizărilor aplicate.

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | int(10) unsigned | nu |  | PRI auto_increment |
| `from_version` | varchar(20) | nu |  |  |
| `to_version` | varchar(20) | nu |  |  |
| `status` | varchar(20) | nu |  |  |
| `log` | mediumtext | da |  |  |
| `admin_id` | int(10) unsigned | da |  |  |
| `created_at` | datetime | nu |  |  |

## webhook_events

Evenimente webhook primite (idempotență).

| Coloană | Tip | Null | Implicit | Cheie |
|---|---|---|---|---|
| `id` | bigint(20) unsigned | nu |  | PRI auto_increment |
| `provider` | varchar(20) | nu |  | MUL |
| `event_id` | varchar(190) | nu |  |  |
| `type` | varchar(100) | nu |  |  |
| `status` | varchar(20) | nu | `received` |  |
| `message` | varchar(500) | da |  |  |
| `created_at` | datetime | nu |  |  |
| `processed_at` | datetime | da |  |  |
