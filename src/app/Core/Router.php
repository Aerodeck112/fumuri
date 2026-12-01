<?php
declare(strict_types=1);

namespace Fumuri\Core;

/**
 * Router cu rute curate: /produs/{slug}. Middleware declarativ pe ruta.
 */
final class Router
{
    /** @var array<int, array{0:string,1:string,2:array,3:array}> */
    private array $routes = [];
    private array $groupMw = [];
    private string $groupPrefix = '';

    public function get(string $pattern, array $handler, array $mw = []): void
    {
        $this->add('GET', $pattern, $handler, $mw);
    }

    public function post(string $pattern, array $handler, array $mw = []): void
    {
        $this->add('POST', $pattern, $handler, $mw);
    }

    public function add(string $method, string $pattern, array $handler, array $mw = []): void
    {
        $this->routes[] = [$method, $this->groupPrefix . $pattern, $handler, [...$this->groupMw, ...$mw]];
    }

    public function group(string $prefix, array $mw, callable $fn): void
    {
        [$pp, $pm] = [$this->groupPrefix, $this->groupMw];
        $this->groupPrefix .= $prefix;
        $this->groupMw = [...$this->groupMw, ...$mw];
        $fn($this);
        [$this->groupPrefix, $this->groupMw] = [$pp, $pm];
    }

    /** @return array{0:array,1:array,2:array}|null [handler, params, middleware] */
    public function match(string $method, string $path): ?array
    {
        if ($method === 'HEAD') {
            $method = 'GET';
        }
        foreach ($this->routes as [$m, $pattern, $handler, $mw]) {
            if ($m !== $method) {
                continue;
            }
            $pattern = rtrim($pattern, '/') ?: '/';
            // {nume} sau {nume:regex} (regex-ul poate contine acolade, ex. [a-f0-9]{40})
            $regex = preg_replace_callback('/\\{(\\w+)(?::((?:[^{}]|\\{[^{}]*\\})+))?\\}/', static function ($mm) {
                return '(?P<' . $mm[1] . '>' . ($mm[2] ?? '[^/]+') . ')';
            }, $pattern);
            if (preg_match('#^' . $regex . '$#u', $path, $found)) {
                $params = array_filter($found, 'is_string', ARRAY_FILTER_USE_KEY);
                return [$handler, $params, $mw];
            }
        }
        return null;
    }
}
