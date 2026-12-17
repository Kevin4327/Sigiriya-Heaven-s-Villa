# cPanel Git™ Deployment & AutoSSL Guide — Sigiri Heaven Villa

## 1. DNS Records
Point these records to your cPanel server IP:
- `A` record: `sigiriheavenvilla.com` → `<cpanel-server-ip>`
- `A` record: `www.sigiriheavenvilla.com` → `<cpanel-server-ip>`
- `A` record: `app.sigiriheavenvilla.com` → `<cpanel-server-ip>`

## 2. Subdomain for Booking Engine (`app.sigiriheavenvilla.com`)
1. In **cPanel → Domains**, create `app.sigiriheavenvilla.com` with Document Root `/home/<cpanel-user>/app.sigiriheavenvilla.com/public`.
2. Ensure **PHP 8.2+** with `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, and `json` extensions enabled in **cPanel → Select PHP Version**.

## 3. Deploy via cPanel Git™ Version Control
1. Open **cPanel → Git™ Version Control → Create**.
2. Clone URL: `https://github.com/Kevin4327/Sigiriya-Heaven-s-Villa.git` (branch `main`).
3. Click **Manage → Pull or Deploy → Deploy HEAD Commit** (uses `.cpanel.yml` to sync `public/` to `public_html/` and `booking-engine/` to `app.sigiriheavenvilla.com/`).
4. On the server (via **cPanel → Terminal** or SSH), finish the Laravel booking engine setup once:
   ```bash
   cd ~/app.sigiriheavenvilla.com
   composer install --no-dev --optimize-autoloader
   touch database/database.sqlite
   php artisan migrate --seed --force
   php artisan config:cache
   ```

## 4. SSL & Auto-Renew SSL (AutoSSL)
1. In **cPanel → SSL/TLS Status**, select `sigiriheavenvilla.com`, `www.sigiriheavenvilla.com`, and `app.sigiriheavenvilla.com`.
2. Click **Run AutoSSL**. cPanel's AutoSSL (Sectigo / Let's Encrypt) issues free SSL certificates and **automatically renews** them before expiry.
3. `public/.htaccess` and `booking-engine/public/.htaccess` already force HTTP → HTTPS (`301`) redirects.
