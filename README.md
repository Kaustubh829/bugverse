# Bugverse — Where Bugs Meet Their End.

**Tagline:** *Find it. Track it. Fix it. Ship it.*

Bugverse is an enterprise-grade internal **QA Bug Ticketing & Collaboration System** built with Laravel 11, Livewire, Alpine.js, Tailwind CSS, MySQL 8, and Laravel Reverb.

---

## Core Capabilities

- **Dynamic RBAC & Button-Level Permissions**: Powered by `spatie/laravel-permission` with project/team scoping. Roles can be created, edited, cloned, and deleted from the UI. Unauthorized actions are omitted from the DOM and return HTTP `403` on the server.
- **Complete Bug Ticket Lifecycle**: `Draft -> Pending Approval -> Open -> Picked -> Validation (In Progress | Invalid -> QA Head Decision) -> Resolved -> Reverification -> Closed / Reopened`, with `DB::transaction` + `lockForUpdate()` concurrent pick protection, immutable `ticket_status_history`, private attachments, saved filters, List & Kanban views.
- **Dynamic Approval Workflow Engine**: Versioned global or project-scoped workflows supporting triggers (`ticket_raised`, `critical_severity`, `ticket_invalid`, `ticket_resolved`), ordered steps, `sequential` / `any_one_of` / `all_of` modes, reporting manager approvals, SLA escalations, and leave delegations.
- **WhatsApp-Style Real-Time Discussion Groups**: Project-linked chat via Laravel Reverb & Echo with `#PRJ-101` interactive ticket cards, replies, `@mentions`, emoji reactions, read receipts, unread counts, message search, attachments, and soft-delete placeholders.
- **Developer Release Notes**: Changelogs + structured QA Test Guides, revision history, QA publish notifications, and one-click "Raise Ticket from Release".
- **Real Analytics & Exports**: Turnaround percentiles (Avg, Median, P90), Reopen/Invalid rates, aging buckets, developer/QA tables, release-wise bug density & time to first bug, and CSV / Excel (`.xlsx`) / PDF exports.
- **Administration & Immutable Audit Logs**: User management, Permission Matrix, Workflow Builder, Attachment & SLA configuration, Login Audit History, and immutable System Audit Logs.

---

## Local Development Setup

### Prerequisites
- PHP 8.2+ (tested on PHP 8.3.37) with `pdo_mysql`, `mbstring`, `openssl`, `gd`, `intl`, `zip`, `sockets`
- Composer 2.x
- MySQL 8.x (InnoDB, `utf8mb4`)
- Node.js 20+ & npm

### Quick Start
1. Copy `.env.example` to `.env` and configure MySQL credentials (`DB_DATABASE=bugverse`).
2. Install PHP & JS dependencies:
   ```bash
   composer install
   npm install && npm run build
   ```
3. Generate key, run migrations, and seed demo data:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```
4. Start the services:
   ```bash
   php artisan serve
   php artisan reverb:start
   php artisan queue:work
   ```
5. Optional Docker Compose (MySQL 8.4 + Redis):
   ```bash
   docker compose up -d
   ```

### Local Demo Accounts (Password: `password`)
| Role | Email |
| :--- | :--- |
| **Super Admin** | `admin@bugverse.test` |
| **QA Head** | `qahead@bugverse.test` |
| **QA Tester** | `qa1@bugverse.test` |
| **Developer** | `dev1@bugverse.test` |
| **Project Manager** | `pm@bugverse.test` |

---

## Running Tests
```bash
php artisan test --testdox
```

## Production Deployment Guidance
- Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`
- Use Redis (`QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`) with **Laravel Horizon** and **Supervisor** managing `horizon`, `reverb:start`, and `schedule:work`.
- Configure daily automated `mysqldump` backups and private `local` or S3 storage backups.
- Serve behind Nginx/Caddy with TLS termination (HTTPS only) and `wss://` proxy for Reverb.
