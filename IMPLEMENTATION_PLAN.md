# Bugverse — Implementation Plan

**Product:** Bugverse ("Find it. Track it. Fix it. Ship it.")
**Stack:** PHP 8.3+, Laravel 11, MySQL 8, Blade, Livewire 3, Alpine.js, Tailwind CSS, Laravel Reverb + Echo, Spatie Laravel Permission (Teams/Project-scoped), Laravel Sanctum, Chart.js, Pest/PHPUnit, Vite.

## Architecture & Module Separation
The application is organized into clean, cohesive domain modules under `app/Domain/` (or structured Services/Policies/Livewire components by domain):
- **Auth & RBAC**: Authentication, 2FA (TOTP), session management, login audit logs, dynamic roles & button-level permissions (`spatie/laravel-permission` with project/team scoping), permission matrix UI.
- **Projects**: Multi-project management, project-specific ticket numbering (`PRJ-101`), configurable severities, priorities, modules/components, environments, and project memberships.
- **Tickets**: Full state-machine lifecycle (`Draft -> Pending Approval -> Open -> Picked -> Validation (Valid/In Progress | Invalid -> QA Head Decision) -> Resolved -> Reverification -> Closed / Reopened`), concurrent pick locking (`DB::transaction` + `lockForUpdate()`), max 5 attachments (private storage + signed/authorized downloads), comments, @mentions, immutable `ticket_status_history`, `ticket_assignments`, saved filters, List & Kanban views.
- **Workflows**: Versioned dynamic approval workflow builder (global or project-scoped), triggers (`ticket_raised`, `ticket_invalid`, `ticket_resolved`, `critical_severity`), ordered steps, approver types (role, specific user, reporting manager), modes (`sequential`, `any_one_of`, `all_of`), conditions (severity, module, project), SLA hours, reminders & escalations, approval delegation, Approvals Inbox (`Approve`, `Reject` with mandatory comment, `Send Back`).
- **Chat (Discussion Groups)**: WhatsApp-style real-time workspace via Laravel Reverb & Echo, project-linked groups, member management with configurable history retention on removal, text/image/video/document attachments with admin-configurable limits, replies, emoji reactions, @mentions, `#PRJ-101` interactive ticket cards, "Discuss in group" from ticket detail, read receipts, unread counts, typing indicators, message search, soft-delete placeholder.
- **Releases**: Developer release notes (`Draft` / `Published`), rich-text change log & test guide, attachments, linked fixed tickets, revision history, QA notification on publish, "Raise ticket" from release note.
- **Analytics**: Real-time + cached/summary-table analytics derived from `ticket_status_history`, `tickets`, and `releases`: Time to Pick, Time to Validate, Time to Resolve, Time to Reverify, Total Cycle Time, Reopen Rate, Invalid Rate, Avg/Median/P90, SLA breaches, aging buckets (`0-2d`, `3-7d`, `8+d`), developer-wise table, release-wise bug density & time to first bug (24h/48h/7d), QA view, Operational view, role-specific dashboards, CSV/Excel/PDF exports.
- **Notifications & Admin**: In-app notification bell & center, user notification preferences, queued emails/escalations, Administration workspace (Users, Roles, Permission Matrix, Workflow Builder, Projects, Severities/Priorities/Modules/Environments, Attachment & Notification & SLA config, Immutable Audit Logs).

## Visual Design System ("Bugverse")
- **Surfaces**: Warm off-white (`#FAF9F7` / `#FFFFFF` / `#F3F2EF`) in Light mode; deep charcoal (`#111113` / `#18181B` / `#222226`) in Dark mode.
- **Primary Accent**: Muted Indigo/Violet (`#5B5BD6` / `#6E6ADE`).
- **Borders**: Hairline `1px` borders (`#E4E4E7` light / `#27272A` dark).
- **Typography**: Inter (UI) + JetBrains Mono (ticket IDs, versions, timestamps).
- **Icons**: Lucide icons.
- **Layout**: Collapsible sidebar (permission-gated DOM), top bar (breadcrumbs, global search, project switcher, quick-create, notification bell, theme switcher, user profile), `Ctrl+K` command palette.

## Phased Execution
1. **Phase 1**: Environment setup (PHP 8.3, Composer, MySQL 8, Docker Compose fallback), Laravel 11 + Livewire 3 + Tailwind + Reverb + Spatie + Sanctum, Design System & App Shell.
2. **Phase 2**: Auth, 2FA, Login Audit, Dynamic Roles & Permission Matrix, Multi-Project & Configurable Fields.
3. **Phase 3**: Ticket Management, State Machine, Concurrent Pick Locking, Attachments, List/Kanban/Detail/Create, Saved Filters.
4. **Phase 4**: Versioned Dynamic Approval Workflow Builder, Approvals Inbox, SLA Escalation Scheduler, Delegation.
5. **Phase 5**: WhatsApp-Style Real-Time Discussion Groups (Reverb + Echo), Ticket Tagging, Notifications Center & Queued Emails.
6. **Phase 6**: Developer Release Notes (with revision history & Raise Ticket), Analytics & Role-Specific Dashboards, CSV/Excel/PDF Exports.
7. **Phase 7**: Administration Workspace, Immutable Audit Logs, Security Hardening & Performance Indexing.
8. **Phase 8**: Comprehensive Automated Test Suite (Pest/PHPUnit), Browser Verification across all roles, Documentation & Final QA.
