# Bugverse 2.0 — Production Readiness Guide

## 1. Environment Configuration (`.env`)
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://bugverse.yourcompany.com`
- Generate a unique `APP_KEY` (`php artisan key:generate`)
- Configure MySQL 8 (`DB_CONNECTION=mysql`, InnoDB, `utf8mb4_unicode_ci`)
- Configure Redis (`CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`)
- Configure SMTP mail (`MAIL_MAILER=smtp`) and production Reverb (`REVERB_SCHEME=https`, `REVERB_PORT=443`)

## 2. Web Server & TLS (Nginx)
- Terminate TLS 1.2/1.3 (HTTPS only) at Nginx/Caddy.
- Proxy `/app` and WebSocket upgrades (`Upgrade`, `Connection`) to Reverb (`127.0.0.1:8080`).
- Disable directory listing and block direct access to `storage/` and `.env`.

## 3. Process Supervision (Supervisor / Systemd)
Run persistent workers:
- **Queue / Horizon**: `php artisan queue:work redis --tries=3 --backoff=30` (or `php artisan horizon`)
- **Reverb WebSocket Server**: `php artisan reverb:start --host=127.0.0.1 --port=8080`
- **Scheduler**: `* * * * * cd /var/www/bugverse && php artisan schedule:run >> /dev/null 2>&1` (runs `bugverse:process-sla-escalations` every 15 minutes)

## 4. Backups & Restoration
- **MySQL Daily Backup**: `mysqldump --single-transaction --routines --triggers bugverse | gzip > /backups/bugverse_$(date +%F).sql.gz`
- **Private Attachments Backup**: Sync `storage/app/private` (`ticket-attachments/`, `release-attachments/`, `chat-attachments/`) daily to encrypted S3/object storage.
- **Restoration**: Decompress SQL dump and import via `mysql bugverse < backup.sql`, restore `storage/app/private`, then run `php artisan optimize:clear`.

## 5. Health Checks, Logging & Rollback
- **Health Endpoint**: `GET /up` returns HTTP `200` when the application is healthy.
- **Log Rotation**: Configure `LOG_CHANNEL=daily` (`LOG_DAILY_DAYS=30`) or logrotate on `storage/logs/laravel.log`.
- **Rollback**: Use atomic release directories (e.g. `/var/www/releases/<timestamp>`) with symlink switch and `php artisan migrate:rollback --step=1` if schema rollback is required.
