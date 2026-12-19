# Free hosting on InfinityFree with automatic upload from GitHub

After this is set up, you save a change, press **Commit** and **Push** in GitHub Desktop, and the
site updates a few minutes later (watch the repository's **Actions** tab). Menu names on
InfinityFree and GitHub may differ a little from the ones here.

## 1. GitHub (GitHub Desktop)

1. **File → Add local repository** → choose `E:\assoment pr\techquest`.
2. **Publish repository**. Keep **Keep this code private** ticked.

The first run under **Actions** will fail at "deploy" until step 3 is done. That is expected.

## 2. InfinityFree

1. Create an account at infinityfree.com and a hosting account (choose a free subdomain, or your own domain).
2. Turn on the free SSL certificate, so the site opens with `https://`.
3. In the control panel, open **MySQL Databases** and create a database. Note the host name,
   database name, user and password shown.
4. Note the **FTP details** (host, user, password).

## 3. GitHub secrets

In the repository on github.com: **Settings → Secrets and variables → Actions → New repository secret**:
`FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`. Type them there only; never put them in a file.

Then **Actions → Test and deploy → Run workflow**.

## 4. The .env file on the server

In InfinityFree's File Manager, inside `htdocs`, create a file named `.env`:

    APP_ENV=production
    APP_DEBUG=0
    APP_URL=https://YOUR-ADDRESS
    APP_TIMEZONE=Asia/Colombo
    DATA_KEY=64-hex-characters
    INSTALL_KEY=a-long-random-text-of-your-own
    DB_HOST=from-the-control-panel
    DB_PORT=3306
    DB_NAME=from-the-control-panel
    DB_USER=from-the-control-panel
    DB_PASS=from-the-control-panel

Make a new `DATA_KEY` for the live site, on your PC, and keep a copy somewhere safe:

    php -r "echo bin2hex(random_bytes(32));"

## 5. Set up

Open `https://YOUR-ADDRESS/install`, enter the installation key and your admin email and password.
Then **delete the INSTALL_KEY line** from `.env`.

Check that `https://YOUR-ADDRESS/.env` shows "Page not found". Sign in at `/admin`, check test mode
is off, and download the QR under **Game QR code**.

## Limits to know

Free hosting has daily visit limits and no uptime promise; a busy event day can get the site
suspended for a while. Player data is personal data: if the campaign matters, move to paid hosting
or your own server.
