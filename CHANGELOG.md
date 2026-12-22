# Changelog

## v3.0.0 — 2026-12-20 (Bugverse 3.0 — The Experience Update)
- **Visual Identity & Dark Mode**: Fixed dark-mode `<select>` chevrons and checkboxes (`color-scheme: dark`), unified surface contrast.
- **Permission-Driven Daily Workspaces**: Dynamically adapted `MyWorkspace` by effective permissions (QA reverification, Developer unpicked/assigned, QA Head approvals/invalid decisions, Admin system health/failed jobs/security alerts).
- **Ticket Management & Reporting**: Added Split-Pane Preview Side Panel, configurable table columns, bulk operation eligibility previews, inline ticket editing, categorized Activity Timeline (`Human`, `Assignments`, `Approvals`, `Automated`), Quick/Detailed creation modes, and upgraded Screenshot Annotator (Redo, Zoom, Crop, Irreversible Solid Redaction & Pixelation + original-attachment sensitivity warning).
- **Automation Studio & Release Testing**: Added `WHEN -> IF -> THEN -> Result` pipeline cards, Rule Duplication, non-mutating Dry-Run Preview, and release test progress bar.
- **Real-Time Chat & Unified Activity Center**: Added `@` mention autocomplete, connection status pill, localStorage draft persistence, failed-message retry, and categorized Activity & Notification Center.
- **Performance & E2E Verification**: Memoized `User::hasScopedPermission()` (151 -> 4 SQL queries, 648.58ms -> 76.50ms), added 19-step `MultiRoleEndToEndJourneyTest` (22 tests / 90 assertions passing on MySQL 8), and published `FEATURE_VERIFICATION_MATRIX.md`, `UX_AUDIT.md`, and `E2E_TEST_REPORT.md`.

## v2.0.0 — 2026-12-20 (Bugverse 2.0)
- **Phase 1 (Product Audit & Fixes)**: Audited running application (`PRODUCT_AUDIT.md`), fixed mobile `/discussions` pane layout, `#` prefix search in `Ctrl+K`, mobile drawer close button, double `<select>` chevrons, analytics filter bar alignment, and status label formatting.
- **Phase 2 & 10 (Visual Polish & Personalization)**: Added `light`/`dark`/`system` theme support, `compact`/`comfortable` display density, pinned navigation links, default project/view preferences, and `?` keyboard shortcuts modal.
- **Phase 3 (Smart Personal Workspace)**: Upgraded `My Workspace` with Immediate Attention, Quick Approve, Upcoming SLA Deadlines, Recently Viewed Tickets, Unread Mentions, Pinned Projects, and Personal Shortcuts.
- **Phase 4 (Advanced Ticket Experience)**: Added in-browser HTML5 Canvas Screenshot Annotator (arrows, rectangles, highlight, text, PII blur; preserves original), drag-and-drop & clipboard paste uploads, image lightbox preview, ticket templates, draft autosave, relationships (`duplicate_of`, `blocks`, `blocked_by`, `relates_to`), parent/child tickets, watchers, bookmarks, bulk operations, shareable links, custom project fields, tags, and activity filters.
- **Phase 5 (Release Testing Workspace)**: Added structured QA test cases (`untested`, `in_progress`, `passed`, `failed`, `blocked`, `skipped`), execution history, one-click bug creation from failed test cases, real release readiness calculation, and release sign-off workflow.
- **Phase 6 (Automation Studio)**: Added `WHEN -> IF -> THEN` Automation Studio (`AutomationEngineService`, `AutomationStudio`) with loop prevention and execution/failure logs.
- **Phase 7 & 8 (Real-Time Chat & Intelligent Search)**: Added pinned messages, starred messages, message editing with history, date separators, jump-to-reply, and shared media gallery; upgraded `Ctrl+K` with structured search (`status:`, `severity:`, `assignee:me`, `project:`), keyboard navigation, and recent searches.
- **Phase 9 (Advanced Analytics)**: Added severity turnaround drill-down, module bug concentration, and approval bottlenecks.
- **Phase 11–14 (Security, Performance, Tests & Docs)**: Expanded suite to 21 passing tests (73 assertions) on MySQL 8, benchmarked queries, and published `SECURITY_REPORT.md`, `PERFORMANCE_REPORT.md`, `PRODUCTION_READINESS.md`.

## v1.0.0 — 2026-12-20
- Initial Bugverse 1.0 implementation (Laravel 11, MySQL 8, RBAC, Ticket Lifecycle, Workflows, Reverb Chat, Releases, Analytics, Admin).
