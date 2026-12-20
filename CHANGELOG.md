# Changelog

## v1.0.0 — 2026-12-20
- **Phase 1**: Environment setup (PHP 8.3, Laravel 11, MySQL 8.4.9, Vite, Tailwind CSS, Livewire 4, Reverb, Spatie Permission, Sanctum), database schema (11 migrations, 25 models), and Bugverse Design System.
- **Phase 2**: Authentication (Login, 2FA TOTP, Password Reset, Session Management, Login Audits), Dynamic RBAC with project-scoped roles & Permission Matrix, Multi-Project management.
- **Phase 3**: Complete Ticket Lifecycle with atomic `lockForUpdate()` pick locking, immutable status history, private authorized attachments, List/Kanban/Detail/Create views, Saved Filters.
- **Phase 4**: Versioned Dynamic Approval Workflow Builder, Approvals Inbox (`Approve`, `Reject` with mandatory comment, `Send Back`), Leave Delegations, SLA Escalation command.
- **Phase 5**: WhatsApp-style Real-Time Discussion Groups (Reverb + Echo, `#TICKET` cards, replies, reactions, read receipts, attachments) & Notifications Center.
- **Phase 6**: Developer Release Notes (revisions, QA notifications, Raise Ticket from Release) & Analytics Dashboards (Turnaround, Developer, QA, Release-wise, CSV/XLSX/PDF exports).
- **Phase 7**: Administration Workspace, Immutable Audit Logs, HTMLPurifier XSS sanitization, Rate Limiting.
- **Phase 8**: Automated Feature Test Suite on MySQL 8, Browser QA verification, and documentation.
