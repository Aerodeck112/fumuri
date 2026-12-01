<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Sabloane PHP simple. Regula: orice valoare dinamica se afiseaza cu e().
 */
final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function shared(string $key, mixed $default = null): mixed
    {
        return self::$shared[$key] ?? $default;
    }

    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $data = [...self::$shared, ...$data];
        $content = self::partial($template, $data);
        if ($layout !== null) {
            $data['content'] = $content;
            $content = self::partial($layout, $data);
        }
        return $content;
    }

    public static function partial(string $template, array $data = []): string
    {
        $file = App::root('app/views/' . $template . '.php');
        if (!is_file($file)) {
            throw new \RuntimeException('Sablon inexistent: ' . $template);
        }
        $data = [...self::$shared, ...$data];
        return (static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                include $__file;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
            return (string)ob_get_clean();
        })($file, $data);
    }

    /** JSON sigur pentru includere intr-un <script>. */
    public static function json(mixed $data): string
    {
        return (string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
