<?php
namespace App\Core;

/** Tầng View: render template PHP trong layout. */
class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $content = self::capture($view, $data);
        if ($layout === null) return $content;
        return self::capture($layout, $data + ['content' => $content]);
    }

    private static function capture(string $view, array $data): string
    {
        $file = APP_PATH . '/Views/' . $view . '.php';
        if (!is_file($file)) throw new \RuntimeException("Không tìm thấy view $view");
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string)ob_get_clean();
    }
}
