# Deployment

Upload everything **except** `.env`, `dev-accounts.local.txt`, `tests/`, `docker-compose.yml`,
`.gitignore` and the files inside `storage/` (keep the folders and `storage/.htaccess`).

Point the domain's document root at `public/`. If the host only allows the project folder, the root
`.htaccess` forwards requests into `public/`.

- PHP 8.2+ with `pdo_mysql mbstring openssl zip`; `display_errors=Off`
- Apache with `mod_rewrite` and `AllowOverride All`; HTTPS
- `.env`: `APP_ENV=production`, `APP_DEBUG=0`, the real `APP_URL`, a fresh `DATA_KEY`
- Run `php bin/install.php --email=...`
- Daily backup of the database. Keep `.env` (the key) in a separate safe place.
- Behind a CDN or proxy, configure `mod_remoteip`, or every visitor looks like one network.

## Before printing the QR code

1. `/.env` and `/storage/logs/app.log` must not show anything.
2. Download the QR from the admin panel and check its address is your live https one.
3. Scan it with an Android phone and an iPhone, play through and check the sound.
4. Redeem the code in the admin panel.
5. Check prize limits and offer terms, and have the terms and privacy pages reviewed.
6. At a venue where everyone shares one Wi-Fi, consider turning network blocking off.
