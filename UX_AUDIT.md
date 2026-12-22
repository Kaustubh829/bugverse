# Bugverse 3.0 — UX & Architecture Audit (`UX_AUDIT.md`)

**Date:** 2026-12-20
**Baseline Commit:** `3adab3a` (Bugverse 2.0)

## Findings & Planned Refinements
1. **Form Controls in Dark Mode (`app.css`)**: Native checkboxes render with white backgrounds in dark mode, and `<select>` elements show double chevrons (native + Tailwind Forms background SVG). Fix globally via `color-scheme: dark` on `.dark` and `appearance: none` + clean single SVG chevron on `select.bv-input` / `select.bv-select`.
2. **Permission-Driven Workspace (`MyWorkspace`)**: Currently shows static panels regardless of effective permissions. Needs dynamic sections tailored to QA (`ticket.reverify` / `ticket.create`), Developers (`ticket.pick` / `ticket.resolve`), QA Heads (`approval.act` / `ticket.invalid_decision`), and Admins (`user.manage` / `audit.view`).
3. **Ticket List & Detail Continuity (`TicketList`, `TicketDetail`)**: Opening a ticket navigates away from the list and loses scroll position. Add a **Split-Pane Preview Side Panel** on `TicketList`, **Inline Editing** on `TicketDetail`, **Configurable Table Columns**, and **Bulk Operation Previews**.
4. **Screenshot Annotator (`screenshot-annotator.blade.php`)**: Currently supports Undo, Arrow, Rect, Highlight, Text, Blur. Needs **Redo**, **Zoom**, **Crop**, **Solid Redaction**, and a clear **Original Attachment Sensitivity Warning**.
5. **Automation Studio (`AutomationStudio`)**: Needs `Trigger → Conditions → Actions → Result` visual pipeline cards, **Rule Duplication**, **Dry-Run Preview** (non-mutating), and **Rule Ordering**.
6. **Chat Experience (`DiscussionWorkspace`)**: Needs **Mention Autocomplete (`@`)**, **Message Grouping**, **Unread Separator**, **Draft Persistence**, **Connection Status Indicator**, and **Failed-Message Retry**.
7. **Unified Activity Center (`NotificationCenter`)**: Needs category tabs (`Requires Action`, `Mentions`, `Assignments`, `Approvals`, `Releases`, `Discussions`, `System`).
8. **Permission Lookup Performance (`User::hasScopedPermission`)**: Repeated `@scopedcan` calls in Blade re-query `projectMemberships()` and `Role::find()` per check. Memoize per-request on the `User` instance to eliminate redundant queries.
