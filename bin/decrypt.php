<?php
/**
 * Turns an "encrypted" players export into a readable one. Works on its own: copy this
 * file anywhere with PHP. You need the DATA_KEY that was in .env.
 *
 *   php decrypt.php encrypted.csv readable.csv
 *
 * The key is read from the DATA_KEY environment variable, or asked for, so it does not
 * end up in the command history.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
if ($argc !== 3) {
    exit("Usage: php decrypt.php encrypted.csv readable.csv\n");
}
$hex = getenv('DATA_KEY') ?: '';
if ($hex === '') {
    echo 'DATA_KEY: ';
    $hex = trim((string) fgets(STDIN));
}
if (strlen($hex) !== 64 || !ctype_xdigit($hex)) {
    exit("The key must be 64 hex characters.\n");
}
$key = hex2bin($hex);
$in = fopen($argv[1], 'r') ?: exit("Cannot open {$argv[1]}\n");
$out = fopen($argv[2], 'w') ?: exit("Cannot write {$argv[2]}\n");
$failed = 0;
while (($row = fgetcsv($in, null, ',', '"', '')) !== false) {
    foreach ($row as &$cell) {
        if (str_starts_with((string) $cell, 'v1:')) {
            $blob = (string) base64_decode(substr($cell, 3), true);
            $plain = openssl_decrypt(substr($blob, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($blob, 0, 12), substr($blob, 12, 16));
            if ($plain === false) {
                $failed++;
            } else {
                // Stop spreadsheet programs treating a typed value as a formula.
                $cell = preg_match('/^[=+\-@]/', $plain) ? "'$plain" : $plain;
            }
        }
    }
    unset($cell);
    fputcsv($out, $row, ',', '"', '');
}
echo $failed ? "$failed values could not be decrypted: wrong key?\n" : "Done: {$argv[2]}\n";
