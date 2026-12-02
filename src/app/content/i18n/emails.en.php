<?php
/**
 * Traducerile implicite in engleza ale emailurilor trimise clientilor.
 * Cheia este cheia sablonului din email_templates. Variabilele {{...}} se pastreaza exact ca in sablonul in romana.
 * Sabloanele pentru restaurant (admin_*, contact_message) nu se traduc.
 */
return [
    'order_received' => [
        'subject' => 'Your FUMURI order {{order_number}} has been received',
        'body' => <<<'HTML'
<h1>Thank you, {{customer_first_name}}!</h1>
<p>We have received your order <strong>{{order_number}}</strong>. We are preparing it for:</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
{{items_table}}
{{totals_table}}
<p><strong>Payment:</strong> {{payment_info}}</p>
{{notes_block}}
<p><a class="btn" href="{{order_url}}">View your order</a></p>
<p>Need to change something? Call us on <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>
HTML,
    ],
    'order_paid' => [
        'subject' => 'Payment for order {{order_number}} has been confirmed',
        'body' => <<<'HTML'
<h1>Payment confirmed</h1>
<p>We have received your payment of <strong>{{paid_amount}}</strong> for order <strong>{{order_number}}</strong>.</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
{{items_table}}
{{totals_table}}
<p><strong>Payment:</strong> {{payment_info}}</p>
<p><a class="btn" href="{{order_url}}">View your order</a></p>
HTML,
    ],
    'order_ready' => [
        'subject' => 'Your FUMURI order {{order_number}} is ready',
        'body' => <<<'HTML'
<h1>Your order is ready</h1>
<p>{{customer_first_name}}, order <strong>{{order_number}}</strong> is waiting for you.</p>
<p class="box"><strong>{{fulfillment_label}}</strong><br>{{pickup_when}}{{address_block}}</p>
<p><strong>Payment:</strong> {{payment_info}}</p>
<p>You can reach us on <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>
HTML,
    ],
    'order_cancelled' => [
        'subject' => 'FUMURI order {{order_number}} has been cancelled',
        'body' => <<<'HTML'
<h1>Your order has been cancelled</h1>
<p>Order <strong>{{order_number}}</strong> has been cancelled.</p>
{{cancel_reason_block}}
<p>If you paid online, the amount is refunded in line with the cancellation and refund conditions. If you have any questions, call us on <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>
HTML,
    ],
    'order_reminder' => [
        'subject' => 'Tomorrow you collect order {{order_number}}',
        'body' => '<h1>{{customer_first_name}}, see you tomorrow!</h1><p>Your order <strong>{{order_number}}</strong> will be ready for:</p><p class="box"><strong>{{pickup_when}}</strong><br>{{fulfillment_label}}{{address_block}}</p>{{items_table}}{{totals_table}}<p>{{payment_info}}</p><p><a class="btn" href="{{order_url}}">View your order</a></p><p>If anything comes up, call us on <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
    ],
    'order_review' => [
        'subject' => 'How was it, {{customer_first_name}}?',
        'body' => '<h1>How was it?</h1><p>We hope you enjoyed order <strong>{{order_number}}</strong>. If you have two minutes, tell us what you think: it helps us and the people looking for us.</p><p><a class="btn" href="{{review_url}}">Write a review</a></p><p>Thank you for choosing FUMURI.</p><p style="font-size:13px;color:#8a8079">You are receiving this message because you agreed to receive communications from us. <a href="{{unsubscribe_url}}">I no longer want these messages</a>.</p>',
    ],
    'reservation_received' => [
        'subject' => 'We have received your reservation request at FUMURI',
        'body' => '<h1>Thank you, {{first_name}}!</h1><p>We have received your request. We will let you know by email as soon as we confirm it.</p><p class="box"><strong>{{kind_label}}</strong><br>{{when}}<br>{{guests}} guests</p>{{notes_block}}<p><a class="btn" href="{{status_url}}">View your reservation</a></p><p>Questions? Call us on <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
    ],
    'reservation_confirmed' => [
        'subject' => 'Your reservation at FUMURI is confirmed',
        'body' => '<h1>We look forward to seeing you, {{first_name}}!</h1><p>Your reservation is confirmed.</p><p class="box"><strong>{{kind_label}}</strong><br>{{when}}<br>{{guests}} guests</p>{{admin_note_block}}<p><a class="btn" href="{{status_url}}">View or cancel your reservation</a></p><p>If you are running late or can no longer make it, let us know on <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
    ],
    'reservation_declined' => [
        'subject' => 'About your reservation request at FUMURI',
        'body' => '<h1>We are sorry, {{first_name}}</h1><p>We cannot accommodate the reservation you requested.</p><p class="box"><strong>{{kind_label}}</strong><br>{{when}}<br>{{guests}} guests</p>{{admin_note_block}}<p>Call us on <a href="tel:{{business_phone_raw}}">{{business_phone}}</a> and we will find another time together.</p>',
    ],
    'catering_received' => [
        'subject' => 'We have received your catering request',
        'body' => '<h1>Thank you, {{first_name}}!</h1><p>We have received your request for a quote. We will get back to you with the final quote by email.</p><p class="box"><strong>{{event_label}}</strong><br>{{when}}<br>{{guests}} guests · {{fulfillment_label}}</p>{{items_block}}{{notes_block}}<p><a class="btn" href="{{status_url}}">View your request</a></p>',
    ],
    'catering_offer' => [
        'subject' => 'The FUMURI quote for your event',
        'body' => '<h1>Your quote is ready</h1><p class="box"><strong>{{event_label}}</strong><br>{{when}}<br>{{guests}} guests · {{fulfillment_label}}</p>{{items_block}}<p style="font-size:20px"><strong>Quote price: {{offer}}</strong></p>{{offer_note_block}}<p><a class="btn" href="{{status_url}}">Accept or decline the quote</a></p><p>Questions? Call us on <a href="tel:{{business_phone_raw}}">{{business_phone}}</a>.</p>',
    ],
    'club_link' => [
        'subject' => 'Your FUMURI Club sign-in link',
        'body' => '<h1>Hi, {{first_name}}!</h1><p>Press the button below to sign in to your FUMURI Club account. The link is valid for 30 minutes and can be used only once.</p><p><a class="btn" href="{{login_url}}">Sign in to FUMURI Club</a></p><p>If you did not request this link, ignore this message.</p>',
    ],
    'gift_card_buyer' => [
        'subject' => 'Your {{amount}} FUMURI gift card',
        'body' => '<h1>Thank you, {{buyer_first_name}}!</h1><p>The payment has been confirmed. The gift card is below.</p><p class="box" style="text-align:center"><span style="font-size:13px;color:#8a8079">Card code</span><br><strong style="font-size:22px;letter-spacing:1px">{{code}}</strong><br>Value: <strong>{{amount}}</strong>{{expires_block}}</p><p>How to use it: sign in to <a href="{{club_url}}">FUMURI Club</a> (free account, with your email address), enter the code under “Have a gift card?”, and the value goes into your wallet and is deducted when you pay for orders.</p><p><a class="btn" href="{{card_url}}">View and print the card</a></p>{{recipient_block}}',
    ],
    'gift_card_recipient' => [
        'subject' => '{{buyer_name}} has sent you a FUMURI gift card',
        'body' => '<h1>You have received a gift card</h1><p><strong>{{buyer_name}}</strong> has sent you a FUMURI gift card.</p>{{message_block}}<p class="box" style="text-align:center"><span style="font-size:13px;color:#8a8079">Card code</span><br><strong style="font-size:22px;letter-spacing:1px">{{code}}</strong><br>Value: <strong>{{amount}}</strong>{{expires_block}}</p><p>How to use it: sign in to <a href="{{club_url}}">FUMURI Club</a> (free account, with your email address), enter the code under “Have a gift card?”, and the value goes into your wallet and is deducted when you pay for orders.</p><p><a class="btn" href="{{card_url}}">View the card</a></p>',
    ],
];
