# Bugverse 2.0 — Performance & Reliability Report

**Environment:** PHP 8.3.37, Laravel 11.57.2, MySQL 8.4.9 (InnoDB, `utf8mb4`), Vite Production Build.

## Measured Local Benchmarks (MySQL 8.4.9)
| Workload | Execution Time | SQL Query Count | Optimization Applied |
| :--- | :--- | :--- | :--- |
| `User::hasScopedPermission` (50 checks) — **Before** | 648.58 ms | 151 queries | Uncached per-call `projectMemberships()` & `Role::find()` |
| `User::hasScopedPermission` (50 checks) — **After** | **76.50 ms** (**8.5x faster**) | **4 queries** (**-97.4%**) | Per-request memoization (`$scopedPermissionCache`) + eager-loaded `cachedMemberships` |
| `TicketList` (paginated 25, eager loaded) | **9.95 ms** | **6 queries** | Selective column eager loading (`project:id,code,name`, `module:id,name`, `assignee:id,name`, `raiser:id,name`) + composite indexes on `(project_id, status)`, `(project_id, current_assignee_id)`, `(project_id, raised_at)` |
| `AnalyticsService::getTurnaroundMetrics` | **38.84 ms** | **7 queries** | Single-pass in-memory aggregation over indexed columns |
| Vite Production Bundle | **20.59 s** build | — | `app.css` 74.65 kB (gzip 12.24 kB), `app.js` 1,239.93 kB (gzip 241.86 kB) |

## Architectural Reliability Measures
- **Pagination**: Ticket lists (25/page), Notification Center (20/page), Chat messages (150 latest window), Audit/Login logs (50 latest).
- **N+1 Prevention**: Eager loading across `TicketList`, `TicketDetail`, `DiscussionWorkspace`, `ReleaseDetail`, `OverviewDashboard`, and `MyWorkspace`.
- **Caching**: `SystemSetting` cached via `Cache::remember('bugverse.system_settings', 300, ...)` with automatic invalidation on save; Spatie Permission cache flushed on role/permission mutations.
- **Resilience**: `BugverseNotification` implements `ShouldQueue` with `$tries = 3` and `$backoff = 30`. Chat gracefully falls back to 5s Livewire polling if Reverb WebSocket is offline.

## PRD Target Scope Note
- PRD scalability targets (500 concurrent users, 100k tickets, 1M+ chat messages, 99.5% uptime) are supported architecturally via InnoDB composite indexing, pagination, and Redis/Horizon queue offloading, and have not yet been subjected to 500-VU load testing in a staging cluster.
