<?php
declare(strict_types=1);

namespace Fumuri\Core;

final class Response
{
    public static function html(string $html, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }

    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        exit;
    }

    public static function redirect(string $to, int $status = 302): never
    {
        // Doar redirectionari interne sau catre adrese construite de server.
        header('Location: ' . str_replace(["\r", "\n"], '', $to), true, $status);
        exit;
    }

    public static function text(string $body, string $type = 'text/plain', int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: ' . $type . '; charset=utf-8');
        echo $body;
        exit;
    }

    public static function download(string $content, string $filename, string $type = 'application/octet-stream'): never
    {
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: no-store');
        echo $content;
        exit;
    }

    public static function notFound(): never
    {
        http_response_code(404);
        echo View::render('public/error', [
            'code' => 404,
            'seo' => ['title' => t('error.404.title'), 'noindex' => true],
        ], 'layouts/public');
        exit;
    }

    public static function error(int $code, string $message = ''): never
    {
        http_response_code($code);
        echo View::render('public/error', [
            'code' => $code,
            'message' => $message,
            'seo' => ['title' => 'Eroare ' . $code, 'noindex' => true],
        ], 'layouts/public');
        exit;
    }

    /** Antete de securitate aplicate fiecarui raspuns. */
    public static function securityHeaders(bool $admin = false): void
    {
        $nonce = App::nonce();
        $csp = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "img-src 'self' data: https:",
            "font-src 'self'",
            "style-src 'self' 'unsafe-inline'",
            "form-action 'self' https://checkout.stripe.com",
        ];
        if ($admin) {
            $csp[] = "script-src 'self' 'nonce-{$nonce}'";
            $csp[] = "connect-src 'self'";
        } else {
            $csp[] = "script-src 'self' 'nonce-{$nonce}' https://www.googletagmanager.com https://connect.facebook.net";
            $csp[] = "connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com https://*.g.doubleclick.net https://www.google.com https://www.facebook.com";
            $csp[] = "frame-src https://www.googletagmanager.com https://www.google.com https://td.doubleclick.net";
        }
        header('Content-Security-Policy: ' . implode('; ', $csp));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), camera=(), microphone=(), payment=(self)');
        header('Cross-Origin-Opener-Policy: same-origin');
        if (App::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
        header_remove('X-Powered-By');
    }
}
