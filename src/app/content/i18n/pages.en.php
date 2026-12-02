<?php
/**
 * Traducerile implicite in engleza ale paginilor de informare si juridice instalate odata cu site-ul.
 * Cheia este slug-ul paginii. Marcajele [[...]] se pastreaza exact ca in textul in romana.
 * Textele sunt traduceri fidele ale modelelor in romana; versiunea in romana ramane cea de referinta.
 */
return [
    'termeni-si-conditii' => [
        'title' => 'Terms and conditions',
        'body' => <<<'HTML'
<p>This website is operated by <strong>[[firma]]</strong>, tax ID (CUI) [[cui]], Trade Register no. [[reg_com]], with its registered office at [[sediu]] (hereinafter “FUMURI”). Contact: [[telefon]], [[email]].</p>
<h2>1. What this document covers</h2>
<p>The terms below apply to all orders and pre-orders placed through [[site]]. By placing an order you confirm that you have read and accept these terms.</p>
<h2>2. Products and prices</h2>
<p>Prices are in lei and include VAT. Weights are those shown for each product. Photographs are for illustration; the appearance of the dishes may vary slightly.</p>
<h2>3. Placing an order</h2>
<p>Orders are placed online, with no account required. The contract is considered concluded when you receive the order confirmation by email. We reserve the right to refuse or cancel orders that cannot be fulfilled (for example due to lack of capacity), in which case we contact you and refund the amounts paid in full.</p>
<h2>4. Pre-orders and collection time slots</h2>
<p>For pre-orders you choose the day and the time slot. The number of orders for each time slot is limited. Please keep to the time slot you chose.</p>
<h2>5. Payment</h2>
<p>The available payment methods are shown at checkout. Card payments are processed securely by the payment processor; FUMURI does not store card details.</p>
<h2>6. Cancellation and refunds</h2>
<p>The conditions are set out on the <a href="[[url:anulare-si-rambursare]]">Cancellation and refunds</a> page.</p>
<h2>7. Allergens</h2>
<p>The dishes may contain allergens or traces of allergens. Details on the <a href="[[url:alergeni]]">Allergens</a> page.</p>
<h2>8. Complaints and dispute resolution</h2>
<p>You can write to us at [[email]] or call [[telefon]]. Consumers may contact the Autoritatea Națională pentru Protecția Consumatorilor (National Authority for Consumer Protection, ANPC – <a href="https://anpc.ro" rel="noopener">anpc.ro</a>), including for alternative dispute resolution (SAL).</p>
<h2>9. Governing law</h2>
<p>These terms are governed by Romanian law.</p>
HTML,
    ],
    'politica-de-confidentialitate' => [
        'title' => 'Privacy policy',
        'body' => <<<'HTML'
<p>The data controller is <strong>[[firma]]</strong>, tax ID (CUI) [[cui]], with its registered office at [[sediu]]. Data protection contact: [[email]].</p>
<h2>What data we collect</h2>
<ul>
<li><strong>For orders:</strong> name, phone number, email address and, for delivery only, the delivery address. Without this data we cannot fulfil the order.</li>
<li><strong>For online payment:</strong> the payment is processed by the payment processor; we receive only the payment confirmation, not the card details.</li>
<li><strong>Technical data:</strong> IP address and session data, for security and abuse prevention.</li>
<li><strong>Analytics and marketing cookies:</strong> only if you give your consent. Details in the <a href="[[url:politica-de-cookies]]">Cookie policy</a>.</li>
</ul>
<h2>Why we use it and on what legal basis</h2>
<p>Performance of the contract (taking and fulfilling the order), legal obligations (accounting records), legitimate interest (website security) and consent (commercial communications, non-essential cookies).</p>
<h2>How long we keep it</h2>
<p>Order data is kept for the period required by tax and accounting legislation. Data used on the basis of consent is kept until that consent is withdrawn.</p>
<h2>Who we share it with</h2>
<p>The hosting provider, the payment processor and the email provider, strictly for the operation of the service. We do not sell your data.</p>
<h2>Your rights</h2>
<p>You have the right of access, rectification, erasure, restriction, portability and objection, as well as the right to lodge a complaint with the Autoritatea Națională de Supraveghere a Prelucrării Datelor cu Caracter Personal (National Supervisory Authority for Personal Data Processing, ANSPDCP – <a href="https://www.dataprotection.ro" rel="noopener">dataprotection.ro</a>). For any request, write to us at [[email]].</p>
HTML,
    ],
    'politica-de-cookies' => [
        'title' => 'Cookie policy',
        'body' => <<<'HTML'
<p>The [[site]] website uses strictly necessary cookies and, only with your consent, analytics and marketing cookies.</p>
<h2>Strictly necessary cookies</h2>
<ul>
<li><strong>fumuri_sid</strong> – your session (the shopping basket and form security). It is deleted when you close the browser.</li>
<li><strong>fumuri_consent</strong> – remembers your cookie choices (12 months).</li>
</ul>
<h2>Analytics and marketing cookies (optional)</h2>
<p>If you give your consent, we may use Google Analytics, Google Ads and Meta Pixel to understand how the website is used and to measure campaigns. Without consent, these services do not place cookies.</p>
<h2>How to change your choices</h2>
<p>You can change your choice at any time using the “Cookie settings” link in the page footer.</p>
HTML,
    ],
    'livrare-si-ridicare' => [
        'title' => 'Delivery and collection',
        'body' => <<<'HTML'
<h2>Collection in person</h2>
<p>You collect your order from the FUMURI restaurant at [[adresa]], on the day and in the time slot chosen at checkout. Please have your order number with you.</p>
<h2>Delivery</h2>
<p>If delivery is available, the option appears at checkout, together with the area covered and the cost. At this time, delivery availability is shown on the order page.</p>
<h2>Delays</h2>
<p>If you cannot arrive within the chosen time slot, call us on [[telefon]] so we can find a solution.</p>
HTML,
    ],
    'anulare-si-rambursare' => [
        'title' => 'Cancellation and refunds',
        'body' => <<<'HTML'
<p>The dishes are perishable food products, prepared to order. Under the legislation on distance contracts, the 14-day right of withdrawal does not apply to such products.</p>
<h2>Cancelling a pre-order</h2>
<p>You can request cancellation by phone, on [[telefon]]. The deadline until which cancellation is free of charge and any amounts retained are set by the restaurant: <strong>[to be completed by the administrator]</strong>.</p>
<h2>Refunds</h2>
<p>Amounts paid online are refunded using the same payment method. The processing time depends on the bank that issued the card.</p>
<h2>Problems with your order</h2>
<p>If something is wrong with the products you received, let us know on the same day on [[telefon]] or at [[email]].</p>
HTML,
    ],
    'alergeni' => [
        'title' => 'Allergens',
        'body' => <<<'HTML'
<p>FUMURI dishes are cooked in a kitchen where the following are used: cereals containing gluten, eggs, milk, mustard, celery, soya, fish, crustaceans, molluscs, tree nuts, peanuts, sesame and sulphites. We cannot rule out cross-contamination.</p>
<p>The ingredients are shown for each product. Where the restaurant has confirmed the list of allergens, it appears on the product page.</p>
<p>If you have a food allergy or intolerance, call us on [[telefon]] before ordering.</p>
[[allergen_list]]
HTML,
    ],
    'informatii-consumatori' => [
        'title' => 'Consumer information',
        'body' => <<<'HTML'
<h2>Trader details</h2>
<p><strong>[[firma]]</strong><br>Tax ID (CUI): [[cui]]<br>Trade Register no.: [[reg_com]]<br>Registered office: [[sediu]]<br>Place of business: [[adresa]]<br>Phone: [[telefon]]<br>Email: [[email]]</p>
<h2>Consumer protection</h2>
<p>Autoritatea Națională pentru Protecția Consumatorilor (National Authority for Consumer Protection, ANPC): <a href="https://anpc.ro" rel="noopener">anpc.ro</a>. For alternative dispute resolution (SAL): <a href="https://anpc.ro/ce-este-sal/" rel="noopener">anpc.ro/ce-este-sal</a>.</p>
<h2>Food product information</h2>
<p>The name, net quantity and ingredients are shown for each product. Allergen information can be found on the <a href="[[url:alergeni]]">Allergens</a> page. Nutritional values are provided on request: <strong>[to be confirmed by the administrator]</strong>.</p>
HTML,
    ],
    'regulament-fumuri-club' => [
        'title' => 'FUMURI Club rules',
        'body' => <<<'HTML'
<p><strong>Model rules – they must be checked and adapted before the club is activated.</strong></p>
<h2>1. Organiser</h2>
<p>FUMURI Club is the loyalty programme of the FUMURI restaurant, organised by <strong>[[firma]]</strong>, tax ID (CUI) [[cui]], Trade Register no. [[reg_com]], with its registered office at [[sediu]]. Contact: [[telefon]], [[email]].</p>
<h2>2. Joining</h2>
<p>Any person aged at least 18 can join, with their name and a valid email address. Joining is free. You sign in to your account with a link sent by email, without a password. A member may have only one account.</p>
<h2>3. Points</h2>
<p>Points are awarded for orders placed on [[site]] with the account’s email address, after the order is completed (handed over). The calculation is based on the order value, excluding the delivery fee and the amount paid from the FUMURI Club wallet. The number of points awarded for each leu is shown on the <a href="[[url:club]]">FUMURI Club</a> page. Cancelled orders do not earn points.</p>
<h2>4. Levels and cashback</h2>
<p>A member’s level is determined by the points earned from orders. The thresholds of each level and the cashback percentage, where there is one, are shown on the FUMURI Club page. Cashback is added to the member’s wallet after the order is completed.</p>
<h2>5. Wallet</h2>
<p>The wallet balance can be used only to pay for orders on [[site]], by the signed-in member. The balance cannot be withdrawn in cash and cannot be transferred to another account. If an order paid from the wallet is cancelled, the amount goes back into the wallet.</p>
<h2>6. Rewards</h2>
<p>Points can be exchanged for the rewards shown in the account. On exchange, the member receives a single-use coupon code, with the value, minimum order and validity period shown. Points used are not returned.</p>
<h2>7. Gift cards</h2>
<p>The value of a gift card is loaded into the wallet with the code on the card, once only. Cards have the validity period communicated when they are issued.</p>
<h2>8. Referrals</h2>
<p>Each member has a referral link. Referral bonuses, if any, are shown on the FUMURI Club page and are awarded after the referred person’s first completed order. The welcome bonus and the referral bonus are awarded only after the member confirms their email address by signing in to the account with the link received.</p>
<h2>9. Abuse</h2>
<p>The organiser may correct balances obtained through errors and may suspend accounts used abusively (multiple accounts, fictitious orders, self-referrals).</p>
<h2>10. Validity of points and changes to the programme</h2>
<p>Validity of points and of the wallet balance: <strong>[to be completed by the administrator]</strong>. The organiser may change or close the programme, notifying members by email and on the website at least <strong>[to be completed by the administrator]</strong> days in advance.</p>
<h2>11. Personal data</h2>
<p>To operate the account we process the name, email address, phone number (if provided when ordering) and points history. Details in the <a href="[[url:politica-de-confidentialitate]]">Privacy policy</a>. You can ask at any time for your account to be closed and your data deleted at [[email]].</p>
HTML,
    ],
];
