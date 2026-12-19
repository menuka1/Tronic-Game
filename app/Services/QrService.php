<?php
namespace App\Services;

require_once BASE_PATH . '/app/Lib/qrcode.php';

/** QR images built with Kazuhiko Arase's MIT library (app/Lib/qrcode.php). */
final class QrService
{
    public static function svg(string $text, int $module = 8, int $margin = 4): string
    {
        $qr = \QRCode::getMinimumQRCode($text, QR_ERROR_CORRECT_LEVEL_M);
        $n = $qr->getModuleCount();
        $size = ($n + $margin * 2) * $module;
        $path = '';
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($qr->isDark($r, $c)) {
                    $path .= 'M' . (($c + $margin) * $module) . ' ' . (($r + $margin) * $module) . "h{$module}v{$module}h-{$module}z";
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '">'
            . '<rect width="100%" height="100%" fill="#fff"/><path d="' . $path . '" fill="#000"/></svg>';
    }
}
