<?php
declare(strict_types=1);

namespace Fumuri\Core;

/** Jurnal de audit pentru actiunile din administrare. */
final class Audit
{
    public static function log(string $action, ?string $entity = null, int|string|null $entityId = null, array $meta = [], ?int $adminId = null): void
    {
        try {
            App::db()->insert('audit_log', [
                'admin_id' => $adminId ?? (Session::exists() ? ((int)Session::get('admin_id', 0) ?: null) : null),
                'action' => mb_substr($action, 0, 80),
                'entity' => $entity,
                'entity_id' => $entityId !== null ? (string)$entityId : null,
                'meta' => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR) : null,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            App::log('error', 'Audit log failed: ' . $e->getMessage());
        }
    }
}
