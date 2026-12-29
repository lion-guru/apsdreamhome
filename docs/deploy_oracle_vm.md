# Oracle Cloud Always Free VM — Deploy Checklist (apsdreamhome)

Goal: remove PC dependency by hosting PHP+MySQL+project on one always-free VM. This is the *real* deploy path (better than DB-only cloud).

## 0) What you need (manual, I cannot do these)
- Oracle Cloud account (phone + card verification; free tier).
- Create an **Always Free** compute VM (Ubuntu 22.04/24.04 recommended). Pick a region with free capacity.
- Open ports in OCI security list **and** VM firewall: `22` (SSH), `80`, `443`.
- (Optional but right) point `apsdreamhome.com` DNS A record to VM public IP.

## 1) Server stack (match current)
- PHP **8.2** + extensions: mysqli/pdo_mysql, mbstring, curl, gd, zip, intl, xml, fileinfo, openssl
- MariaDB/MySQL (current local: MariaDB 10.4) — MySQL 8 works but test first.
- Apache2 with `mod_rewrite` enabled (project uses `.htaccess`).
- Composer, Node.js (only if `whatsapp-service`/node jobs needed).

Ubuntu quick install (example):
```bash
sudo apt update && sudo apt install -y apache2 mariadb-server \
  php8.2 php8.2-mysql php8.2-mbstring php8.2-curl php8.2-gd php8.2-zip php8.2-intl php8.2-xml \
  composer git unzip
sudo a2enmod rewrite
```

## 2) Put the code on the server
- Clone/copy repo to e.g. `/var/www/apsdreamhome`.
- Apache vhost `DocumentRoot /var/www/apsdreamhome` (or `public/` only if you restructure — current app serves from root with `.htaccess`).
- AllowOverrides All for the vhost; restart Apache.
- `composer install --no-dev` in project root.
- Writable dirs: `storage/`, `uploads/`, `logs/`, `cache/`, `backups/`.

## 3) Database migrate
On PC (already done today): `backups/db/apsdreamhome_2026-12-28_21-49-39.sql.zip` (full dump). Take a fresh dump before real migration:
```powershell
powershell -ExecutionPolicy Bypass -File scripts\backup_db.ps1
```
On VM:
```bash
mysql -u root -p -e "CREATE DATABASE apsdreamhome CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
unzip apsdreamhome_*.sql.zip
mysql -u root -p apsdreamhome < apsdreamhome_*.sql
```

## 4) Configure app
Set env / edit `config/database.php` values (it already reads env):
- `DB_HOST=127.0.0.1` (on the VM), `DB_DATABASE=apsdreamhome`, `DB_USERNAME`, `DB_PASSWORD`
- `APP_URL=https://apsdreamhome.com` (or the VM IP temporarily)

Also review: `config/app.php`, `config/bootstrap.php` (BASE_URL), mail/firebase/google/whatsapp configs, and any hardcoded localhost URLs.

## 5) SSL + domain
- `certbot --apache -d apsdreamhome.com -d www.apsdreamhome.com`
- Force HTTPS in Apache/vhost.

## 6) Mobile app cutover
- Rebuild APK with `--dart-define=API_BASE_URL=https://apsdreamhome.com` (and no local-only dependency).
- Verify `/api/health` and `/api/v2/mobile/*` on the domain.

## 7) Cron / background jobs
- Recreate Windows Task Scheduler jobs as Linux cron (`crontab -e`) for backup/cleanup/commission jobs (see `scripts/`, `cron/`).

## 8) Post-go-live
- Enable automated DB backups on VM (`scripts/backup_db.sh` / cron) + off-VM copy.
- Confirm file permissions, logs rotation, firewall, fail2ban.

## Notes / caveats
- Free-tier VM capacity can be scarce in some regions; keep the PC as fallback until stable.
- 236 MB DB / 1203 tables — fine for MySQL/MariaDB.
- Test on VM IP first, then switch DNS.
