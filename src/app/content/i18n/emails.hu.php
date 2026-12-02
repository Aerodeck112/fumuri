<?php
/**
 * Traducerile implicite in maghiara ale emailurilor trimise clientilor.
 * Cheia este cheia sablonului din email_templates. Variabilele {{...}} se pastreaza exact ca in sablonul in romana.
 * Sabloanele pentru restaurant (admin_*, contact_message) nu se traduc.
 */
return [
    'order_received' => [
        'subject' => 'FUMURI rendelésedet ({{order_number}}) rögzítettük',
        'body' => <<<'HTML'
<h1>Köszönjük, {{customer_first_name}}!</h1>
<p>Megkaptuk a rendelésedet: <strong>{{order_number}}</strong>. Erre az időpontra készítjük el:</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
{{items_table}}
{{totals_table}}
<p><strong>Fizetés:</strong> {{payment_info}}</p>
{{notes_block}}
<p><a class="btn" href="{{order_url}}">Rendelés megtekintése</a></p>
<p>Változtatnál valamin? Hívj minket: <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>
HTML,
    ],
    'order_paid' => [
        'subject' => 'A(z) {{order_number}} rendelés fizetését visszaigazoltuk',
        'body' => <<<'HTML'
<h1>A fizetést visszaigazoltuk</h1>
<p>Megkaptuk a(z) <strong>{{paid_amount}}</strong> összegű fizetést a(z) <strong>{{order_number}}</strong> rendelésért.</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
{{items_table}}
{{totals_table}}
<p><strong>Fizetés:</strong> {{payment_info}}</p>
<p><a class="btn" href="{{order_url}}">Rendelés megtekintése</a></p>
HTML,
    ],
    'order_ready' => [
        'subject' => 'FUMURI rendelésed ({{order_number}}) elkészült',
        'body' => <<<'HTML'
<h1>Elkészült a rendelésed</h1>
<p>{{customer_first_name}}, a(z) <strong>{{order_number}}</strong> rendelés már vár rád.</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
<p><strong>Fizetés:</strong> {{payment_info}}</p>
<p>Ezen a számon érsz el minket: <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>
HTML,
    ],
    'order_cancelled' => [
        'subject' => 'A(z) {{order_number}} FUMURI rendelést töröltük',
        'body' => <<<'HTML'
<h1>A rendelést töröltük</h1>
<p>A(z) <strong>{{order_number}}</strong> rendelést töröltük.</p>
{{cancel_reason_block}}
<p>Ha online fizettél, az összeget a lemondási és visszatérítési feltételek szerint térítjük vissza. Ha kérdésed van, hívj minket: <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>
HTML,
    ],
    'order_reminder' => [
        'subject' => 'Holnap veszed át a(z) {{order_number}} rendelést',
        'body' => '<h1>{{customer_first_name}}, holnap találkozunk!</h1><p>A(z) <strong>{{order_number}}</strong> rendelésed erre az időpontra készül el:</p><p class="box"><strong>{{pickup_when}}</strong><br>{{fulfillment_label}}{{address_block}}</p>{{items_table}}{{totals_table}}<p>{{payment_info}}</p><p><a class="btn" href="{{order_url}}">Rendelés megtekintése</a></p><p>Ha közbejön valami, hívj minket: <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
    ],
    'order_review' => [
        'subject' => 'Milyen volt, {{customer_first_name}}?',
        'body' => '<h1>Milyen volt?</h1><p>Reméljük, ízlett a(z) <strong>{{order_number}}</strong> rendelés. Ha van két perced, mondd el a véleményed: segít nekünk és azoknak is, akik keresnek minket.</p><p><a class="btn" href="{{review_url}}">Írj értékelést</a></p><p>Köszönjük, hogy a FUMURI-t választottad.</p><p style="font-size:13px;color:#8a8079">Azért kapod ezt az üzenetet, mert hozzájárultál, hogy üzeneteket küldjünk neked. <a href="{{unsubscribe_url}}">Nem kérek több ilyen üzenetet</a>.</p>',
    ],
    'reservation_received' => [
        'subject' => 'Megkaptuk a FUMURI asztalfoglalási kérésedet',
        'body' => '<h1>Köszönjük, {{first_name}}!</h1><p>Megkaptuk a kérésedet. Amint visszaigazoljuk, e-mailben értesítünk.</p><p class="box"><strong>{{kind_label}}</strong><br>{{when}}<br>{{guests}} fő</p>{{notes_block}}<p><a class="btn" href="{{status_url}}">Foglalás megtekintése</a></p><p>Kérdésed van? Hívj minket: <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
    ],
    'reservation_confirmed' => [
        'subject' => 'A FUMURI asztalfoglalásodat visszaigazoltuk',
        'body' => '<h1>Várunk, {{first_name}}!</h1><p>A foglalásodat visszaigazoltuk.</p><p class="box"><strong>{{kind_label}}</strong><br>{{when}}<br>{{guests}} fő</p>{{admin_note_block}}<p><a class="btn" href="{{status_url}}">Foglalás megtekintése vagy lemondása</a></p><p>Ha késel, vagy mégsem tudsz eljönni, jelezd nekünk ezen a számon: <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
    ],
    'reservation_declined' => [
        'subject' => 'A FUMURI asztalfoglalási kérésedről',
        'body' => '<h1>Sajnáljuk, {{first_name}}</h1><p>A kért foglalást nem tudjuk teljesíteni.</p><p class="box"><strong>{{kind_label}}</strong><br>{{when}}<br>{{guests}} fő</p>{{admin_note_block}}<p>Hívj minket ezen a számon: <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>, és együtt keresünk másik időpontot.</p>',
    ],
    'catering_received' => [
        'subject' => 'Megkaptuk a cateringkérésedet',
        'body' => '<h1>Köszönjük, {{first_name}}!</h1><p>Megkaptuk az ajánlatkérésedet. A végleges ajánlattal e-mailben jelentkezünk.</p><p class="box"><strong>{{event_label}}</strong><br>{{when}}<br>{{guests}} fő · {{fulfillment_label}}</p>{{items_block}}{{notes_block}}<p><a class="btn" href="{{status_url}}">Kérés megtekintése</a></p>',
    ],
    'catering_offer' => [
        'subject' => 'FUMURI ajánlat a rendezvényedre',
        'body' => '<h1>Elkészült az ajánlatod</h1><p class="box"><strong>{{event_label}}</strong><br>{{when}}<br>{{guests}} fő · {{fulfillment_label}}</p>{{items_block}}<p style="font-size:20px"><strong>Ajánlati ár: {{offer}}</strong></p>{{offer_note_block}}<p><a class="btn" href="{{status_url}}">Ajánlat elfogadása vagy elutasítása</a></p><p>Kérdésed van? Hívj minket: <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
    ],
    'club_link' => [
        'subject' => 'A FUMURI Club belépési hivatkozásod',
        'body' => '<h1>Szia, {{first_name}}!</h1><p>Kattints az alábbi gombra, hogy belépj a FUMURI Club fiókodba. A hivatkozás 30 percig érvényes, és csak egyszer használható.</p><p><a class="btn" href="{{login_url}}">Belépés a FUMURI Clubba</a></p><p>Ha nem te kérted ezt a hivatkozást, hagyd figyelmen kívül ezt az üzenetet.</p>',
    ],
    'gift_card_buyer' => [
        'subject' => 'A(z) {{amount}} értékű FUMURI ajándékkártyád',
        'body' => '<h1>Köszönjük, {{buyer_first_name}}!</h1><p>A fizetést visszaigazoltuk. Lent találod az ajándékkártyát.</p><p class="box" style="text-align:center"><span style="font-size:13px;color:#8a8079">A kártya kódja</span><br><strong style="font-size:22px;letter-spacing:1px">{{code}}</strong><br>Érték: <strong>{{amount}}</strong>{{expires_block}}</p><p>Így használhatod: belépsz a <a href="{{club_url}}">FUMURI Clubba</a> (ingyenes fiók, e-mail-címmel), beírod a kódot a „Van ajándékkártyád?” részben, az érték pedig a pénztárcádba kerül, és a rendelések fizetésekor levonódik.</p><p><a class="btn" href="{{card_url}}">Kártya megtekintése és nyomtatása</a></p>{{recipient_block}}',
    ],
    'gift_card_recipient' => [
        'subject' => '{{buyer_name}} FUMURI ajándékkártyát küldött neked',
        'body' => '<h1>Ajándékkártyát kaptál</h1><p><strong>{{buyer_name}}</strong> FUMURI ajándékkártyát küldött neked.</p>{{message_block}}<p class="box" style="text-align:center"><span style="font-size:13px;color:#8a8079">A kártya kódja</span><br><strong style="font-size:22px;letter-spacing:1px">{{code}}</strong><br>Érték: <strong>{{amount}}</strong>{{expires_block}}</p><p>Így használhatod: belépsz a <a href="{{club_url}}">FUMURI Clubba</a> (ingyenes fiók, e-mail-címmel), beírod a kódot a „Van ajándékkártyád?” részben, az érték pedig a pénztárcádba kerül, és a rendelések fizetésekor levonódik.</p><p><a class="btn" href="{{card_url}}">Kártya megtekintése</a></p>',
    ],
];
