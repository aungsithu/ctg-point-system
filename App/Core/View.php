<?php
namespace App\Core;

class View
{
    private static ?string $layout = null;
    private static array $sections = [];
    private static ?string $currentSection = null;

    public static function render(string $name, array $data = []): string
    {
        self::$layout = null;
        self::$sections = [];
        self::$currentSection = null;

        $file = VIEWS_PATH . '/' . str_replace(['.', '/'], '/', $name) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $name");
        }

        $view = new self();
        $content = $view->renderFile($file, $data);

        if (self::$layout !== null) {
            $layoutFile = VIEWS_PATH . '/' . str_replace(['.', '/'], '/', self::$layout) . '.php';
            if (!is_file($layoutFile)) {
                throw new \RuntimeException("Layout not found: " . self::$layout);
            }
            self::$sections['content'] = self::$sections['content'] ?? $content;
            $data['sections'] = self::$sections;
            return $view->renderFile($layoutFile, $data);
        }

        return $content;
    }

    // Runs a PHP file in an object context so $this works inside the view
    private function renderFile(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return ob_get_clean();
    }

    // Static API (for old views: View::extend('layouts.app'))
    public static function extend(string $layout): void { self::$layout = $layout; }
    public static function section(string $name): void { self::$currentSection = $name; ob_start(); }
    public static function endSection(): void
    {
        if (self::$currentSection !== null) {
            self::$sections[self::$currentSection] = ob_get_clean();
            self::$currentSection = null;
        }
    }
    public static function yield(string $name, string $default = ''): string
    {
        return self::$sections[$name] ?? $default;
    }

    // Instance API forwarder — $this->extend(), $this->section(), etc.
    public function __call(string $method, array $args)
    {
        if (in_array($method, ['extend', 'section', 'endSection', 'yield'], true)) {
            return self::$method(...$args);
        }
        throw new \BadMethodCallException("Unknown view method: $method");
    }
}