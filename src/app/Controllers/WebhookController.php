<?php
declare(strict_types=1);

namespace Fumuri\Controllers;

use Fumuri\Core\App;
use Fumuri\Core\Request;
use Fumuri\Core\Response;
use Fumuri\Services\Stripe;

final class WebhookController extends Controller
{
    /**
     * Webhook Stripe. Cererea este acceptata doar daca semnatura HMAC este valida.
     * Raspuns 2xx = eveniment preluat; orice altceva face ca Stripe sa reincerce.
     */
    public function stripe(Request $req): never
    {
        $payload = (string)file_get_contents('php://input', false, null, 0, 1048576);
        $event = Stripe::verifyWebhook($payload, $req->header('Stripe-Signature'), Stripe::webhookSecret());
        if ($event === null) {
            App::log('payments', 'Webhook respins: semnatura invalida', ['ip' => $req->ip()]);
            Response::json(['ok' => false, 'error' => 'invalid signature'], 400);
        }
        try {
            $msg = Stripe::handleEvent($event);
        } catch (\Throwable $e) {
            App::log('payments', 'Eroare la procesarea webhook-ului ' . $event['id'] . ': ' . $e->getMessage());
            Response::json(['ok' => false], 500);
        }
        App::log('payments', 'Webhook ' . $event['type'] . ' ' . $event['id'] . ': ' . $msg);
        Response::json(['ok' => true, 'result' => $msg]);
    }
}
