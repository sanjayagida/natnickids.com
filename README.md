# Natnickids.com

Children's & Baby Bookstore (Bali, Indonesia). Pure PHP 8.2+ + MySQL, no WordPress/framework.
Retired demo `natnickids.medialpartner.com` redirects (301) to production.
Production: `https://natnickids.com`

## Architecture
- Web root: `public/` (deployed directly to FTP root `/` via GitHub Actions FTPS)
- Router: `public/index.php` -> `public/app/site.php`
- Admin panel: `/admin/` (English UI, session auth + CSRF + rate-limited login)
- Database: auto-migrates and seeds initial catalog/blog from `public/app/seed/seed.json` on first request (`public/app/migrate.php` + `public/app/schema.sql`)
- Uploads: `public/uploads/YYYY/MM/` on server (excluded from Git/FTPS deploy so server uploads are never overwritten)

## Local Development
1. Copy `public/app/config.sample.php` to `public/app/config.local.php` and set your local MySQL credentials.
2. Run PHP built-in server:
   `php -S localhost:8080 -t public public/index.php`
3. When `mail.host` is empty locally, outgoing emails are saved as HTML files in `public/storage/logs/mail/`.

## GitHub Actions Secrets & Variables
Set these in **GitHub Repository -> Settings -> Secrets and variables -> Actions**:

| Name | Type | Description |
|---|---|---|
| `FTP_SERVER` | Secret | FTPS host (e.g. `ftp.medialpartner.com`) |
| `FTP_USERNAME` | Secret | FTP username |
| `FTP_PASSWORD` | Secret | FTP password |
| `DB_HOST` | Secret | MySQL host (default `localhost`) |
| `DB_NAME` | Secret | MySQL database name |
| `DB_USER` | Secret | MySQL username |
| `DB_PASSWORD` | Secret | MySQL password |
| `ADMIN_PASSWORD` | Secret | Initial admin password (used on first run when `admin_users` is empty) |
| `ADMIN_EMAIL` | Variable | Initial admin email (default `info@natnickids.com`) |
| `SITE_URL` | Variable | e.g. `https://natnickids.com` |
| `FTP_SERVER_DIR` | Variable | Remote directory relative to FTP login root (default `/`) |
| `MAIL_HOST` | Secret | Optional SMTP host |
| `MAIL_PORT` | Variable | Optional SMTP port (default `465`) |
| `MAIL_USERNAME` | Secret | Optional SMTP username |
| `MAIL_PASSWORD` | Secret | Optional SMTP password |
| `GOOGLE_CLIENT_ID` | Secret | Optional Google OAuth 2.0 Client ID |
| `GOOGLE_CLIENT_SECRET` | Secret | Optional Google OAuth 2.0 Client Secret |
