<?php
namespace App\Core;

final class View
{
    public static function render(string $name, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $content = self::partial($name, $data);
        if ($layout === null) {
            return $content;
        }
        return self::partial($layout, $data + ['content' => $content]);
    }

    public static function partial(string $name, array $data = []): string
    {
        $__file = BASE_PATH . "/app/Views/$name.php";
        extract($data, EXTR_SKIP);
        ob_start();
        require $__file;
        return (string) ob_get_clean();
    }
}
