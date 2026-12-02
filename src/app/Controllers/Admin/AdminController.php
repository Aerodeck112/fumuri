<?php
declare(strict_types=1);

namespace Fumuri\Controllers\Admin;

use Fumuri\Core\Audit;
use Fumuri\Core\Auth;
use Fumuri\Core\Response;
use Fumuri\Core\Session;
use Fumuri\Core\View;

/**
 * Baza controlerelor din FUMURI Control Center.
 * Accesul (autentificare + permisiuni) este verificat in rute, prin middleware.
 */
abstract class AdminController
{
    /** Meniul lateral: [sectiune => [[eticheta, cale, permisiune], ...]] */
    public const NAV = [
        'Operațional' => [
            ['Panou principal', '', 'dashboard'],
            ['Comenzi', 'comenzi', 'orders'],
            ['Comenzile zilei', 'azi', 'staff'],
            ['Listă de producție', 'comenzi/productie', 'orders'],
            ['Rezervări', 'rezervari', 'reservations'],
            ['Catering', 'catering', 'catering'],
            ['Capacitate și intervale', 'capacitate', 'schedule'],
        ],
        'Catalog' => [
            ['Produse', 'produse', 'catalog'],
            ['Categorii', 'categorii', 'catalog'],
            ['Opțiuni suplimentare', 'optiuni', 'catalog'],
            ['Fotografii', 'fotografii', 'catalog'],
        ],
        'Vânzări' => [
            ['Rapoarte', 'rapoarte', 'reports'],
            ['Campanii sezoniere', 'campanii', 'promotions'],
            ['Promoții și cupoane', 'promotii', 'promotions'],
            ['FUMURI Club', 'club', 'club'],
            ['Clienți', 'clienti', 'customers'],
            ['Plăți', 'plati', 'payments'],
        ],
        'Conținut' => [
            ['Pagini', 'pagini', 'content'],
            ['Texte prima pagină', 'continut', 'content'],
            ['Traduceri', 'traduceri', 'content'],
            ['Emailuri și notificări', 'emailuri', 'emails'],
            ['SEO', 'seo', 'seo'],
            ['Marketing', 'marketing', 'marketing'],
            ['Campanii email', 'newsletter', 'marketing'],
        ],
        'Sistem' => [
            ['Program restaurant', 'program', 'schedule'],
            ['Setări generale', 'setari', 'settings'],
            ['Utilizatori și roluri', 'utilizatori', 'users'],
            ['Securitate', 'securitate', 'security'],
            ['Mentenanță', 'mentenanta', 'maintenance'],
            ['Backup', 'backup', 'backup'],
            ['Actualizări', 'actualizari', 'updates'],
        ],
    ];

    /** Afiseaza un sablon din app/views/admin in layout-ul de administrare. */
    protected function view(string $template, array $data = []): string
    {
        return View::render('admin/' . $template, $data + [
            'flashes' => Session::pullFlash(),
            'me' => Auth::user(),
        ], 'layouts/admin');
    }

    /** Redirectioneaza in administrare, optional cu un mesaj. */
    protected function to(string $path, ?string $message = null, string $type = 'success'): never
    {
        if ($message !== null) {
            Session::flash($type, $message);
        }
        Response::redirect(admin_url($path));
    }

    /** Intoarce la formular cu eroare si valorile introduse. */
    protected function fail(string $path, string $message, array $input = []): never
    {
        Session::flash('error', $message);
        if ($input) {
            Session::flashInput($input);
        }
        Response::redirect(admin_url($path));
    }

    protected function audit(string $action, ?string $entity = null, int|string|null $id = null, array $meta = []): void
    {
        Audit::log($action, $entity, $id, $meta);
    }

    /** Valoare veche a formularului (dupa o eroare) sau valoarea din baza de date. */
    protected function old(): array
    {
        return Session::pullOld();
    }

    /** Converteste "2026-12-21T20:00" (input datetime-local) in format SQL sau null. */
    protected function dt(?string $v): ?string
    {
        $v = trim((string)$v);
        if ($v === '') {
            return null;
        }
        $ts = strtotime($v);
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }

    protected function date(?string $v): ?string
    {
        $v = trim((string)$v);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
    }

    /** Curata HTML-ul introdus de administrator (pagini): permite doar taguri de formatare. */
    protected function cleanHtml(string $html): string
    {
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|button|link|meta)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = strip_tags($html, '<p><br><h2><h3><h4><ul><ol><li><strong><b><em><i><u><a><blockquote><table><thead><tbody><tr><th><td><hr><mark><span><small>');
        // Elimina atributele de tip on* si URL-urile javascript:
        $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html) ?? '';
        $html = preg_replace('/(href|src)\s*=\s*(["\']?)\s*(javascript|data|vbscript):/i', '$1=$2#', $html) ?? '';
        return trim($html);
    }
}
