# Bugverse — PRD Compliance Checklist

Status legend: `[ ]` Pending | `[x]` Implemented | `[T]` Implemented & Tested

## 1. Environment & Stack
- [T] PHP 8.2+ (8.3.37)
- [T] Laravel 11 (11.57.2)
- [T] MySQL 8 (8.4.9, InnoDB, utf8mb4)
- [T] Blade + Livewire + Alpine.js + Tailwind CSS
- [x] Laravel Reverb + Laravel Echo (configured; polling fallback verified)
- [T] Spatie Laravel Permission (teams/project-scoped)
- [x] Redis / Queue + Horizon-ready `.env.example` & `docker-compose.yml`
- [T] Laravel Sanctum REST API
- [T] Chart.js
- [T] PHPUnit 10.5

## 2. Authentication & User Management (PRD 5.1)
- [T] Email & password login, forgot/reset password
- [x] Optional 2FA (TOTP with QR SVG)
- [x] Admin user creation, editing, deactivation, role assignment
- [x] Multiple roles per user (union of permissions)
- [x] Session timeout & active session management
- [T] Login audit log (actor, IP, user agent, timestamp, status)

## 3. Dynamic Roles & Button-Level RBAC (PRD 5.2)
- [T] Default seeded roles: Super Admin, QA Head, QA Tester, Developer, Project Manager
- [x] Create, edit, clone, delete roles from UI
- [T] Granular permission keys for every actionable element
- [T] UI rule: unauthorized buttons/menus/tabs not rendered in DOM
- [T] Server rule: Policy/Gate/Middleware returning HTTP 403
- [x] Permission matrix UI (grouped by module, roles as columns, bulk select, search)
- [T] Project-level permission scopes
- [x] Permission & role change audit log

## 4. Projects / Products (PRD 5.3)
- [x] Multi-project CRUD (name, key/code, description, status, start date)
- [T] Project members with project-level roles
- [T] Project-wise ticket numbering (`BVX-101`, etc.)
- [x] Project-wise configurable severities, priorities, modules/components, environments

## 5. Discussion Groups — WhatsApp-Style Chat (PRD 5.4)
- [x] Group creation (`group.create`) linked to project
- [T] Group membership management (`group.add_member`, remove member, configurable history visibility)
- [x] Real-time messages via Laravel Reverb & Echo
- [x] Text, image, video, document uploads (configurable limits)
- [x] Replies, @mentions, emoji reactions, read receipts, unread counts, typing indicators
- [T] Ticket tagging (`#PRJ-101`) rendering interactive ticket card + "Discuss in group" button
- [x] Message search & soft-delete placeholder ("This message was deleted by user.")

## 6. Ticket Management & Lifecycle (PRD 5.5 & 6)
- [T] `ticket.create` restricted to authorized QA/Admin
- [T] Auto-generated project-wise ticket ID
- [T] Required fields, rich-text sanitization, duplicate-ticket suggestions
- [T] Max 5 attachments, configurable size (default 20MB), private storage & authorized download
- [T] Full lifecycle: Draft -> Pending Approval -> Open -> Picked -> Validation -> In Progress / Invalid -> QA Head Decision -> Resolved -> Reverification -> Closed / Reopened
- [T] Concurrent pick locking via DB transaction + `lockForUpdate()`
- [T] Reassignment with full assignment history & configurable reason
- [T] Immutable `ticket_status_history` & activity timeline
- [x] List view, Interactive Kanban board (backend-validated), Detail workspace, Saved filters

## 7. Dynamic Configurable Approval Hierarchy (PRD 5.6)
- [x] Global or project-specific workflow builder UI
- [T] Triggers: on raise, on invalid mark, on resolve, critical severity
- [x] Steps: order, name, approver (role, user, reporting manager), mode (sequential, any-one-of, all-of)
- [x] Versioned workflows (in-flight tickets keep original version)
- [T] Approvals Inbox: Approve, Reject (mandatory comment), Send Back
- [T] SLA deadlines, automatic reminders, escalations (`bugverse:process-sla-escalations`), delegation

## 8. Notifications (PRD 5.7)
- [x] In-app bell, unread badge, notification center, read/unread
- [x] User notification preferences & queued email notifications
- [x] All 9 PRD event-recipient mappings implemented

## 9. Developer Release Notes (PRD 5.8)
- [x] Create/edit/publish release notes, revision history, attachments, linked tickets
- [T] Publishing notifies QA team; "Raise ticket" from release note links `release_id`

## 10. Dashboards & Analytics (PRD 5.9)
- [T] `dashboard.view` & `dashboard.export` permissions, project-scoped
- [T] Turnaround metrics (Pick, Validate, Resolve, Reverify, Total Cycle, Reopen/Invalid rates, Avg/Median/P90)
- [T] Developer-wise table, QA view, Operational view, Release-wise bug density & Time to first bug
- [T] CSV, Excel (`.xlsx`), and PDF exports

## 11. Administration & Audit Logs (PRD 5.10)
- [x] Admin workspace (Users, Roles, Permission Matrix, Workflows, Settings, Audit Logs)
- [T] Immutable audit logs (no secrets stored)
